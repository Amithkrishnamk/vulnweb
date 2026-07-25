<?php
$pageTitle = 'Employee Dashboard';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$user_session = get_current_user_data();

$db = getDBConnection();
$employee = null;
$announcements = [];
$recent_documents = [];
$total_employees = 0;
$total_departments = 0;

if ($db) {
    // Fetch profile details for logged in user
    $empStmt = $db->prepare("
        SELECT e.*, d.name as department_name, d.code as department_code, u.email, u.employee_code, u.last_login
        FROM employees e
        JOIN users u ON e.user_id = u.id
        JOIN departments d ON e.department_id = d.id
        WHERE u.id = :uid
    ");
    $empStmt->execute([':uid' => $user_session['id']]);
    $employee = $empStmt->fetch();

    // Fetch pinned and latest announcements
    $annStmt = $db->query("
        SELECT a.*, e.first_name, e.last_name 
        FROM announcements a
        LEFT JOIN users u ON a.author_id = u.id
        LEFT JOIN employees e ON e.user_id = u.id
        ORDER BY a.is_pinned DESC, a.created_at DESC 
        LIMIT 5
    ");
    $announcements = $annStmt->fetchAll();

    // Fetch latest 4 documents
    $docStmt = $db->query("
        SELECT d.*, u.employee_code, e.first_name, e.last_name 
        FROM documents d
        JOIN users u ON d.uploaded_by = u.id
        LEFT JOIN employees e ON e.user_id = u.id
        WHERE d.is_public = 1
        ORDER BY d.created_at DESC 
        LIMIT 4
    ");
    $recent_documents = $docStmt->fetchAll();

    // Quick Stats
    $total_employees = $db->query("SELECT COUNT(*) FROM employees")->fetchColumn();
    $total_departments = $db->query("SELECT COUNT(*) FROM departments")->fetchColumn();
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Welcome Banner -->
<div class="p-4 mb-4 bg-white border rounded-3 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between">
    <div>
        <h1 class="h3 mb-1 font-weight-bold">Welcome back, <?= e($employee['first_name'] ?? $user_session['first_name']) ?>!</h1>
        <p class="text-muted mb-0">
            <span class="badge bg-secondary me-2"><?= e($employee['department_name'] ?? 'General') ?></span>
            <?= e($employee['position'] ?? 'Employee') ?> | Code: <code><?= e($user_session['employee_code']) ?></code>
        </p>
    </div>
    <div class="mt-3 mt-md-0 text-md-end">
        <div class="small text-muted">Last System Login:</div>
        <div class="fw-semibold"><i class="bi bi-clock-history me-1"></i><?= e($employee['last_login'] ?? 'Just now') ?></div>
    </div>
</div>

<div class="row g-4">
    <!-- Main Content Area -->
    <div class="col-lg-8">
        <!-- Announcements Card -->
        <div class="card hub-card mb-4">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                <h5 class="mb-0 text-primary fw-bold">
                    <i class="bi bi-megaphone-fill me-2"></i>Company News &amp; Announcements
                </h5>
                <span class="badge bg-primary rounded-pill"><?= count($announcements) ?> Updates</span>
            </div>
            <div class="card-body">
                <?php if (empty($announcements)): ?>
                    <p class="text-muted my-3 text-center">No announcements published at this time.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($announcements as $ann): ?>
                            <div class="list-group-item px-0 py-3">
                                <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                    <h6 class="mb-1 fw-bold text-dark">
                                        <?php if ($ann['is_pinned']): ?>
                                            <span class="badge bg-warning text-dark me-1"><i class="bi bi-pin-angle-fill"></i> Pinned</span>
                                        <?php endif; ?>
                                        <?= e($ann['title']) ?>
                                    </h6>
                                    <small class="text-muted"><?= date('M d, Y', strtotime($ann['created_at'])) ?></small>
                                </div>
                                <p class="mb-2 text-secondary"><?= nl2br(e($ann['content'])) ?></p>
                                <small class="text-muted">
                                    <i class="bi bi-person me-1"></i>Posted by <?= e($ann['first_name'] . ' ' . $ann['last_name']) ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Documents Card -->
        <div class="card hub-card">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                <h5 class="mb-0 text-dark fw-bold">
                    <i class="bi bi-folder2-open me-2 text-warning"></i>Recent Corporate Documents
                </h5>
                <a href="documents.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Uploaded By</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_documents as $doc): ?>
                                <tr>
                                    <td>
                                        <i class="bi bi-file-earmark-pdf text-danger me-2 fs-5"></i>
                                        <strong><?= e($doc['title']) ?></strong>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?= e($doc['category']) ?></span></td>
                                    <td class="small text-muted"><?= e($doc['first_name'] . ' ' . $doc['last_name']) ?></td>
                                    <td class="text-end">
                                        <a href="documents.php?download=<?= e($doc['id']) ?>" class="btn btn-sm btn-light border">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar / Quick Actions -->
    <div class="col-lg-4">
        <!-- Profile Summary Card -->
        <div class="card hub-card mb-4 text-center p-3">
            <div class="avatar-placeholder mb-3">
                <?= strtoupper(substr($user_session['first_name'], 0, 1)) ?>
            </div>
            <h5 class="mb-1 fw-bold"><?= e($user_session['first_name'] . ' ' . $user_session['last_name']) ?></h5>
            <p class="text-muted small mb-2"><?= e($user_session['email']) ?></p>
            <span class="badge bg-info text-dark align-self-center mb-3">
                Role: <?= e($user_session['role_name']) ?>
            </span>
            <a href="profile.php?id=<?= e($employee['id'] ?? 1) ?>" class="btn btn-sm btn-outline-dark w-100">
                <i class="bi bi-person-lines-fill me-1"></i>View Profile Details
            </a>
        </div>

        <!-- Quick Navigation -->
        <div class="card hub-card mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-compass me-2 text-primary"></i>Quick Actions</h6>
            </div>
            <div class="list-group list-group-flush">
                <a href="directory.php" class="list-group-item list-group-item-action d-flex align-items-center">
                    <i class="bi bi-search text-primary me-3 fs-5"></i>
                    <div>
                        <div class="fw-semibold">Employee Directory</div>
                        <small class="text-muted">Search staff &amp; contacts</small>
                    </div>
                </a>
                <a href="documents.php" class="list-group-item list-group-item-action d-flex align-items-center">
                    <i class="bi bi-upload text-success me-3 fs-5"></i>
                    <div>
                        <div class="fw-semibold">Document Portal</div>
                        <small class="text-muted">Upload &amp; download files</small>
                    </div>
                </a>
                <a href="change_password.php" class="list-group-item list-group-item-action d-flex align-items-center">
                    <i class="bi bi-shield-lock text-warning me-3 fs-5"></i>
                    <div>
                        <div class="fw-semibold">Security &amp; Password</div>
                        <small class="text-muted">Update login credentials</small>
                    </div>
                </a>
            </div>
        </div>

        <!-- Stats Widget -->
        <div class="card hub-card bg-primary text-white p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 mb-1">Company Overview</h6>
                    <h4 class="mb-0 fw-bold"><?= $total_employees ?> Employees</h4>
                    <small><?= $total_departments ?> Active Departments</small>
                </div>
                <i class="bi bi-building display-4 opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
