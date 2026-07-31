<?php

// Set security headers before any output
require_once __DIR__ . '/src/SecurityHeaders.php';
App\SecurityHeaders::setHeaders();

// Configure secure session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_secure', App\SecurityHeaders::isHttps() ? 1 : 0);

session_start();

// Session timeout (30 minutes of inactivity)
const SESSION_TIMEOUT = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    session_start();
    $_SESSION = [];
}
$_SESSION['last_activity'] = time();

require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Encryption.php';
require_once __DIR__ . '/src/TwoFactor.php';
require_once __DIR__ . '/src/User.php';
require_once __DIR__ . '/src/Entry.php';
require_once __DIR__ . '/src/PasswordGenerator.php';
require_once __DIR__ . '/src/BruteForceProtection.php';
require_once __DIR__ . '/src/CsrfProtection.php';
require_once __DIR__ . '/src/AuditLog.php';
require_once __DIR__ . '/src/PasswordValidator.php';
require_once __DIR__ . '/src/CborDecoder.php';
require_once __DIR__ . '/src/WebAuthn.php';
require_once __DIR__ . '/src/CsvImporter.php';

App\Encryption::setKey('your-secret-key-here'); // Change this to a secure key

function redirectTo(string $action, array $params = []): void
{
    $query = http_build_query(array_merge(['action' => $action], $params));
    header('Location: ?' . $query);
    exit;
}

function flashMessage(string $type, string $message): void
{
    $_SESSION['flash_' . $type] = $message;
}

function pullFlash(string $type): ?string
{
    $key = 'flash_' . $type;
    $message = $_SESSION[$key] ?? null;
    unset($_SESSION[$key]);

    return $message;
}

function completeLogin(array $user, App\User $userModel): void
{
    session_regenerate_id(true);
    $userModel->touchLastLogin((int) $user['id']);
    $_SESSION['user'] = $userModel->getById((int) $user['id']);
    unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_username'], $_SESSION['two_factor_setup_secret']);

    // Log the successful login
    $auditLog = new App\AuditLog();
    $auditLog->log(
        (int) $user['id'],
        'login_success',
        'User logged in successfully',
        App\AuditLog::getIpAddress(),
        App\AuditLog::getUserAgent()
    );
}

function validateCsrf(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }

    if (!App\CsrfProtection::validateFromPost()) {
        flashMessage('error', 'Security validation failed. Please try again.');
        return false;
    }

    return true;
}

function validateJsonCsrf(): bool
{
    $input = json_decode(file_get_contents('php://input'), true);
    $token = $input['csrf_token'] ?? '';
    return App\CsrfProtection::validateToken($token);
}

$userModel = new App\User();
$entryModel = new App\Entry();
$auditLog = new App\AuditLog();
$webauthnModel = new App\WebAuthn();


$action = $_GET['action'] ?? 'home';

$protectedActions = [
    'dashboard',
    'add',
    'edit',
    'delete',
    'categories',
    'add_category',
    'edit_category',
    'delete_category',
    'setup_2fa',
    'disable_2fa',
    'import',
    'webauthn_setup',
    'webauthn_delete',
];

if ($action === 'logout') {
    session_destroy();
    redirectTo('home');
}

if ($action === 'generate_password') {
    $type = $_GET['type'] ?? 'mixed';
    $length = (int) ($_GET['length'] ?? 16);
    $password = App\PasswordGenerator::generate($length, $type);
    header('Content-Type: application/json');
    echo json_encode(['password' => $password], JSON_THROW_ON_ERROR);
    exit;
}

if ($action === 'download_csv_template') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="securevault_template.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo App\CsvImporter::getTemplate();
    exit;
}

