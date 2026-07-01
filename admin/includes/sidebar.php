<?php
/**
 * CPSTL Certificate Verification System
 * Admin Sidebar Navigation
 */
?>
<!-- Sidebar -->
<div id="sidebar-wrapper">
    <div class="sidebar-brand">
        <i class="bi bi-shield-fill-check"></i>CPSTL<span> Certs</span>
    </div>
    
    <ul class="sidebar-menu">
        <?php if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] !== 'User'): ?>
            <li class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                <a href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            </li>
        <?php endif; ?>
        
        <li class="<?php echo ($current_page == 'trainees.php') ? 'active' : ''; ?>">
            <a href="trainees.php"><i class="bi bi-people-fill"></i> Trainees</a>
        </li>
        <li class="<?php echo ($current_page == 'certificates.php') ? 'active' : ''; ?>">
            <a href="certificates.php"><i class="bi bi-patch-check-fill"></i> Certificates</a>
        </li>
        
        <?php if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] !== 'User'): ?>
            <li class="<?php echo ($current_page == 'verifications.php') ? 'active' : ''; ?>">
                <a href="verifications.php"><i class="bi bi-journal-text"></i> Verification Logs</a>
            </li>
            <li class="<?php echo ($current_page == 'audit_logs.php') ? 'active' : ''; ?>">
                <a href="audit_logs.php"><i class="bi bi-shield-lock-fill"></i> Audit Logs</a>
            </li>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'Super Admin'): ?>
            <li class="<?php echo ($current_page == 'admins.php') ? 'active' : ''; ?>">
                <a href="admins.php"><i class="bi bi-person-gear"></i> Manage Admins</a>
            </li>
        <?php endif; ?>
        
        <li class="mt-4">
            <a href="logout.php" class="text-danger-emphasis"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <div class="text-muted small">Logged in as:</div>
        <strong class="text-dark d-block text-truncate mt-0.5"><?php echo escape($_SESSION['admin_name']); ?></strong>
        <?php
        $badge_class = 'bg-secondary-subtle text-secondary border-secondary-subtle';
        if ($_SESSION['admin_role'] === 'Super Admin') {
            $badge_class = 'bg-danger-subtle text-danger border-danger-subtle';
        } elseif ($_SESSION['admin_role'] === 'Admin') {
            $badge_class = 'bg-primary-subtle text-primary border-primary-subtle';
        }
        ?>
        <span class="badge <?php echo $badge_class; ?> border mt-1.5 px-2.5 py-1 font-bold rounded-pill"><?php echo escape($_SESSION['admin_role']); ?></span>
    </div>
</div>
<!-- /#sidebar-wrapper -->
