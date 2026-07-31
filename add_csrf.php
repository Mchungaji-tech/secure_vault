<?php
$file = __DIR__ . '/index.php';
$content = file_get_contents($file);

// Define CSRF validation blocks for each handler
$replacements = [
    // Login handler
    [
        'search' => "if (\$action === 'login' && \$_SERVER['REQUEST_METHOD'] === 'POST') {\n    \$lockout",
        'replace' => "if (\$action === 'login' && \$_SERVER['REQUEST_METHOD'] === 'POST') {\n    if (!validateCsrf()) {\n        include __DIR__ . '/views/login.php';\n        exit;\n    }\n\n    \$lockout"
    ],
    // verify_2fa POST
    [
        'search' => "if (\$_SERVER['REQUEST_METHOD'] === 'POST') {\n        \$verificationUser = \$userModel->getAuthById",
        'replace' => "if (\$_SERVER['Request_METHOD'] === 'POST') {\n        if (!validateCsrf()) {\n            include __DIR__ . '/views/verify_2fa.php';\n            exit;\n        }\n\n        \$verificationUser = \$userModel->getAuthById"
    ],
    // setup_2fa
    [
        'search' => "if (\$action === 'setup_2fa' && \$_SERVER['REQUEST_METHOD'] === 'POST' && empty(\$user['two_factor_enabled'])) {\n    \$code = trim",
        'replace' => "if (\$action === 'setup_2fa' && \$_SERVER['Request_METHOD'] === 'POST' && empty(\$user['two_factor_enabled'])) {\n    if (!validateCsrf()) {\n        include __DIR__ . '/views/setup_2fa.php';\n        exit;\n    }\n\n    \$code = trim"
    ],
    // disable_2fa
    [
        'search' => "if (\$action === 'disable_2fa' && \$_SERVER['Request_METHOD'] === 'POST') {\n    \$code = trim",
        'replace' => "if (\$action === 'disable_2fa' && \$_SERVER['Request_METHOD'] === 'POST') {\n    if (!validateCsrf()) {\n        include __DIR__ . '/views/setup_2fa.php';\n        exit;\n    }\n\n    \$code = trim"
    ],
    // add handler
    [
        'search' => "if (\$action === 'add' && \$_SERVER['Request_METHOD'] === 'POST') {\n    \$title = trim",
        'replace' => "if (\$action === 'add' && \$_SERVER['Request_METHOD'] === 'POST') {\n    if (!validateCsrf()) {\n        include __DIR__ . '/views/add.php';\n        exit;\n    }\n\n    \$title = trim"
    ],
    // edit POST
    [
        'search' => "if (\$_SERVER['Request_METHOD'] === 'POST') {\n        \$title = trim(\$_POST['title']",
        'replace' => "if (\$_SERVER['Request_METHOD'] === 'POST') {\n        if (!validateCsrf()) {\n            include __DIR__ . '/views/edit.php';\n            exit;\n        }\n\n        \$title = trim(\$_POST['title']"
    ],
    // add_category
    [
        'search' => "if (\$action === 'add_category' && \$_SERVER['Request_METHOD'] === 'POST') {\n    \$name = trim",
        'replace' => "if (\$action === 'add_category' && \$_SERVER['Request_METHOD'] === 'POST') {\n    if (!validateCsrf()) {\n        redirectTo('categories');\n    }\n\n    \$name = trim"
    ],
    // edit_category POST
    [
        'search' => "if (\$_SERVER['Request_METHOD'] === 'POST') {\n        \$name = trim(\$_POST['name']",
        'replace' => "if (\$_SERVER['Request_METHOD'] === 'POST') {\n        if (!validateCsrf()) {\n            redirectTo('categories');\n        }\n\n        \$name = trim(\$_POST['name']"
    ],
];

$count = 0;
foreach ($replacements as $r) {
    if (strpos($content, $r['search']) !== false) {
        $content = str_replace($r['search'], $r['replace'], $content);
        $count++;
    }
}

file_put_contents($file, $content);
echo "Applied $count CSRF validation blocks\n";
