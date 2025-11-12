<?php
require_once __DIR__ . '/auth.php';
verificarSesionPaciente();
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container-fluid">
        <!-- Brand/logo -->
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-heartbeat me-2"></i>
            <span class="d-none d-sm-inline">HealthTrack</span>
        </a>
        
        <!-- Botón para móviles -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPaciente">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <!-- Contenido del navbar -->
        <div class="collapse navbar-collapse" id="navbarPaciente">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="../dashboard.php">
                        <i class="fas fa-home me-1"></i> Inicio
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="citasDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-calendar-alt me-1"></i> Citas
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="citas/solicitar.php"><i class="fas fa-plus-circle me-1"></i> Nueva cita</a></li>
                        <li><a class="dropdown-item" href="citas/historial.php"><i class="fas fa-history me-1"></i> Historial</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="citas/proximas.php"><i class="fas fa-clock me-1"></i> Próximas citas</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="historialDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-file-medical me-1"></i> Historial
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="historial/clinico.php"><i class="fas fa-notes-medical me-1"></i> Clínico</a></li>
                        <li><a class="dropdown-item" href="historial/examenes.php"><i class="fas fa-flask me-1"></i> Exámenes</a></li>
                    </ul>
                </li>
            </ul>
            
            <!-- Menú usuario -->
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i>
                        <?= htmlspecialchars($_SESSION['paciente_nombre']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="perfil/ver.php"><i class="fas fa-user me-1"></i> Mi perfil</a></li>
                        <li><a class="dropdown-item" href="perfil/editar.php"><i class="fas fa-cog me-1"></i> Configuración</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> Cerrar sesión</a></li>
                    </ul>
                </li>
                <li class="nav-item d-lg-none">
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt me-1"></i> Salir
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Notificación Toast -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
    <div id="liveToast" class="toast hide" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header bg-primary text-white">
            <strong class="me-auto">Notificación</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="toastMessage"></div>
    </div>
</div>