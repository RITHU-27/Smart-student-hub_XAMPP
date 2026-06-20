<ul class="nav flex-column">
    <li class="nav-item">
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>" href="profile.php">
            <i class="fas fa-user"></i> My Profile
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'add_achievement.php' ? 'active' : ''; ?>" href="add_achievement.php">
            <i class="fas fa-plus-circle"></i> Add Achievement
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'my_achievements.php' ? 'active' : ''; ?>" href="my_achievements.php">
            <i class="fas fa-trophy"></i> My Achievements
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'certificates.php' ? 'active' : ''; ?>" href="certificates.php">
            <i class="fas fa-certificate"></i> Certificates
        </a>
    </li>
</ul>
