<?php
$pageTitle = 'Manage Employees';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$db = getDBConnection();
$error = '';
$success = '';

// Handle Create New Employee Account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_employee') {
    $token = $_POST['csrf_token'] ?? '';
    $employee_code = trim($_POST['employee_code'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $department_id = (int)($_POST['department_id'] ?? 0);
    $position = trim($_POST['position'] ?? '');
    $role_id = (int)($_POST['role_id'] ?? 2);
    $password = $_POST['password'] ?? 'Password123!';

    if (!validate_csrf_token($token)) {
        $error = 'Invalid CSRF token.';
    } elseif (empty($employee_code) || empty($email) || empty($first_name) || empty($last_name) || $department_id <= 0) {
        $error = 'Please fill in all required employee fields.';
    } else {
        if ($db) {
            try {
                $db->beginTransaction();

                // Insert User Account
                $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                $uStmt = $db->prepare("
                    INSERT INTO users (employee_code, email, password_hash, role_id, is_active) 
                    VALUES (:code, :email, :pass, :role, 1)
                ");
                $uStmt->execute([
                    ':code' => $employee_code,
                    ':email' => $email,
                    ':pass' => $pass_hash,
                    ':role' => $role_id
                ]);
                $user_id = $db->lastInsertId();

                // Insert Employee Details
                $eStmt = $db->prepare("
                    INSERT INTO employees (user_id, first_name, last_name, department_id, position, hire_date) 
                    VALUES (:uid, :fname, :lname, :dept, :pos, CURDATE())
                ");
                $eStmt->execute([
                    ':uid' => $user_id,
                    ':fname' => $first_name,
                    ':lname' => $last_name,
                    ':dept' => $department_id,
                    ':pos' => $position
                ]);

                $db->commit();
                log_activity('EMPLOYEE_CREATED', 'Created employee account: ' . $employee_code);
                $success = 'Employee account created successfully!';
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Error creating employee account: ' . $e->getMessage();
            }
        }
    }
}

// Fetch Employees and Departments
$employees = [];
$departments = [];
if ($db) {
    $empStmt = $db->query("
        SELECT e.*, u.employee_code, u.email, u.is_active, r.name as role_name, d.name as department_name
        FROM employees e
        JOIN users u ON e.user_id = u.id
        JOIN roles r ON u.role_id = r.id
        JOIN departments d ON e.department_id = d.id
        ORDER BY e.id DESC
    ");
    $employees = $empStmt->fetchAll();

    $deptStmt = $db->query("SELECT * FROM departments ORDER BY name ASC");
    $departments = $deptStmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 font-weight-bold mb-1"><i class="bi bi-person-gear text-primary me-2"></i>Employee Management</h2>
        <p class="text-muted mb-0">Create new staff accounts, manage roles, and monitor user statuses.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#createEmployeeForm">
        <i class="bi bi-person-plus me-1"></i>Add New Employee
    </button>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger py-2"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success py-2"><?= e($success) ?></div>
<?php endif; ?>

<!-- Create Employee Collapse Form -->
<div class="collapse mb-4" id="createEmployeeForm">
    <div class="card hub-card border-primary">
        <div class="card-header bg-primary text-white py-3">
            <h5 class="mb-0 h6"><i class="bi bi-person-plus me-2"></i>Create New Employee Record</h5>
        </div>
        <div class="card-body">
            <form action="admin/employees.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">
                <input type="hidden" name="action" value="create_employee">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">Employee Code</label>
                        <input type="text" class="form-control" name="employee_code" placeholder="e.g. EMP007" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">Email Address</label>
                        <input type="email" class="form-control" name="email" placeholder="user@corp.local" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">Role</label>
                        <select class="form-select" name="role_id" required>
                            <option value="2">Employee</option>
                            <option value="1">Administrator</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">First Name</label>
                        <input type="text" class="form-control" name="first_name" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">Last Name</label>
                        <input type="text" class="form-control" name="last_name" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">Department</label>
                        <select class="form-select" name="department_id" required>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label font-weight-bold">Job Position</label>
                        <input type="text" class="form-control" name="position" placeholder="e.g. Security Analyst" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label font-weight-bold">Initial Password</label>
                        <input type="text" class="form-control" name="password" value="Password123!" required>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="button" class="btn btn-light me-2" data-bs-toggle="collapse" data-bs-target="#createEmployeeForm">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Create Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Employee List -->
<div class="card hub-card">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold"><i class="bi bi-people me-2"></i>Corporate Employees</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $e): ?>
                        <tr>
                            <td><code><?= e($e['employee_code']) ?></code></td>
                            <td>
                                <strong><?= e($e['first_name'] . ' ' . $e['last_name']) ?></strong>
                                <div class="small text-muted"><?= e($e['email']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= e($e['department_name']) ?></span></td>
                            <td><small><?= e($e['position']) ?></small></td>
                            <td>
                                <span class="badge <?= $e['role_name'] === 'Administrator' ? 'bg-danger' : 'bg-primary' ?>">
                                    <?= e($e['role_name']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $e['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $e['is_active'] ? 'Active' : 'Disabled' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="profile.php?id=<?= $e['id'] ?>" class="btn btn-sm btn-outline-secondary">View Profile</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
