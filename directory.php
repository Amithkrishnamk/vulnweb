<?php
$pageTitle = 'Employee Directory';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$db = getDBConnection();

$search = trim($_GET['search'] ?? '');
$dept_filter = (int)($_GET['department_id'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 6;
$offset = ($page - 1) * $limit;

$departments = [];
$employees = [];
$total_records = 0;

if ($db) {
    // Fetch all departments for filter dropdown
    $departments = $db->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();

    // Query construction with prepared parameters
    $where_clauses = ["1=1"];
    $params = [];

    if ($search !== '') {
        $where_clauses[] = "(e.first_name LIKE :s OR e.last_name LIKE :s OR e.position LIKE :s OR u.employee_code LIKE :s)";
        $params[':s'] = "%$search%";
    }

    if ($dept_filter > 0) {
        $where_clauses[] = "e.department_id = :dept";
        $params[':dept'] = $dept_filter;
    }

    $where_sql = implode(' AND ', $where_clauses);

    // Count Total matching
    $countStmt = $db->prepare("
        SELECT COUNT(*) 
        FROM employees e 
        JOIN users u ON e.user_id = u.id
        WHERE $where_sql
    ");
    $countStmt->execute($params);
    $total_records = $countStmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);

    // Fetch Employees
    $empQuery = "
        SELECT e.*, u.employee_code, u.email, d.name as department_name, d.code as department_code
        FROM employees e
        JOIN users u ON e.user_id = u.id
        JOIN departments d ON e.department_id = d.id
        WHERE $where_sql
        ORDER BY e.first_name ASC
        LIMIT $limit OFFSET $offset
    ";
    $empStmt = $db->prepare($empQuery);
    $empStmt->execute($params);
    $employees = $empStmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 font-weight-bold mb-1"><i class="bi bi-people text-primary me-2"></i>Employee Directory</h2>
        <p class="text-muted mb-0">Browse corporate staff, contact info, and department structures.</p>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="card hub-card mb-4 p-3">
    <form action="directory.php" method="GET" class="row g-3">
        <div class="col-md-6">
            <label for="search" class="form-label small fw-bold">Search Employees</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" id="search" name="search" 
                       value="<?= e($search) ?>" placeholder="Search by name, position, or Employee ID...">
            </div>
        </div>
        <div class="col-md-4">
            <label for="department_id" class="form-label small fw-bold">Filter by Department</label>
            <select class="form-select" id="department_id" name="department_id">
                <option value="0">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $dept_filter == $d['id'] ? 'selected' : '' ?>>
                        <?= e($d['name']) ?> (<?= e($d['code']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                <i class="bi bi-funnel me-1"></i>Filter
            </button>
        </div>
    </form>
</div>

<!-- Directory Cards Grid -->
<?php if (empty($employees)): ?>
    <div class="text-center py-5 bg-white rounded border">
        <i class="bi bi-person-x display-3 text-muted"></i>
        <h4 class="mt-3 text-secondary">No Employees Found</h4>
        <p class="text-muted">Try adjusting your search query or department filter.</p>
        <a href="directory.php" class="btn btn-outline-primary btn-sm">Reset Search</a>
    </div>
<?php else: ?>
    <div class="row g-4 mb-4">
        <?php foreach ($employees as $emp): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card hub-card h-100">
                    <div class="card-body text-center p-4">
                        <div class="avatar-placeholder mb-3" style="width: 72px; height: 72px; font-size: 1.6rem;">
                            <?= strtoupper(substr($emp['first_name'], 0, 1) . substr($emp['last_name'], 0, 1)) ?>
                        </div>
                        <h5 class="card-title fw-bold mb-1"><?= e($emp['first_name'] . ' ' . $emp['last_name']) ?></h5>
                        <p class="text-primary small fw-semibold mb-2"><?= e($emp['position']) ?></p>
                        
                        <div class="mb-3">
                            <span class="badge badge-dept"><?= e($emp['department_name']) ?></span>
                            <span class="badge bg-light text-dark border ms-1"><code><?= e($emp['employee_code']) ?></code></span>
                        </div>

                        <ul class="list-unstyled small text-muted text-start mb-4 bg-light p-3 rounded">
                            <li class="mb-1"><i class="bi bi-envelope-at me-2 text-secondary"></i><?= e($emp['email']) ?></li>
                            <li class="mb-1"><i class="bi bi-telephone me-2 text-secondary"></i><?= e($emp['phone'] ?: 'N/A') ?></li>
                            <li><i class="bi bi-geo-alt me-2 text-secondary"></i><?= e($emp['office_location'] ?: 'Main Campus') ?></li>
                        </ul>

                        <a href="profile.php?id=<?= e($emp['id']) ?>" class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                            <i class="bi bi-eye me-1"></i>View Full Profile
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <nav aria-label="Directory Pagination">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?search=<?= urlencode($search) ?>&department_id=<?= $dept_filter ?>&page=<?= $page - 1 ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                        <a class="page-link" href="?search=<?= urlencode($search) ?>&department_id=<?= $dept_filter ?>&page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?search=<?= urlencode($search) ?>&department_id=<?= $dept_filter ?>&page=<?= $page + 1 ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
