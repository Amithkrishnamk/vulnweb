<?php
$pageTitle = 'Employee Profile';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$emp_id = (int)($_GET['id'] ?? 0);
$db = getDBConnection();
$employee = null;
$user_documents = [];

if ($db && $emp_id > 0) {
    // Prepared Query to fetch employee details safely
    $stmt = $db->prepare("
        SELECT e.*, u.employee_code, u.email, u.last_login, d.name as department_name, d.code as department_code, d.location as department_location
        FROM employees e
        JOIN users u ON e.user_id = u.id
        JOIN departments d ON e.department_id = d.id
        WHERE e.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $emp_id]);
    $employee = $stmt->fetch();

    if ($employee) {
        // Fetch documents uploaded by this user
        $docStmt = $db->prepare("
            SELECT * FROM documents 
            WHERE uploaded_by = :uid AND is_public = 1 
            ORDER BY created_at DESC
        ");
        $docStmt->execute([':uid' => $employee['user_id']]);
        $user_documents = $docStmt->fetchAll();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if (!$employee): ?>
    <div class="alert alert-warning py-4 text-center">
        <i class="bi bi-exclamation-triangle display-4 text-warning mb-3"></i>
        <h4 class="alert-heading">Employee Profile Not Found</h4>
        <p>The requested employee ID does not exist or has been removed from the directory.</p>
        <a href="directory.php" class="btn btn-primary btn-sm">Return to Directory</a>
    </div>
<?php else: ?>
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="directory.php">Directory</a></li>
            <li class="breadcrumb-item active"><?= e($employee['first_name'] . ' ' . $employee['last_name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Main Info -->
        <div class="col-lg-4">
            <div class="card hub-card text-center p-4">
                <div class="avatar-placeholder mb-3">
                    <?= strtoupper(substr($employee['first_name'], 0, 1) . substr($employee['last_name'], 0, 1)) ?>
                </div>
                <h4 class="fw-bold mb-1"><?= e($employee['first_name'] . ' ' . $employee['last_name']) ?></h4>
                <p class="text-primary fw-semibold mb-2"><?= e($employee['position']) ?></p>
                
                <div class="mb-3">
                    <span class="badge badge-dept me-1"><?= e($employee['department_name']) ?></span>
                    <span class="badge bg-dark">ID: <?= e($employee['employee_code']) ?></span>
                </div>

                <hr>

                <div class="text-start">
                    <h6 class="text-uppercase text-muted small fw-bold mb-3">Contact Information</h6>
                    <p class="mb-2"><i class="bi bi-envelope text-primary me-2"></i><?= e($employee['email']) ?></p>
                    <p class="mb-2"><i class="bi bi-telephone text-primary me-2"></i><?= e($employee['phone'] ?: 'Not Provided') ?></p>
                    <p class="mb-0"><i class="bi bi-geo-alt text-primary me-2"></i><?= e($employee['office_location'] ?: 'Main Office') ?></p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card hub-card mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-person-vcard text-primary me-2"></i>Employment Details</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="small text-muted d-block">Department</label>
                            <span class="fw-semibold text-dark"><?= e($employee['department_name']) ?> (<?= e($employee['department_code']) ?>)</span>
                        </div>
                        <div class="col-sm-6">
                            <label class="small text-muted d-block">Line Manager</label>
                            <span class="fw-semibold text-dark"><?= e($employee['manager_name'] ?: 'Executive Board') ?></span>
                        </div>
                        <div class="col-sm-6">
                            <label class="small text-muted d-block">Department Location</label>
                            <span class="fw-semibold text-dark"><?= e($employee['department_location']) ?></span>
                        </div>
                        <div class="col-sm-6">
                            <label class="small text-muted d-block">Hire Date</label>
                            <span class="fw-semibold text-dark"><?= e($employee['hire_date'] ?: 'N/A') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Downloadable Documents Widget -->
            <div class="card hub-card">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-folder2 text-warning me-2"></i>Uploaded Documents</h5>
                    <span class="badge bg-secondary"><?= count($user_documents) ?> Files</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($user_documents)): ?>
                        <p class="text-muted p-4 text-center mb-0">No public documents uploaded by this employee.</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($user_documents as $doc): ?>
                                <div class="list-group-item d-flex align-items-center justify-content-between p-3">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-file-earmark-text text-primary fs-4 me-3"></i>
                                        <div>
                                            <div class="fw-bold text-dark"><?= e($doc['title']) ?></div>
                                            <small class="text-muted"><?= e($doc['category']) ?> &bull; <?= round($doc['file_size'] / 1024, 1) ?> KB</small>
                                        </div>
                                    </div>
                                    <a href="documents.php?download=<?= e($doc['id']) ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
