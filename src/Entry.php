<?php

namespace App;

use PDO;

class Entry
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function create(int $userId, string $title, ?string $username, ?string $password, ?string $notes, ?int $categoryId = null): bool
    {
        $encryptedUsername = $username ? Encryption::encrypt($username) : null;
        $encryptedPassword = $password ? Encryption::encrypt($password) : null;
        $encryptedNotes = $notes ? Encryption::encrypt($notes) : null;
        $stmt = $this->pdo->prepare("INSERT INTO entries (user_id, category_id, title, username, password, notes) VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$userId, $categoryId, $title, $encryptedUsername, $encryptedPassword, $encryptedNotes]);
    }

    public function getAllByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare("SELECT e.id, e.category_id, e.title, e.username, e.password, e.notes, e.created_at, e.updated_at, c.name as category_name, c.icon as category_icon, c.color as category_color FROM entries e LEFT JOIN categories c ON e.category_id = c.id WHERE e.user_id = ? ORDER BY e.updated_at DESC");
        $stmt->execute([$userId]);
        $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($entries as &$entry) {
            $entry['username'] = $entry['username'] ? Encryption::decrypt($entry['username']) : null;
            $entry['password'] = $entry['password'] ? Encryption::decrypt($entry['password']) : null;
            $entry['notes'] = $entry['notes'] ? Encryption::decrypt($entry['notes']) : null;
        }
        return $entries;
    }

    public function getById(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT e.id, e.category_id, e.title, e.username, e.password, e.notes, e.created_at, e.updated_at, c.name as category_name, c.icon as category_icon, c.color as category_color FROM entries e LEFT JOIN categories c ON e.category_id = c.id WHERE e.id = ? AND e.user_id = ?");
        $stmt->execute([$id, $userId]);
        $entry = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($entry) {
            $entry['username'] = $entry['username'] ? Encryption::decrypt($entry['username']) : null;
            $entry['password'] = $entry['password'] ? Encryption::decrypt($entry['password']) : null;
            $entry['notes'] = $entry['notes'] ? Encryption::decrypt($entry['notes']) : null;
        }
        return $entry ?: null;
    }

    public function update(int $id, int $userId, string $title, ?string $username, ?string $password, ?string $notes, ?int $categoryId = null): bool
    {
        $encryptedUsername = $username ? Encryption::encrypt($username) : null;
        $encryptedPassword = $password ? Encryption::encrypt($password) : null;
        $encryptedNotes = $notes ? Encryption::encrypt($notes) : null;
        $stmt = $this->pdo->prepare("UPDATE entries SET title = ?, category_id = ?, username = ?, password = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?");
        return $stmt->execute([$title, $categoryId, $encryptedUsername, $encryptedPassword, $encryptedNotes, $id, $userId]);
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM entries WHERE id = ? AND user_id = ?");
        return $stmt->execute([$id, $userId]);
    }

    // Category methods
    public function createCategory(int $userId, string $name, string $icon = 'fa-folder', string $color = 'gray'): bool
    {
        $stmt = $this->pdo->prepare("INSERT INTO categories (user_id, name, icon, color) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$userId, $name, $icon, $color]);
    }

    public function getCategoriesByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY name");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategoryById(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM categories WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateCategory(int $id, int $userId, string $name, string $icon, string $color): bool
    {
        $stmt = $this->pdo->prepare("UPDATE categories SET name = ?, icon = ?, color = ? WHERE id = ? AND user_id = ?");
        return $stmt->execute([$name, $icon, $color, $id, $userId]);
    }

    public function deleteCategory(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
        return $stmt->execute([$id, $userId]);
    }
}

