<?php
$pageTitle = 'Password Management';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$user = get_current_user_data();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!validate_csrf_token($token)) {
        $error = 'Invalid security token.';
    } elseif (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All password fields are required.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New password and confirmation do not match.';
    } elseif (strlen($new_password) < 8) {
        $error = 'New password must be at least 8 characters in length.';
    } else {
        $db = getDBConnection();
        if ($db) {
            $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $user['id']]);
            $hash = $stmt->fetchColumn();

            if (!password_verify($current_password, $hash)) {
                $error = 'Current password is incorrect.';
                log_activity('PASSWORD_CHANGE_FAIL', 'Incorrect current password specified');
            } else {
                $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $upStmt = $db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
                $upStmt->execute([':hash' => $new_hash, ':id' => $user['id']]);

                log_activity('PASSWORD_CHANGE_SUCCESS', 'Password updated successfully');
                $success = 'Your password has been changed successfully!';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card hub-card p-4">
            <div class="d-flex align-items-center mb-3">
                <i class="bi bi-shield-lock text-primary display-5 me-3"></i>
                <div>
                    <h3 class="h4 mb-0 font-weight-bold">Password &amp; Security Policy</h3>
                    <p class="text-muted small mb-0">Update your account authentication credentials</p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success py-2 small"><?= e($success) ?></div>
            <?php endif; ?>

            <form action="change_password.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">

                <div class="mb-3">
                    <label for="current_password" class="form-label font-weight-bold">Current Password</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label font-weight-bold">New Password</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                    <div class="progress mt-2" style="height: 6px;">
                        <div id="password-strength-bar" class="progress-bar" role="progressbar" style="width: 0%"></div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label font-weight-bold">Confirm New Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                </div>

                <!-- Password Policy Accordion / Checklist -->
                <div class="bg-light p-3 rounded mb-4 border">
                    <h6 class="fw-bold mb-2 small text-dark"><i class="bi bi-check2-square text-success me-1"></i> Corporate Password Complexity Policy:</h6>
                    <ul class="mb-0 small text-muted ps-3">
                        <li>Minimum length of 8 characters</li>
                        <li>At least one uppercase letter (A-Z)</li>
                        <li>At least one numeric digit (0-9)</li>
                        <li>At least one special character (!@#$%^&amp;*)</li>
                    </ul>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                    <i class="bi bi-key me-2"></i>Update Password
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
