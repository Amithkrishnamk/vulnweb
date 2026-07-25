<?php
$pageTitle = 'Login';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$remember_user = $_COOKIE['remember_employee_id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['employee_code'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    $token = $_POST['csrf_token'] ?? '';

    if (!validate_csrf_token($token)) {
        $error = 'Invalid security token. Please try again.';
    } elseif (empty($login_input) || empty($password)) {
        $error = 'Please enter both Employee ID / Email and password.';
    } else {
        $db = getDBConnection();
        if (!$db) {
            $error = 'Database connection error. Please verify database setup.';
        } else {
            // Prepared statement to fetch user record safely
            $stmt = $db->prepare("
                SELECT u.*, r.name as role_name, e.first_name, e.last_name 
                FROM users u
                JOIN roles r ON u.role_id = r.id
                LEFT JOIN employees e ON e.user_id = u.id
                WHERE (u.employee_code = :input OR u.email = :input) AND u.is_active = 1
                LIMIT 1
            ");
            $stmt->execute([':input' => $login_input]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Regenerate session ID to prevent Session Fixation
                session_regenerate_id(true);

                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'employee_code' => $user['employee_code'],
                    'email' => $user['email'],
                    'role_id' => $user['role_id'],
                    'role_name' => $user['role_name'],
                    'first_name' => $user['first_name'] ?? 'User',
                    'last_name' => $user['last_name'] ?? ''
                ];

                // Handle remember cookie
                if ($remember) {
                    setcookie('remember_employee_id', $login_input, time() + (86400 * 30), "/", "", false, true);
                } else {
                    setcookie('remember_employee_id', '', time() - 3600, "/");
                }

                // Update last login
                $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
                $updateStmt->execute([':id' => $user['id']]);

                log_activity('LOGIN_SUCCESS', 'User logged in via portal');
                $_SESSION['flash_success'] = 'Welcome back, ' . ($user['first_name'] ?? 'User') . '!';
                header('Location: dashboard.php');
                exit;
            } else {
                log_activity('LOGIN_FAILED', 'Failed login attempt for: ' . $login_input);
                $error = 'Invalid Employee ID/Email or password combination.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="login-container">
    <div class="card hub-card p-4">
        <div class="login-header text-center mb-4">
            <div class="text-primary mb-2">
                <i class="bi bi-shield-lock-fill display-4"></i>
            </div>
            <h2 class="h4 mb-1 fw-bold">Employee Hub Login</h2>
            <p class="text-muted small">Corporate Portal &amp; Training Environment</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small" role="alert">
                <i class="bi bi-exclamation-octagon me-1"></i><?= e($error) ?>
            </div>
        <?php endif; ?>

        <form action="index.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">
            
            <div class="mb-3">
                <label for="employee_code" class="form-label font-weight-bold">Employee ID / Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control" id="employee_code" name="employee_code" 
                           value="<?= e($remember_user) ?>" placeholder="Enter Employee ID or Email" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label for="password" class="form-label font-weight-bold">Password</label>
                    <a href="reset_password.php" class="small text-decoration-none text-muted">Forgot Password?</a>
                </div>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="Enter your password" required>
                </div>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="remember" name="remember" <?= $remember_user ? 'checked' : '' ?>>
                <label class="form-check-label small" for="remember">
                    Remember Employee ID
                </label>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mb-3">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
        </form>

        <hr class="my-4">

        <div class="text-center">
            <span class="text-muted small">Don't have an account yet?</span>
            <a href="register.php" class="btn btn-outline-secondary btn-sm w-100 mt-2 fw-semibold">
                <i class="bi bi-person-plus me-1"></i>Create New Account
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
