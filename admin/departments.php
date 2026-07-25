<?php
$pageTitle = 'Manage Departments';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$db = getDBConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_department') {
    $token = $_POST['csrf_token'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $location = trim($_POST['location'] ?? '');
    $budget = (float)($_POST['budget'] ?? 0);

    if (!validate_csrf_token($token)) {
        $error = 'Invalid CSRF token.';
    } elseif (empty($name) || empty($code) || empty($location)) {
        $error = 'Please fill in all required department details.';
    } else {
        if ($db) {
            try {
                $stmt = $db->prepare("
                    INSERT INTO departments (name, code, location, budget) 
                    VALUES (:name, :code, :location, :budget)
                ");
                $stmt->execute([
                    ':name' => $name,
                    ':code' => $code,
                    ':location' => $location,
                    ':budget' => $budget
                ]);
                log_activity('DEPARTMENT_CREATED', 'Added department: ' . $name);
                $success = 'Department added successfully!';
            } catch (Exception $e) {
                $error = 'Error adding department: ' . $e->getMessage();
            }
        }
    }
}

$departments = [];
if ($db) {
    $stmt = $db->query("
        SELECT d.*, COUNT(e.id) as employee_count 
        FROM departments d 
        LEFT JOIN employees e ON e.department_id = d.id 
        GROUP BY d.id 
        ORDER BY d.name ASC
    ");
    $departments = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 font-weight-bold mb-1"><i class="bi bi-diagram-3 text-success me-2"></i>Department Management</h2>
        <p class="text-muted mb-0">Manage corporate units, office locations, and department staffing.</p>
    </div>
    <button class="btn btn-success" data-bs-toggle="collapse" data-bs-target="#addDeptForm">
        <i class="bi bi-plus-circle me-1"></i>Add Department
    </button>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger py-2"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success py-2"><?= e($success) ?></div>
<?php endif; ?>

<!-- Add Department Form Collapse -->
<div class="collapse mb-4" id="addDeptForm">
    <div class="card hub-card border-success">
        <div class="card-header bg-success text-white py-3">
            <h5 class="mb-0 h6"><i class="bi bi-plus-lg me-2"></i>Create New Department</h5>
        </div>
        <div class="card-body">
            <form action="admin/departments.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">
                <input type="hidden" name="action" value="add_department">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">Department Name</label>
                        <input type="text" class="form-control" name="name" placeholder="e.g. Quality Assurance" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label font-weight-bold">Code</label>
                        <input type="text" class="form-control" name="code" placeholder="e.g. QA" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-weight-bold">Office Location</label>
                        <input type="text" class="form-control" name="location" placeholder="e.g. Building B, Floor 1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-weight-bold">Annual Budget ($)</label>
                        <input type="number" step="0.01" class="form-control" name="budget" placeholder="e.g. 150000">
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="button" class="btn btn-light me-2" data-bs-toggle="collapse" data-bs-target="#addDeptForm">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i>Save Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Department Cards -->
<div class="row g-4">
    <?php foreach ($departments as $d): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card hub-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-success font-weight-bold"><?= e($d['code']) ?></span>
                    <span class="badge bg-light text-dark border"><?= $d['employee_count'] ?> Staff</span>
                </div>
                <h5 class="fw-bold mb-1"><?= e($d['name']) ?></h5>
                <p class="text-muted small mb-3"><i class="bi bi-geo-alt me-1"></i><?= e($d['location']) ?></p>
                <div class="mt-auto pt-3 border-top d-flex justify-content-between text-muted small">
                    <span>Annual Budget:</span>
                    <strong class="text-dark">$<?= number_format($d['budget'], 2) ?></strong>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
