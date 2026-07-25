<?php
$pageTitle = 'Home';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<div class="row align-items-center py-5">
    <div class="col-lg-6 mb-4 mb-lg-0">
        <span class="badge bg-primary px-3 py-2 rounded-pill mb-3 fw-normal">
            <i class="bi bi-shield-check me-1"></i> Corporate Management &amp; Training Platform
        </span>
        <h1 class="display-4 fw-extrabold text-dark tracking-tight mb-3">
            Employee Hub Portal
        </h1>
        <p class="lead text-secondary mb-4">
            A consolidated corporate environment for staff directory lookup, document management, department administration, and security awareness.
        </p>
        <div class="d-flex flex-wrap gap-3">
            <?php if (is_logged_in()): ?>
                <a href="dashboard.php" class="btn btn-primary btn-lg px-4 fw-semibold shadow-sm">
                    <i class="bi bi-speedometer2 me-2"></i>Go to Dashboard
                </a>
            <?php else: ?>
                <a href="index.php" class="btn btn-primary btn-lg px-4 fw-semibold shadow-sm">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In to Portal
                </a>
                <a href="register.php" class="btn btn-outline-secondary btn-lg px-4 fw-semibold">
                    <i class="bi bi-person-plus me-2"></i>Create Account
                </a>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6 text-center">
        <div class="card hub-card border-0 p-4 bg-white shadow-lg rounded-4">
            <div class="p-4 bg-light rounded-3 mb-3">
                <i class="bi bi-building-gear display-1 text-primary"></i>
            </div>
            <h4 class="fw-bold mb-2">Corporate Portal Features</h4>
            <p class="text-muted small mb-0">Role-based security, document governance, staff directory, and real-time event logging.</p>
        </div>
    </div>
</div>

<hr class="my-5">

<!-- Feature Cards Grid -->
<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="card hub-card h-100 p-4 border-0 shadow-sm text-center">
            <div class="mb-3 text-primary">
                <i class="bi bi-people-fill display-5"></i>
            </div>
            <h5 class="fw-bold">Employee Directory</h5>
            <p class="text-muted small mb-0">Browse company staff profiles, search team members by department, and view contact details.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card hub-card h-100 p-4 border-0 shadow-sm text-center">
            <div class="mb-3 text-success">
                <i class="bi bi-folder-check display-5"></i>
            </div>
            <h5 class="fw-bold">Document Management</h5>
            <p class="text-muted small mb-0">Upload, categorize, and securely access corporate forms, HR policies, and training materials.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card hub-card h-100 p-4 border-0 shadow-sm text-center">
            <div class="mb-3 text-warning">
                <i class="bi bi-shield-lock-fill display-5"></i>
            </div>
            <h5 class="fw-bold">Security &amp; Governance</h5>
            <p class="text-muted small mb-0">Built-in audit trail logging, password policy enforcement, and role-based administrative oversight.</p>
        </div>
    </div>
</div>

<!-- Laboratory & Training Notice -->
<div class="p-4 bg-dark text-white rounded-3 shadow-sm d-flex flex-column flex-md-row align-items-center justify-content-between">
    <div>
        <h5 class="fw-bold mb-1"><i class="bi bi-info-circle text-info me-2"></i>Educational Training Environment</h5>
        <p class="mb-0 text-white-50 small">Accompanied by instructor guides and student lab manuals for secure coding and code auditing exercises.</p>
    </div>
    <a href="docs/STUDENT_LAB_MANUAL.md" class="btn btn-outline-light btn-sm mt-3 mt-md-0 fw-semibold">View Lab Manual</a>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