if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) {
        include __DIR__ . '/views/register.php';
        exit;
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $passwordErrors = App\PasswordValidator::validate($password);
        if (!empty($passwordErrors)) {
            $error = implode(' ', $passwordErrors);
        } elseif ($userModel->register($username, $password)) {
            flashMessage('success', 'Account created. Sign in to continue.');
            redirectTo('login');
        } else {
            $error = 'Registration failed. Username may already exist.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}


if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $lockout = App\BruteForceProtection::isLockedOut();

    if ($lockout['locked']) {
        $error = 'Too many failed attempts. Please wait before trying again.';
        $lockoutSeconds = $lockout['remaining_seconds'];
        include __DIR__ . '/views/login.php';
        exit;
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $authUser = $userModel->findByUsername($username);

    if ($authUser && $userModel->verifyPassword($password, $authUser['password_hash'])) {
        App\BruteForceProtection::resetOnSuccess();

        if (!empty($authUser['two_factor_enabled'])) {
            $_SESSION['pending_2fa_user_id'] = (int) $authUser['id'];
            $_SESSION['pending_2fa_username'] = $authUser['username'];
            redirectTo('verify_2fa');
        }

        completeLogin($authUser, $userModel);
        flashMessage('success', 'Welcome back to your vault.');
        redirectTo('dashboard');
    }

    $failed = App\BruteForceProtection::recordFailure();
    $error = 'Invalid username or password.';
    $remainingAttempts = max(0, ($failed['max_attempts'] ?? 5) - ($failed['attempts'] ?? 0));

    if ($failed['locked'] || $remainingAttempts <= 0) {
        $error = 'Account temporarily locked due to too many failed attempts.';
        $lockoutSeconds = isset($failed['remaining_seconds']) ? (int) $failed['remaining_seconds'] : 900;
        $remainingAttempts = 0;
    }
}

if (!isset($_SESSION['user']) && in_array($action, $protectedActions, true)) {
    flashMessage('error', 'Sign in first to access your vault.');
    redirectTo('login');
}

if (isset($_SESSION['user']) && in_array($action, ['login', 'register'], true)) {
    redirectTo('dashboard');
}

if ($action === 'verify_2fa') {
    $pendingUserId = (int) ($_SESSION['pending_2fa_user_id'] ?? 0);
    if ($pendingUserId < 1) {
        flashMessage('error', 'Your verification session expired. Please sign in again.');
        redirectTo('login');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $verificationUser = $userModel->getAuthById($pendingUserId);
        $code = trim($_POST['code'] ?? '');
        $method = $_POST['method'] ?? 'totp';

        if (!$verificationUser || empty($verificationUser['two_factor_enabled'])) {
            unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_username']);
            flashMessage('error', 'Unable to verify this account right now. Please sign in again.');
            redirectTo('login');
        }

        if ($method === 'recovery') {
            if ($userModel->consumeRecoveryCode($pendingUserId, $code)) {
                completeLogin($verificationUser, $userModel);
                flashMessage('success', 'Recovery code accepted. Generate fresh codes in security settings.');
                redirectTo('dashboard');
            }

            $error = 'Invalid recovery code.';
        } elseif (App\TwoFactor::verifyCode((string) $verificationUser['two_factor_secret'], $code)) {
            completeLogin($verificationUser, $userModel);
            flashMessage('success', 'Two-factor verification complete.');
            redirectTo('dashboard');
        } else {
            $error = 'Invalid authentication code.';
        }
    }
}

$user = $_SESSION['user'] ?? null;

if ($action === 'setup_2fa' && $_SERVER['REQUEST_METHOD'] === 'POST' && empty($user['two_factor_enabled'])) {
    $code = trim($_POST['code'] ?? '');
    $setupSecret = $_SESSION['two_factor_setup_secret'] ?? App\TwoFactor::generateSecret();
    $_SESSION['two_factor_setup_secret'] = $setupSecret;

    if (App\TwoFactor::verifyCode($setupSecret, $code)) {
        $recoveryCodes = App\TwoFactor::generateRecoveryCodes();
        $userModel->enableTwoFactor((int) $user['id'], $setupSecret, $recoveryCodes);
        $_SESSION['user'] = $userModel->getById((int) $user['id']);
        $_SESSION['recovery_codes_preview'] = $recoveryCodes;
        unset($_SESSION['two_factor_setup_secret']);
        flashMessage('success', 'Two-factor authentication is now enabled.');
        redirectTo('setup_2fa');
    }

    $error = 'That verification code did not match. Try the latest code from your authenticator app.';
}

if ($action === 'disable_2fa' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $password = $_POST['password'] ?? '';
    $authUser = $userModel->getAuthById((int) $user['id']);

    if (!$authUser || empty($authUser['two_factor_enabled'])) {
        flashMessage('error', 'Two-factor authentication is not enabled for this account.');
        redirectTo('setup_2fa');
    }

    $validPassword = $userModel->verifyPassword($password, $authUser['password_hash']);
    $validToken = false;

    if ($validPassword) {
        $validToken = App\TwoFactor::verifyCode((string) $authUser['two_factor_secret'], $code);
        if (!$validToken) {
            $validToken = $userModel->consumeRecoveryCode((int) $user['id'], $code);
        }
    }

    if ($validPassword && $validToken) {
        $userModel->disableTwoFactor((int) $user['id']);
        $_SESSION['user'] = $userModel->getById((int) $user['id']);
        flashMessage('success', 'Two-factor authentication has been disabled.');
    } else {
        flashMessage('error', 'Password or verification code is invalid.');
    }

    redirectTo('setup_2fa');
}

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $category_id = $_POST['category_id'] ?? null;

    if ($category_id === '') {
        $category_id = null;
    }

    if ($title) {
        if ($entryModel->create($user['id'], $title, $username ?: null, $password ?: null, $notes ?: null, $category_id ? (int) $category_id : null)) {
            flashMessage('success', 'Entry added successfully.');
            redirectTo('dashboard');
        }

        $error = 'Failed to add entry.';
    } else {
        $error = 'Title is required.';
    }
}

if ($action === 'edit') {
    $id = (int) ($_GET['id'] ?? 0);
    $entry = $entryModel->getById($id, $user['id']);

    if (!$entry) {
        flashMessage('error', 'Vault entry not found.');
        redirectTo('dashboard');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $notes = trim($_POST['notes'] ?? '');
        $category_id = $_POST['category_id'] ?? null;

        if ($category_id === '') {
            $category_id = null;
        }

        if ($title) {
            if ($entryModel->update($id, $user['id'], $title, $username ?: null, $password ?: null, $notes ?: null, $category_id ? (int) $category_id : null)) {
                flashMessage('success', 'Entry updated successfully.');
                redirectTo('dashboard');
            }

            $error = 'Failed to update entry.';
        } else {
            $error = 'Title is required.';
        }
    }
}

if ($action === 'delete') {
    $id = (int) ($_GET['id'] ?? 0);
    $entryModel->delete($id, $user['id']);
    flashMessage('success', 'Entry deleted.');
    redirectTo('dashboard');
}

if ($action === 'categories') {
    $title = 'Manage Categories';
    $success = pullFlash('success');
    $flashError = pullFlash('error');
    if (!isset($error) && $flashError) {
        $error = $flashError;
    }
    include __DIR__ . '/views/categories.php';
    exit;
}

if ($action === 'add_category' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fa-folder');
    $color = trim($_POST['color'] ?? '#6B7280');

    if ($name) {
        if ($entryModel->createCategory($user['id'], $name, $icon, $color)) {
            flashMessage('success', 'Category added successfully.');
        } else {
            flashMessage('error', 'Failed to add category. It may already exist.');
        }
    } else {
        flashMessage('error', 'Category name is required.');
    }

    redirectTo('categories');
}

if ($action === 'edit_category') {
    $id = (int) ($_GET['id'] ?? 0);
    $category = $entryModel->getCategoryById($id, $user['id']);

    if (!$category) {
        flashMessage('error', 'Category not found.');
        redirectTo('categories');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fa-folder');
        $color = trim($_POST['color'] ?? '#6B7280');

        if ($name) {
            if ($entryModel->updateCategory($id, $user['id'], $name, $icon, $color)) {
                flashMessage('success', 'Category updated successfully.');
                redirectTo('categories');
            }

            $error = 'Failed to update category.';
        } else {
            $error = 'Category name is required.';
        }
    }

    $title = 'Edit Category';
    ob_start();
    ?>
    <div class="mx-auto max-w-3xl">
        <div class="rounded-[2rem] border border-white/10 bg-white/5 p-8 shadow-2xl shadow-black/40 backdrop-blur-xl">
            <?php if (isset($error)): ?>
            <div class="mb-6 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4">
                <p class="text-sm font-medium text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <?php endif; ?>

            <div class="mb-8">
                <p class="mb-3 text-xs uppercase tracking-[0.4em] text-cyan-200/70">Curate Structure</p>
                <h2 class="text-3xl font-semibold text-white">Edit Category</h2>
            </div>

            <form method="post" action="?action=edit_category&id=<?php echo $category['id']; ?>" class="space-y-5">
                <div>
                    <label for="category_name" class="mb-2 block text-sm font-medium text-slate-200">Category Name</label>
                    <input type="text" id="category_name" name="name" value="<?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>" required class="w-full rounded-2xl border border-white/10 bg-slate-950/70 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none">
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="category_icon" class="mb-2 block text-sm font-medium text-slate-200">Icon Class</label>
                        <input type="text" id="category_icon" name="icon" value="<?php echo htmlspecialchars($category['icon'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-2xl border border-white/10 bg-slate-950/70 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="fa-envelope, fa-robot, fa-google">
                    </div>
                    <div>
                        <label for="category_color" class="mb-2 block text-sm font-medium text-slate-200">Accent Color</label>
                        <input type="color" id="category_color" name="color" value="<?php echo htmlspecialchars($category['color'], ENT_QUOTES, 'UTF-8'); ?>" class="h-14 w-full rounded-2xl border border-white/10 bg-slate-950/70 p-2">
                    </div>
                </div>

                <div class="flex gap-3 pt-4">
                    <button type="submit" class="flex-1 rounded-full bg-white px-5 py-3 text-sm font-semibold text-slate-950 transition hover:scale-[1.01]">
                        Save Changes
                    </button>
                    <a href="?action=categories" class="flex-1 rounded-full border border-white/15 px-5 py-3 text-center text-sm font-semibold text-slate-200 transition hover:bg-white/5">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php
    $content = ob_get_clean();
    include __DIR__ . '/views/layout.php';
    exit;
}

if ($action === 'delete_category') {
    $id = (int) ($_GET['id'] ?? 0);
    $entryModel->deleteCategory($id, $user['id']);
    flashMessage('success', 'Category deleted.');
    redirectTo('categories');
}

// ─── CSV Import ──────────────────────────────────────────────────────

if ($action === 'import' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) {
        include __DIR__ . '/views/import.php';
        exit;
    }

    if (isset($_POST['import_confirm'])) {
        $rows = $_SESSION['csv_import_rows'] ?? [];
        unset($_SESSION['csv_import_rows']);

        if (empty($rows)) {
            $error = 'No CSV data to import. Please upload a file again.';
        } else {
            $importResult = App\CsvImporter::import($user['id'], $rows, $entryModel);

            $auditLog->log(
                (int) $user['id'],
                'csv_import',
                'Imported ' . $importResult['imported'] . ' entries from CSV (' . $importResult['skipped'] . ' skipped)',
                App\AuditLog::getIpAddress(),
                App\AuditLog::getUserAgent(),
                ['imported' => $importResult['imported'], 'skipped' => $importResult['skipped']]
            );

            flashMessage('success', $importResult['imported'] . ' entries imported successfully.');
            if (!empty($importResult['errors'])) {
                foreach ($importResult['errors'] as $err) {
                    flashMessage('error', $err);
                }
            }
            redirectTo('dashboard');
        }
    }

    // Handle file upload and preview
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $tmpPath = $_FILES['csv_file']['tmp_name'];
        $parsed = App\CsvImporter::parse($tmpPath);
        $_SESSION['csv_import_rows'] = $parsed['rows'];
        $preview = $parsed;
    } else {
        $error = 'Please select a CSV file to upload.';
    }
}

