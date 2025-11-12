<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-heartbeat me-2"></i> HealthTrack
        </a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <span class="nav-link">Bienvenid@, <?= htmlspecialchars($_SESSION['secretaria_nombre'] ?? 'Usuario') ?></span>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="nav-link">
                        <i class="fas fa-sign-out-alt me-1"></i> Salir
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>