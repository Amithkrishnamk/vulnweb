<?php
$pageTitle = 'Password Reset';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="alert alert-danger">Please enter a valid email address.</div>';
    } else {
        // Training note message
        $message = '<div class="alert alert-success">If an account with that email exists, password reset instructions have been sent. (Educational Simulation)</div>';
        log_activity('PASSWORD_RESET_REQUEST', 'Requested for email: ' . $email);
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="login-container">
    <div class="card hub-card p-4">
        <h3 class="h5 mb-3"><i class="bi bi-arrow-counterclockwise text-primary me-2"></i>Reset Password</h3>
        <p class="text-muted small">Enter your corporate email address to receive password recovery instructions.</p>
        
        <?= $message ?>

        <form action="reset_password.php" method="POST">
            <div class="mb-3">
                <label for="email" class="form-label">Corporate Email</label>
                <input type="email" class="form-control" id="email" name="email" required placeholder="user@corp.local">
            </div>
            <button type="submit" class="btn btn-primary w-100 mb-2">Request Reset Link</button>
            <a href="index.php" class="btn btn-outline-secondary w-100">Back to Login</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