// ─── WebAuthn / Windows Hello ────────────────────────────────────────

if ($action === 'webauthn_setup') {
    $credentials = $webauthnModel->getCredentialsForUser((int) $user['id']);
    include __DIR__ . '/views/webauthn_setup.php';
    exit;
}

if ($action === 'webauthn_delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) {
        redirectTo('webauthn_setup');
    }

    $credentialId = (int) ($_POST['credential_id'] ?? 0);
    if ($credentialId > 0) {
        $webauthnModel->deleteCredential($credentialId, (int) $user['id']);
        $auditLog->log(
            (int) $user['id'],
            'webauthn_delete',
            'Windows Hello credential removed',
            App\AuditLog::getIpAddress(),
            App\AuditLog::getUserAgent()
        );
        flashMessage('success', 'Windows Hello credential removed.');
    }
    redirectTo('webauthn_setup');
}

// AJAX: Get WebAuthn registration options
if ($action === 'webauthn_register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!validateJsonCsrf()) {
        echo json_encode(['success' => false, 'error' => 'CSRF validation failed.']);
        exit;
    }

    $options = App\WebAuthn::getRegistrationOptions(
        (int) $user['id'],
        $user['username'],
        $user['username']
    );

    echo json_encode(['success' => true, 'publicKey' => $options['publicKey']], JSON_THROW_ON_ERROR);
    exit;
}

