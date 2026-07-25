<?php
$pageTitle = 'System Audit Logs';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$db = getDBConnection();

$logs = [];
if ($db) {
    $stmt = $db->query("
        SELECT l.*, u.employee_code, u.email 
        FROM audit_logs l 
        LEFT JOIN users u ON l.user_id = u.id 
        ORDER BY l.created_at DESC 
        LIMIT 100
    ");
    $logs = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 font-weight-bold mb-1"><i class="bi bi-journal-text text-danger me-2"></i>System Audit Logs</h2>
        <p class="text-muted mb-0">Track real-time authentication events, document access, and security activities.</p>
    </div>
    <span class="badge bg-secondary p-2">Showing last 100 log entries</span>
</div>

<div class="card hub-card">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold"><i class="bi bi-list-columns-reverse me-2"></i>Activity Event Trail</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 font-monospace small">
                <thead class="table-dark">
                    <tr>
                        <th>#ID</th>
                        <th>Timestamp</th>
                        <th>User Code</th>
                        <th>Action</th>
                        <th>Event Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No audit events recorded.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td>#<?= $log['id'] ?></td>
                                <td><?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?></td>
                                <td>
                                    <?php if ($log['employee_code']): ?>
                                        <span class="badge bg-primary"><?= e($log['employee_code']) ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">System</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e($log['action']) ?></span></td>
                                <td><?= e($log['details'] ?: 'N/A') ?></td>
                                <td><code><?= e($log['ip_address']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
