<?php
/**
 * sidebar.php - Streamlined Unified Version
 */
if (isset($conn) && !isset($count_reserved)) {
    if (file_exists('stats_queries.php')) {
        include 'stats_queries.php';
    }
}
?>

<link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
<script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>

<style>
    :root { 
        --rk-red: #ff4d4d; 
        --rk-dark: #050505; 
        --sidebar-w: 280px; 
}
    
    #sidebar {
        min-width: var(--sidebar-w);
        max-width: var(--sidebar-w);
        background: rgba(0,0,0,0.95); 
        border-right: 1px solid #331111;
        display: flex;
        flex-direction: column;
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        z-index: 1000;
        overflow-y: auto;
        font-family: var(--rk-font-head);
    }
    body { padding-left: var(--sidebar-w); }
    .main-content { padding: 24px 40px 40px !important; }
    @media (max-width: 991px) {
        .main-content { padding: 24px !important; }
    }

    @media (max-width: 991px) {
        #sidebar {
            position: static;
            width: 100%;
            max-width: 100%;
            min-width: 100%;
            height: auto;
            border-right: none;
            border-bottom: 1px solid #331111;
        }
        body { padding-left: 0; }
    }

    .sidebar-header { padding: 30px 20px; text-align: center; }
    .logo-glow { width: 65px; border: 2px solid var(--rk-red); border-radius: 12px; box-shadow: 0 0 15px var(--rk-red); }
    .nav-menu { flex-grow: 1; display: flex; flex-direction: column; padding-top: 20px; }

    .nav-item-link {
        padding: 12px 25px;
        display: flex;
        align-items: center;
        color: #888 !important;
        text-decoration: none;
        font-family: var(--rk-font-head);
        font-size: 0.75rem;
        letter-spacing: 1px;
        transition: 0.3s;
        border-left: 4px solid transparent;
    }

    .nav-item-link i { width: 25px; font-size: 1rem; }
    .nav-item-link:hover, .nav-item-link.active { 
        color: #fff !important; 
        background: rgba(255,77,77,0.1); 
        border-left: 4px solid var(--rk-red); 
    }

    .nav-item-link.active-warning { 
        color: #ffc107 !important; 
        background: rgba(255, 193, 7, 0.05); 
        border-left-color: #ffc107; 
    }

    .logout-section { padding: 20px 25px; margin-top: auto; }
    .btn-logout {
        color: var(--rk-red) !important;
        font-family: var(--rk-font-head);
        font-size: 0.75rem;
        text-decoration: none;
        display: flex;
        align-items: center;
        transition: 0.3s;
        cursor: pointer;
        border: none;
        background: none;
        width: 100%;
        padding: 0;
    }
    .btn-logout:hover { opacity: 0.7; }
    .badge-arrival { font-size: 0.65rem; padding: 2px 8px; border-radius: 4px; background: var(--rk-red); color: white; }
        @font-face {
            font-family: "Orbitron";
            src: url("assets/fonts/Orbitron-Regular.woff2") format("woff2"),
                 url("assets/fonts/Orbitron-Regular.ttf") format("truetype");
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "Orbitron";
            src: url("assets/fonts/Orbitron-Bold.woff2") format("woff2"),
                 url("assets/fonts/Orbitron-Bold.ttf") format("truetype");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        body, button, input, select, textarea, table, th, td, .btn, .form-control, .form-select, .nav-item-link {
            font-family: "Orbitron", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
        }</style>

<nav id="sidebar">
    <div class="sidebar-header">
        <img src="rk rental logo.jpg" class="logo-glow mb-2">
        <h6 class="fw-bold text-white mb-0" style="font-family: 'Orbitron';">RK <span class="text-danger">SYSTEM</span></h6>
    </div>

    <div class="nav-menu">
        <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
        
        <?php if($_SESSION['role'] === 'admin'): ?>
            <a href="admin_dashboard.php" class="nav-item-link <?php echo ($current_page == 'admin_dashboard.php') ? 'active' : ''; ?>">
                <i class="fa fa-th-large me-2"></i> DASHBOARD
            </a>
            <a href="manage_bikes.php" class="nav-item-link <?php echo ($current_page == 'manage_bikes.php') ? 'active' : ''; ?>">
                <i class="fa fa-motorcycle me-2"></i> FLEET
            </a>
            <a href="rental_history.php" class="nav-item-link <?php echo ($current_page == 'rental_history.php') ? 'active' : ''; ?>">
                <i class="fa fa-history me-2"></i> RECORDS
            </a>
            <a href="bike_performance.php" class="nav-item-link <?php echo ($current_page == 'bike_performance.php') ? 'active' : ''; ?>">
                <i class="fa fa-chart-line me-2"></i> PERFORMANCE
            </a>
            <a href="return_bigbike.php" class="nav-item-link <?php echo ($current_page == 'return_bigbike.php') ? 'active' : ''; ?>">
                <i class="fa fa-undo-alt me-2"></i> RETURNS
            </a>
            <a href="staff_logs.php" class="nav-item-link <?php echo ($current_page == 'staff_logs.php') ? 'active' : ''; ?>">
                <i class="fa fa-user-clock me-2"></i> STAFF LOGS
            </a>
            <a href="register_staff.php" class="nav-item-link <?php echo ($current_page == 'register_staff.php') ? 'active' : ''; ?>">
                <i class="fa fa-user-plus me-2"></i> STAFF
            </a>
            <a href="profile_settings.php" class="nav-item-link <?php echo ($current_page == 'profile_settings.php') ? 'active' : ''; ?>">
                <i class="fa fa-cog me-2"></i> PROFILE
            </a>
        <?php else: ?>
            <a href="staff_dashboard.php" class="nav-item-link <?php echo ($current_page == 'staff_dashboard.php') ? 'active' : ''; ?>">
                <i class="fa fa-th-large me-2"></i> DASHBOARD
            </a>
            <a href="available_units.php" class="nav-item-link <?php echo ($current_page == 'available_units.php') ? 'active' : ''; ?>">
                <i class="fa fa-motorcycle me-2"></i> FLEET
            </a>
            <a href="calendar_view.php" class="nav-item-link <?php echo ($current_page == 'calendar_view.php') ? 'active' : ''; ?>">
                <i class="fa fa-calendar-alt me-2"></i> SCHEDULE
            </a>
            <a href="today_arrivals.php" class="nav-item-link <?php echo ($current_page == 'today_arrivals.php') ? 'active-warning' : ''; ?>">
                <i class="fa fa-clock me-2"></i> ARRIVALS 
                <?php if(isset($count_reserved) && $count_reserved > 0): ?>
                    <span class="badge-arrival ms-auto"><?php echo $count_reserved; ?></span>
                <?php endif; ?>
            </a>
            <a href="return_bigbike.php" class="nav-item-link <?php echo ($current_page == 'return_bigbike.php') ? 'active' : ''; ?>">
                <i class="fa fa-undo-alt me-2"></i> RETURNS
            </a>
        <?php endif; ?>
        
    </div>

    <div class="logout-section mb-3">
        <button type="button" onclick="handleLogout(event)" class="btn-logout">
            <i class="fa fa-power-off me-2"></i> LOGOUT
        </button>
    </div>
</nav>

<script>
function handleLogout(e) {
    if (e) e.preventDefault();
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'ARE YOU SURE?',
            text: "You will be returned to the login screen.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ff4d4d',
            cancelButtonColor: '#1a1a1a',
            confirmButtonText: 'YES, LOGOUT',
            cancelButtonText: 'CANCEL',
            background: '#0f0f0f',
            color: '#fff'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'logout.php';
            }
        });
    } else {
        if (confirm("Are you sure you want to logout?")) {
            window.location.href = 'logout.php';
        }
    }
}
</script>