// AJAX: Verify WebAuthn registration response
if ($action === 'webauthn_register_verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!validateJsonCsrf()) {
        echo json_encode(['success' => false, 'error' => 'CSRF validation failed.']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $result = App\WebAuthn::verifyRegistration($input, (int) $user['id']);

    if ($result['success']) {
        $auditLog->log(
            (int) $user['id'],
            'webauthn_register',
            'Windows Hello credential registered',
            App\AuditLog::getIpAddress(),
            App\AuditLog::getUserAgent()
        );
    }

    echo json_encode($result, JSON_THROW_ON_ERROR);
    exit;
}

// AJAX: Get WebAuthn authentication options (for login page)
if ($action === 'webauthn_authenticate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!validateJsonCsrf()) {
        echo json_encode(['success' => false, 'error' => 'CSRF validation failed.']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $username = trim($input['username'] ?? '');
    $authUser = $userModel->findByUsername($username);

    if (!$authUser) {
        echo json_encode(['success' => false, 'error' => 'User not found.'], JSON_THROW_ON_ERROR);
        exit;
    }

    if (!App\WebAuthn::hasCredentials((int) $authUser['id'])) {
        echo json_encode(['success' => false, 'error' => 'No Windows Hello credentials registered for this user.'], JSON_THROW_ON_ERROR);
        exit;
    }

    $options = App\WebAuthn::getAuthenticationOptions((int) $authUser['id']);
    echo json_encode(['success' => true, 'publicKey' => $options['publicKey']], JSON_THROW_ON_ERROR);
    exit;
}

// AJAX: Verify WebAuthn authentication response (for login page)
if ($action === 'webauthn_authenticate_verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!validateJsonCsrf()) {
        echo json_encode(['success' => false, 'error' => 'CSRF validation failed.']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $credentialId = $input['id'] ?? '';

    $credential = App\WebAuthn::getCredentialById($credentialId);
    if (!$credential) {
        echo json_encode(['success' => false, 'error' => 'Credential not found.'], JSON_THROW_ON_ERROR);
        exit;
    }

    $userId = (int) $credential['user_id'];
    $result = App\WebAuthn::verifyAuthentication($input, $userId);

    if ($result['success']) {
        $authUser = $userModel->getAuthById($userId);
        if ($authUser) {
            completeLogin($authUser, $userModel);
            $auditLog->log(
                $userId,
                'webauthn_login',
                'Signed in with Windows Hello',
                App\AuditLog::getIpAddress(),
                App\AuditLog::getUserAgent()
            );
        }
    }

    echo json_encode($result, JSON_THROW_ON_ERROR);
    exit;
}

$success = pullFlash('success');
$flashError = pullFlash('error');
if (!isset($error) && $flashError) {
    $error = $flashError;
}

if ($action === 'home') {
    $title = 'Welcome to SecureVault';
    include __DIR__ . '/views/home.php';
} elseif ($action === 'login') {
    include __DIR__ . '/views/login.php';
} elseif ($action === 'register') {
    include __DIR__ . '/views/register.php';
} elseif ($action === 'verify_2fa') {
    $title = 'Verify Access';
    include __DIR__ . '/views/verify_2fa.php';
} elseif ($action === 'dashboard') {
    $entries = $entryModel->getAllByUser($user['id']);
    include __DIR__ . '/views/dashboard.php';
} elseif ($action === 'add') {
    include __DIR__ . '/views/add.php';
} elseif ($action === 'edit') {
    include __DIR__ . '/views/edit.php';
} elseif ($action === 'setup_2fa') {
    if (empty($user['two_factor_enabled'])) {
        if (empty($_SESSION['two_factor_setup_secret'])) {
            $_SESSION['two_factor_setup_secret'] = App\TwoFactor::generateSecret();
        }

        $setupSecret = $_SESSION['two_factor_setup_secret'];
        $otpauthUri = App\TwoFactor::buildOtpAuthUri('SecureVault', $user['username'], $setupSecret);
    } else {
        $setupSecret = null;
        $otpauthUri = null;
    }

    $recoveryCodesPreview = $_SESSION['recovery_codes_preview'] ?? null;
    unset($_SESSION['recovery_codes_preview']);
    include __DIR__ . '/views/setup_2fa.php';
} elseif ($action === 'import') {
    include __DIR__ . '/views/import.php';
} elseif ($action === 'webauthn_setup') {
    $credentials = $webauthnModel->getCredentialsForUser((int) $user['id']);
    include __DIR__ . '/views/webauthn_setup.php';
} else {
    redirectTo('home');
}
