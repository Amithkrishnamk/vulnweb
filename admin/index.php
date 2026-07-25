<?php
$pageTitle = 'Administration Dashboard';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$db = getDBConnection();

$total_employees = 0;
$total_departments = 0;
$total_documents = 0;
$recent_logs = [];

if ($db) {
    $total_employees = $db->query("SELECT COUNT(*) FROM employees")->fetchColumn();
    $total_departments = $db->query("SELECT COUNT(*) FROM departments")->fetchColumn();
    $total_documents = $db->query("SELECT COUNT(*) FROM documents")->fetchColumn();

    $logStmt = $db->query("
        SELECT l.*, u.employee_code 
        FROM audit_logs l 
        LEFT JOIN users u ON l.user_id = u.id 
        ORDER BY l.created_at DESC 
        LIMIT 6
    ");
    $recent_logs = $logStmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 font-weight-bold mb-1 text-danger">
            <i class="bi bi-shield-lock-fill me-2"></i>Administration Dashboard
        </h2>
        <p class="text-muted mb-0">System configuration, audit monitoring, and organization governance.</p>
    </div>
    <span class="badge bg-danger p-2"><i class="bi bi-shield-check me-1"></i>Admin Privilege Level Active</span>
</div>

<!-- Admin Statistics Overview -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card hub-card border-left-primary p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Total Employees</span>
                    <h3 class="mb-0 fw-bold mt-1 text-dark"><?= $total_employees ?></h3>
                </div>
                <div class="bg-primary text-white p-3 rounded-circle">
                    <i class="bi bi-people fs-3"></i>
                </div>
            </div>
            <a href="admin/employees.php" class="small text-decoration-none mt-2 d-inline-block">Manage Staff &rarr;</a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card hub-card p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Departments</span>
                    <h3 class="mb-0 fw-bold mt-1 text-dark"><?= $total_departments ?></h3>
                </div>
                <div class="bg-success text-white p-3 rounded-circle">
                    <i class="bi bi-diagram-3 fs-3"></i>
                </div>
            </div>
            <a href="admin/departments.php" class="small text-decoration-none mt-2 d-inline-block">Manage Departments &rarr;</a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card hub-card p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Documents Stored</span>
                    <h3 class="mb-0 fw-bold mt-1 text-dark"><?= $total_documents ?></h3>
                </div>
                <div class="bg-warning text-dark p-3 rounded-circle">
                    <i class="bi bi-folder2-open fs-3"></i>
                </div>
            </div>
            <a href="admin/documents.php" class="small text-decoration-none mt-2 d-inline-block">Document Governance &rarr;</a>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Admin Controls -->
    <div class="col-lg-6">
        <div class="card hub-card h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-sliders me-2 text-primary"></i>System Controls</h5>
            </div>
            <div class="list-group list-group-flush">
                <a href="admin/employees.php" class="list-group-item list-group-item-action py-3">
                    <div class="fw-bold"><i class="bi bi-person-gear text-primary me-2"></i>Employee Management</div>
                    <small class="text-muted">Create new staff accounts, assign department roles, or deactivate users.</small>
                </a>
                <a href="admin/departments.php" class="list-group-item list-group-item-action py-3">
                    <div class="fw-bold"><i class="bi bi-building text-success me-2"></i>Department Management</div>
                    <small class="text-muted">Configure organizational units, department codes, and budget allocations.</small>
                </a>
                <a href="admin/documents.php" class="list-group-item list-group-item-action py-3">
                    <div class="fw-bold"><i class="bi bi-journal-check text-warning me-2"></i>Document Moderation</div>
                    <small class="text-muted">Review, approve, or delete user uploaded files.</small>
                </a>
                <a href="admin/logs.php" class="list-group-item list-group-item-action py-3">
                    <div class="fw-bold"><i class="bi bi-shield-shaded text-danger me-2"></i>Security Audit Log</div>
                    <small class="text-muted">Inspect real-time authentication logs, system events, and security traces.</small>
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Audit Activity -->
    <div class="col-lg-6">
        <div class="card hub-card h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-activity text-danger me-2"></i>Recent System Activity</h5>
                <a href="admin/logs.php" class="btn btn-sm btn-outline-danger">Full Logs</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_logs as $log): ?>
                                <tr>
                                    <td class="text-muted"><?= date('H:i:s M d', strtotime($log['created_at'])) ?></td>
                                    <td><code><?= e($log['employee_code'] ?: 'System') ?></code></td>
                                    <td><span class="badge bg-light text-dark border"><?= e($log['action']) ?></span></td>
                                    <td class="text-muted"><?= e($log['ip_address']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
