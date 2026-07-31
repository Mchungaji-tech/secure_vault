<?php

namespace App;

class CsvImporter
{
    /**
     * Parse a CSV file and return an array of row data.
     * Each row is an associative array keyed by the CSV header names.
     *
     * @param string $filePath Path to the uploaded CSV file
     * @return array Associative array with keys: rows, errors, columns
     */
    public static function parse(string $filePath): array
    {
        $rows = [];
        $errors = [];
        $columns = [];

        if (!is_file($filePath) || !is_readable($filePath)) {
            $errors[] = 'CSV file not found or not readable.';
            return ['rows' => $rows, 'errors' => $errors, 'columns' => $columns];
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            $errors[] = 'Unable to open CSV file.';
            return ['rows' => $rows, 'errors' => $errors, 'columns' => $columns];
        }

        // Detect BOM and strip it
        $firstBytes = fread($handle, 3);
        if ($firstBytes !== false && bin2hex($firstBytes) === 'efbbbf') {
            // UTF-8 BOM detected, continue reading from after BOM
        } else {
            // No BOM, rewind
            rewind($handle);
        }

        // Read header row
        $headerLine = fgets($handle);
        if ($headerLine === false) {
            fclose($handle);
            $errors[] = 'CSV file is empty.';
            return ['rows' => $rows, 'errors' => $errors, 'columns' => $columns];
        }

        $headerLine = trim($headerLine);
        $header = self::parseLine($headerLine);
        if ($header === false || count($header) === 0) {
            fclose($handle);
            $errors[] = 'Unable to parse CSV header row.';
            return ['rows' => $rows, 'errors' => $errors, 'columns' => $columns];
        }

        // Normalize column names
        $columns = array_map('trim', $header);

        // Map common column name variants to canonical names
        $columnMap = self::buildColumnMap($columns);

        // Read data rows
        $lineNumber = 1;
        while (($line = fgets($handle)) !== false) {
            $lineNumber++;
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parsed = self::parseLine($line);
            if ($parsed === false) {
                $errors[] = "Line {$lineNumber}: Unable to parse row.";
                continue;
            }

            // Pad or trim to match header count
            $parsed = array_pad($parsed, count($columns), '');

            $row = [];
            foreach ($columns as $index => $colName) {
                $canonical = $columnMap[$index] ?? $colName;
                $row[$canonical] = trim($parsed[$index] ?? '');
            }

            // Skip completely empty rows
            if (empty(array_filter($row))) {
                continue;
            }

            $rows[] = $row;
        }

        fclose($handle);

        return ['rows' => $rows, 'errors' => $errors, 'columns' => $columns];
    }

    /**
     * Parse a single CSV line, handling quoted fields.
     *
     * @param string $line
     * @return array|false
     */
    private static function parseLine(string $line): array|false
    {
        // Use str_getcsv for proper CSV parsing
        $result = str_getcsv($line);
        if ($result === false) {
            return false;
        }
        return $result;
    }

    /**
     * Build a mapping from column index to canonical field name.
     * Supports common CSV export formats from various password managers.
     *
     * @param array $columns
     * @return array
     */
    private static function buildColumnMap(array $columns): array
    {
        $map = [];
        $aliases = [
            'title' => ['title', 'name', 'service', 'site', 'application', 'account', 'entry_name', 'entry'],
            'username' => ['username', 'user', 'login', 'email', 'user_name', 'account_name', 'login_id', 'userid'],
            'password' => ['password', 'pass', 'secret', 'passwd', 'pwd'],
            'notes' => ['notes', 'note', 'description', 'comments', 'comment', 'extra', 'details'],
            'category' => ['category', 'group', 'folder', 'type', 'tag', 'tags', 'classification'],
            'url' => ['url', 'website', 'site_url', 'link', 'web'],
        ];

        foreach ($columns as $index => $colName) {
            $normalized = strtolower(trim($colName));
            $map[$index] = $normalized;

            foreach ($aliases as $canonical => $variants) {
                if (in_array($normalized, $variants, true)) {
                    $map[$index] = $canonical;
                    break;
                }
            }
        }

        return $map;
    }

    /**
     * Import parsed CSV rows into the vault for a given user.
     *
     * @param int $userId
     * @param array $rows Parsed rows from parse()
     * @param Entry $entryModel
     * @return array Associative array with keys: imported, skipped, errors
     */
    public static function import(int $userId, array $rows, Entry $entryModel): array
    {
        $imported = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +2 because row 1 is header, and 1-based

            $title = trim($row['title'] ?? '');
            $username = trim($row['username'] ?? '');
            $password = $row['password'] ?? '';
            $notes = trim($row['notes'] ?? '');
            $categoryName = trim($row['category'] ?? '');
            $url = trim($row['url'] ?? '');

            // Title is required
            if ($title === '') {
                $errors[] = "Row {$rowNumber}: Title is required, skipping.";
                $skipped++;
                continue;
            }

            // Resolve or create category
            $categoryId = null;
            if ($categoryName !== '') {
                $categoryId = self::resolveCategory($userId, $categoryName, $entryModel);
            }

            // Append URL to notes if present
            if ($url !== '') {
                $urlNote = "URL: {$url}";
                $notes = $notes !== '' ? $notes . "\n" . $urlNote : $urlNote;
            }

            // Create the entry
            $result = $entryModel->create(
                $userId,
                $title,
                $username !== '' ? $username : null,
                $password !== '' ? $password : null,
                $notes !== '' ? $notes : null,
                $categoryId
            );

            if ($result) {
                $imported++;
            } else {
                $errors[] = "Row {$rowNumber}: Failed to import entry '{$title}'.";
                $skipped++;
            }
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * Resolve a category by name, creating it if it doesn't exist.
     *
     * @param int $userId
     * @param string $name
     * @param Entry $entryModel
     * @return int|null
     */
    private static function resolveCategory(int $userId, string $name, Entry $entryModel): ?int
    {
        $categories = $entryModel->getCategoriesByUser($userId);
        foreach ($categories as $category) {
            if (strtolower($category['name']) === strtolower($name)) {
                return (int) $category['id'];
            }
        }

        // Create the category
        if ($entryModel->createCategory($userId, $name)) {
            // Fetch the newly created category ID
            $categories = $entryModel->getCategoriesByUser($userId);
            foreach ($categories as $category) {
                if (strtolower($category['name']) === strtolower($name)) {
                    return (int) $category['id'];
                }
            }
        }

        return null;
    }

    /**
     * Generate a sample CSV template for download.
     *
     * @return string
     */
    public static function getTemplate(): string
    {
        $lines = [
            'title,username,password,notes,category,url',
            'Gmail Account,admin@gmail.com,P@ssw0rd!Strong,Personal email account,Email,https://mail.google.com',
            'GitHub,devuser,ghp_abc123token,Work GitHub account,Development,https://github.com',
            'AWS Console,admin@company.com,SuperSecret123!,Production AWS account,Infrastructure,https://console.aws.amazon.com',
        ];

        return implode("\n", $lines);
    }
}
