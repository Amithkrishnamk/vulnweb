<?php
$pageTitle = 'Document Governance';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$db = getDBConnection();
$error = '';
$success = '';

// Delete Document Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_document') {
    $token = $_POST['csrf_token'] ?? '';
    $doc_id = (int)($_POST['document_id'] ?? 0);

    if (!validate_csrf_token($token)) {
        $error = 'Invalid CSRF token.';
    } elseif ($doc_id > 0 && $db) {
        $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $doc_id]);
        $doc = $stmt->fetch();

        if ($doc) {
            $filepath = UPLOAD_DIR . $doc['filename'];
            if (file_exists($filepath)) {
                @unlink($filepath);
            }
            $delStmt = $db->prepare("DELETE FROM documents WHERE id = :id");
            $delStmt->execute([':id' => $doc_id]);

            log_activity('DOCUMENT_DELETE', 'Deleted document: ' . $doc['title']);
            $success = 'Document deleted successfully!';
        }
    }
}

$documents = [];
if ($db) {
    $stmt = $db->query("
        SELECT d.*, u.employee_code, e.first_name, e.last_name 
        FROM documents d
        JOIN users u ON d.uploaded_by = u.id
        LEFT JOIN employees e ON e.user_id = u.id
        ORDER BY d.created_at DESC
    ");
    $documents = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 font-weight-bold mb-1"><i class="bi bi-folder2-open text-warning me-2"></i>Document Governance</h2>
        <p class="text-muted mb-0">Manage corporate files, review uploads, and purge outdated assets.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger py-2"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success py-2"><?= e($success) ?></div>
<?php endif; ?>

<div class="card hub-card">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold"><i class="bi bi-shield-check me-2 text-primary"></i>Managed Document Records</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Uploaded By</th>
                        <th>Original Filename</th>
                        <th>Size</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($documents)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No documents stored.</td></tr>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td><strong class="text-dark"><?= e($doc['title']) ?></strong></td>
                                <td><span class="badge bg-light text-dark border"><?= e($doc['category']) ?></span></td>
                                <td><small><?= e($doc['first_name'] . ' ' . $doc['last_name']) ?> (<code><?= e($doc['employee_code']) ?></code>)</small></td>
                                <td><small class="text-muted"><code><?= e($doc['original_name']) ?></code></small></td>
                                <td><small class="text-muted"><?= round($doc['file_size'] / 1024, 1) ?> KB</small></td>
                                <td><small class="text-muted"><?= date('Y-m-d', strtotime($doc['created_at'])) ?></small></td>
                                <td class="text-end">
                                    <form action="admin/documents.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this document?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_document">
                                        <input type="hidden" name="document_id" value="<?= $doc['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
