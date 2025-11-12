<?php
require_once __DIR__ . '/auth.php';
adminIniciarSesion();
?>

<!-- CSS personalizado -->
<style>
    body {
        font-family: 'Segoe UI', sans-serif;
        background-color: #f8f9fa;
    }

    .sidebar {
        width: 250px;
        background: #343a40;
        color: #fff;
        min-height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        transition: all 0.3s;
        padding-top: 20px;
        z-index: 1000;
    }

    .sidebar-header {
        text-align: center;
        padding: 10px 20px;
        border-bottom: 1px solid #495057;
    }

    .sidebar-header h4 {
        margin: 0;
        font-size: 22px;
        color: #17a2b8;
    }

    .sidebar-header small {
        color: #adb5bd;
    }

    .sidebar-menu {
        list-style: none;
        padding: 0;
        margin-top: 20px;
    }

    .sidebar-menu li {
        padding: 10px 20px;
    }

    .sidebar-menu li a {
        color: #ced4da;
        text-decoration: none;
        display: flex;
        align-items: center;
        transition: 0.3s;
    }

    .sidebar-menu li a:hover,
    .sidebar-menu li a.active {
        background-color: #495057;
        border-radius: 4px;
        color: #fff;
    }

    .sidebar-menu li a i {
        margin-right: 10px;
        font-size: 16px;
    }

    .main-content {
        margin-left: 250px;
        padding: 20px;
        transition: all 0.3s;
    }

    .navbar-admin {
        background-color: #fff;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        padding: 10px 20px;
        border-radius: 8px;
    }

    .navbar-admin img {
        border: 2px solid #17a2b8;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .sidebar {
            left: -250px;
        }

        .sidebar.active {
            left: 0;
        }

        .main-content {
            margin-left: 0;
        }

        .main-content.active {
            margin-left: 250px;
        }
    }
</style>

<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <h4>HealthTrack</h4>
        <small>Panel Administrativo</small>
    </div>
    <ul class="sidebar-menu">
        <li><a href="../dashboard.php" <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : '' ?>>
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a></li>
        <li><a href="../secretarias/" <?= strpos($_SERVER['REQUEST_URI'], 'secretarias') !== false ? 'class="active"' : '' ?>>
            <i class="fas fa-user-shield"></i> Secretarias
        </a></li>
        <li><a href="../pacientes/" <?= strpos($_SERVER['REQUEST_URI'], 'pacientes') !== false ? 'class="active"' : '' ?>>
            <i class="fas fa-user-injured"></i> Pacientes
        </a></li>
        <li><a href="../doctores/" <?= strpos($_SERVER['REQUEST_URI'], 'doctores') !== false ? 'class="active"' : '' ?>>
            <i class="fas fa-user-md"></i> Doctores
        </a></li>
        <li><a href="../citas/" <?= strpos($_SERVER['REQUEST_URI'], 'citas') !== false ? 'class="active"' : '' ?>>
            <i class="fas fa-calendar-alt"></i> Citas
        </a></li>
        <li><a href="../examenes/" <?= strpos($_SERVER['REQUEST_URI'], 'examenes') !== false ? 'class="active"' : '' ?>>
            <i class="fas fa-flask"></i> Exámenes
        </a></li>
        <li><a href="../configuracion/" <?= strpos($_SERVER['REQUEST_URI'], 'configuracion') !== false ? 'class="active"' : '' ?>>
            <i class="fas fa-cog"></i> Configuración
        </a></li>
        <li><a href="../logout.php">
            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
        </a></li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    <nav class="navbar navbar-expand-lg navbar-admin mb-4">
        <div class="container-fluid">
            <button class="btn btn-sm d-md-none" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="ms-auto d-flex align-items-center">
                <span class="me-3 text-dark fw-bold"><?= htmlspecialchars($_SESSION['admin_nombre'] ?? 'Admin') ?></span>
                <img src="../../assets/img/admin-avatar.png" alt="Admin" class="rounded-circle" width="40" height="40">
            </div>
        </div>
    </nav>

    <script>
        // Toggle sidebar on mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
            document.querySelector('.main-content').classList.toggle('active');
        });
    </script>
