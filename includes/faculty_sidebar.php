<ul class="nav flex-column">
    <li class="nav-item">
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
    </li>
    
    <!-- Achievements Section -->
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['pending_achievements.php', 'all_achievements.php']) ? 'active' : ''; ?>" href="#" id="achievementsDropdown" role="button" data-bs-toggle="dropdown">
            <i class="fas fa-trophy"></i> Achievements
        </a>
        <ul class="dropdown-menu">
            <li><a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'pending_achievements.php' ? 'active' : ''; ?>" href="pending_achievements.php">
                <i class="fas fa-clock"></i> Pending Approvals
            </a></li>
            <li><a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'all_achievements.php' ? 'active' : ''; ?>" href="all_achievements.php">
                <i class="fas fa-list"></i> All Achievements
            </a></li>
        </ul>
    </li>
    
    <!-- Students Section -->
    <li class="nav-item">
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'students.php' ? 'active' : ''; ?>" href="students.php">
            <i class="fas fa-user-graduate"></i> Department Students
        </a>
    </li>
    
    <!-- Reports Section -->
    <li class="nav-item">
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" href="reports.php">
            <i class="fas fa-chart-bar"></i> Reports & Analytics
        </a>
    </li>
    
    <!-- Profile Section -->
    <li class="nav-item">
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>" href="profile.php">
            <i class="fas fa-user"></i> My Profile
        </a>
    </li>
</ul>
