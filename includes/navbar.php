<?php
$user = get_current_user_data();
$current_page = basename($_SERVER['PHP_SELF']);
$is_admin = ($user['role_name'] ?? '') === 'Administrator' || ($user['role_id'] ?? 0) == 1;
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="home.php">
      <span class="brand-icon"><i class="bi bi-shield-lock-fill"></i></span>
      <span>Employee Hub</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navContent">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link <?= $current_page === 'home.php' ? 'active font-weight-bold' : '' ?>" href="home.php">
            <i class="bi bi-house-door me-1"></i> Home
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $current_page === 'dashboard.php' ? 'active font-weight-bold' : '' ?>" href="dashboard.php">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $current_page === 'directory.php' ? 'active font-weight-bold' : '' ?>" href="directory.php">
            <i class="bi bi-people me-1"></i> Directory
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $current_page === 'documents.php' ? 'active font-weight-bold' : '' ?>" href="documents.php">
            <i class="bi bi-file-earmark-text me-1"></i> Documents
          </a>
        </li>
        <?php if ($is_admin): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-warning" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-gear-fill me-1"></i> Administration
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="admin/index.php"><i class="bi bi-sliders me-2"></i>Admin Dashboard</a></li>
            <li><a class="dropdown-item" href="admin/employees.php"><i class="bi bi-person-lines-fill me-2"></i>Manage Employees</a></li>
            <li><a class="dropdown-item" href="admin/departments.php"><i class="bi bi-diagram-3 me-2"></i>Manage Departments</a></li>
            <li><a class="dropdown-item" href="admin/documents.php"><i class="bi bi-folder2-open me-2"></i>Document Governance</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="admin/logs.php"><i class="bi bi-journal-text me-2"></i>System Audit Logs</a></li>
          </ul>
        </li>
        <?php endif; ?>
      </ul>
      <div class="d-flex align-items-center gap-3">
        <?php if ($user): ?>
          <span class="text-light small d-none d-md-inline">
            <i class="bi bi-person-circle me-1"></i>
            <strong><?= e($user['employee_code'] ?? 'User') ?></strong> (<?= e($user['first_name'] ?? '') ?>)
          </span>
          <div class="dropdown">
            <button class="btn btn-outline-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
              Account
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="profile.php?id=<?= e($user['id'] ?? 1) ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
              <li><a class="dropdown-item" href="change_password.php"><i class="bi bi-key me-2"></i>Change Password</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a href="index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-in-right me-1"></i>Sign In</a>
          <a href="register.php" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
