<?php
$pageTitle = 'Create Account';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect logged in users to dashboard
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

$db = getDBConnection();
$departments = [];
if ($db) {
    $departments = $db->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $employee_code = trim($_POST['employee_code'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $department_id = (int)($_POST['department_id'] ?? 0);
    $position = trim($_POST['position'] ?? 'Staff Member');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!validate_csrf_token($token)) {
        $error = 'Invalid security token. Please try again.';
    } elseif (empty($employee_code) || empty($email) || empty($first_name) || empty($last_name) || empty($password)) {
        $error = 'All required registration fields must be completed.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid corporate email address.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } else {
        if ($db) {
            // Check if Employee Code or Email already exists
            $checkStmt = $db->prepare("SELECT id FROM users WHERE employee_code = :code OR email = :email LIMIT 1");
            $checkStmt->execute([':code' => $employee_code, ':email' => $email]);
            if ($checkStmt->fetch()) {
                $error = 'An account with that Employee Code or Email already exists.';
            } else {
                try {
                    $db->beginTransaction();

                    $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                    // Default user role: 2 (Employee)
                    $uStmt = $db->prepare("
                        INSERT INTO users (employee_code, email, password_hash, role_id, is_active) 
                        VALUES (:code, :email, :pass, 2, 1)
                    ");
                    $uStmt->execute([
                        ':code' => $employee_code,
                        ':email' => $email,
                        ':pass' => $pass_hash
                    ]);
                    $user_id = $db->lastInsertId();

                    $eStmt = $db->prepare("
                        INSERT INTO employees (user_id, first_name, last_name, department_id, position, hire_date) 
                        VALUES (:uid, :fname, :lname, :dept, :pos, CURDATE())
                    ");
                    $eStmt->execute([
                        ':uid' => $user_id,
                        ':fname' => $first_name,
                        ':lname' => $last_name,
                        ':dept' => $department_id > 0 ? $department_id : 1,
                        ':pos' => $position
                    ]);

                    $db->commit();
                    log_activity('ACCOUNT_REGISTER', 'New account registered: ' . $employee_code);

                    $_SESSION['flash_success'] = 'Account created successfully! You can now log in.';
                    header('Location: index.php');
                    exit;
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="login-container" style="max-width: 540px;">
    <div class="card hub-card p-4">
        <div class="login-header text-center mb-4">
            <div class="text-primary mb-2">
                <i class="bi bi-person-plus-fill display-4"></i>
            </div>
            <h2 class="h4 mb-1 fw-bold">Create Employee Account</h2>
            <p class="text-muted small">Employee Registration Portal</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small" role="alert">
                <i class="bi bi-exclamation-octagon me-1"></i><?= e($error) ?>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="employee_code" class="form-label font-weight-bold">Employee Code</label>
                    <input type="text" class="form-control" id="employee_code" name="employee_code" 
                           placeholder="e.g. EMP010" required autofocus>
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label font-weight-bold">Corporate Email</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           placeholder="user@corp.local" required>
                </div>

                <div class="col-md-6">
                    <label for="first_name" class="form-label font-weight-bold">First Name</label>
                    <input type="text" class="form-control" id="first_name" name="first_name" required>
                </div>
                <div class="col-md-6">
                    <label for="last_name" class="form-label font-weight-bold">Last Name</label>
                    <input type="text" class="form-control" id="last_name" name="last_name" required>
                </div>

                <div class="col-md-6">
                    <label for="department_id" class="form-label font-weight-bold">Department</label>
                    <select class="form-select" id="department_id" name="department_id" required>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="position" class="form-label font-weight-bold">Job Title / Position</label>
                    <input type="text" class="form-control" id="position" name="position" 
                           placeholder="e.g. Staff Analyst" required>
                </div>

                <div class="col-md-6">
                    <label for="password" class="form-label font-weight-bold">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <div class="col-md-6">
                    <label for="confirm_password" class="form-label font-weight-bold">Confirm Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mt-4">
                <i class="bi bi-person-check me-2"></i>Register Account
            </button>
        </form>

        <hr class="my-4">

        <div class="text-center">
            <span class="text-muted small">Already have an account?</span>
            <a href="index.php" class="small fw-bold text-decoration-none ms-1">Sign In here</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
