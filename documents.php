<?php
$pageTitle = 'Document Management';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$user = get_current_user_data();
$db = getDBConnection();

$error = '';
$success = '';

// Handle Download Request
if (isset($_GET['download'])) {
    $doc_id = (int)$_GET['download'];
    if ($db && $doc_id > 0) {
        $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id AND is_public = 1 LIMIT 1");
        $stmt->execute([':id' => $doc_id]);
        $doc = $stmt->fetch();

        if ($doc) {
            $filepath = UPLOAD_DIR . $doc['filename'];
            
            // Path traversal protection: Ensure target file resides inside UPLOAD_DIR
            $real_upload_dir = realpath(UPLOAD_DIR);
            $real_filepath = realpath($filepath);

            if ($real_filepath && strpos($real_filepath, $real_upload_dir) === 0 && file_exists($real_filepath)) {
                log_activity('DOCUMENT_DOWNLOAD', 'Downloaded doc ID: ' . $doc_id);
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($doc['original_name']) . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($real_filepath));
                readfile($real_filepath);
                exit;
            } else {
                // If physical file absent, serve educational fallback doc response
                log_activity('DOCUMENT_DOWNLOAD_SIMULATED', 'Simulated download for: ' . $doc['title']);
                header('Content-Type: text/plain');
                header('Content-Disposition: attachment; filename="' . basename($doc['original_name']) . '.txt"');
                echo "=== EMPLOYEE HUB EDUCATIONAL DOCUMENT ===\n";
                echo "Document Title: " . $doc['title'] . "\n";
                echo "Category: " . $doc['category'] . "\n";
                echo "Notice: Standard corporate document sample for security lab environment.\n";
                exit;
            }
        } else {
            $_SESSION['flash_error'] = 'Requested document was not found or access is restricted.';
            header('Location: documents.php');
            exit;
        }
    }
}

// Handle Upload Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['document_file'])) {
    $token = $_POST['csrf_token'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'General HR');
    $file = $_FILES['document_file'];

    if (!validate_csrf_token($token)) {
        $error = 'Invalid CSRF security token.';
    } elseif (empty($title)) {
        $error = 'Please provide a document title.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Error occurred during file upload. Code: ' . $file['error'];
    } elseif ($file['size'] > MAX_UPLOAD_SIZE) {
        $error = 'File size exceeds maximum permitted limit (5MB).';
    } else {
        // Secure validation of file extension & MIME type
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        global $ALLOWED_FILE_TYPES;
        if (!array_key_exists($mime_type, $ALLOWED_FILE_TYPES)) {
            $error = 'Forbidden file type (' . e($mime_type) . '). Only PDF, DOCX, XLSX, TXT, JPG, PNG allowed.';
        } else {
            // Generate safe non-colliding random filename
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }
            $safe_filename = 'doc_' . bin2hex(random_bytes(10)) . '.' . $file_ext;
            $target_path = UPLOAD_DIR . $safe_filename;

            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                if ($db) {
                    $insStmt = $db->prepare("
                        INSERT INTO documents (title, category, filename, original_name, file_size, uploaded_by, is_public) 
                        VALUES (:title, :cat, :fname, :oname, :fsize, :uid, 1)
                    ");
                    $insStmt->execute([
                        ':title' => $title,
                        ':cat' => $category,
                        ':fname' => $safe_filename,
                        ':oname' => $file['name'],
                        ':fsize' => $file['size'],
                        ':uid' => $user['id']
                    ]);
                    log_activity('DOCUMENT_UPLOAD', 'Uploaded: ' . $title);
                    $success = 'Document uploaded successfully!';
                }
            } else {
                $error = 'Failed to save uploaded file to storage directory.';
            }
        }
    }
}

// Fetch all public documents
$documents = [];
if ($db) {
    $docQuery = $db->query("
        SELECT d.*, u.employee_code, e.first_name, e.last_name 
        FROM documents d
        JOIN users u ON d.uploaded_by = u.id
        LEFT JOIN employees e ON e.user_id = u.id
        ORDER BY d.created_at DESC
    ");
    $documents = $docQuery->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 font-weight-bold mb-1"><i class="bi bi-file-earmark-arrow-up text-primary me-2"></i>Document Management</h2>
        <p class="text-muted mb-0">Upload, view, and manage corporate forms, policies, and staff documents.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#uploadFormCard">
        <i class="bi bi-cloud-upload me-1"></i>Upload Document
    </button>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger py-2"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success py-2"><?= e($success) ?></div>
<?php endif; ?>

<!-- Upload Form Card (Collapsible) -->
<div class="collapse mb-4 <?= ($error || $success) ? 'show' : '' ?>" id="uploadFormCard">
    <div class="card hub-card border-primary">
        <div class="card-header bg-primary text-white py-3">
            <h5 class="mb-0 h6"><i class="bi bi-file-earmark-plus me-2"></i>Upload Corporate Document</h5>
        </div>
        <div class="card-body">
            <form action="documents.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label font-weight-bold">Document Title</label>
                        <input type="text" class="form-control" id="title" name="title" required placeholder="e.g. Travel Expense Reimbursement Form">
                    </div>
                    <div class="col-md-6">
                        <label for="category" class="form-label font-weight-bold">Category</label>
                        <select class="form-select" id="category" name="category" required>
                            <option value="HR Policy">HR Policy</option>
                            <option value="IT Guidelines">IT Guidelines</option>
                            <option value="Finance Forms">Finance Forms</option>
                            <option value="Training Certificate">Training Certificate</option>
                            <option value="General">General</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label for="document_file" class="form-label font-weight-bold">Select File</label>
                        <input type="file" class="form-control" id="document_file" name="document_file" required>
                        <div class="form-text">Accepted types: PDF, DOCX, XLSX, TXT, JPG, PNG (Max 5MB).</div>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="button" class="btn btn-light me-2" data-bs-toggle="collapse" data-bs-target="#uploadFormCard">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Submit Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Documents List -->
<div class="card hub-card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="bi bi-files me-2 text-primary"></i>Available Documents</h5>
        <span class="badge bg-secondary"><?= count($documents) ?> Items</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Document Title</th>
                        <th>Category</th>
                        <th>Uploaded By</th>
                        <th>Date Uploaded</th>
                        <th>Size</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($documents)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No documents uploaded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark"><i class="bi bi-file-earmark-text text-primary me-2"></i><?= e($doc['title']) ?></div>
                                    <small class="text-muted"><?= e($doc['original_name']) ?></small>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e($doc['category']) ?></span></td>
                                <td><small><?= e($doc['first_name'] . ' ' . $doc['last_name']) ?> (<code><?= e($doc['employee_code']) ?></code>)</small></td>
                                <td><small class="text-muted"><?= date('Y-m-d H:i', strtotime($doc['created_at'])) ?></small></td>
                                <td><small class="text-muted"><?= round($doc['file_size'] / 1024, 1) ?> KB</small></td>
                                <td class="text-end">
                                    <a href="documents.php?download=<?= $doc['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
