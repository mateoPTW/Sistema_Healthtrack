<?php
require_once __DIR__ . '/../auth.php';
adminVerificarSesion();

// Procesar actualización de configuración
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre_sistema = filter_input(INPUT_POST, 'nombre_sistema', FILTER_SANITIZE_STRING);
    $email_contacto = filter_input(INPUT_POST, 'email_contacto', FILTER_SANITIZE_EMAIL);
    
    // Aquí normalmente guardarías en una tabla de configuración
    // Por simplicidad, usaremos sesión en este ejemplo
    $_SESSION['config_nombre_sistema'] = $nombre_sistema;
    $_SESSION['config_email_contacto'] = $email_contacto;
    
    $_SESSION['mensaje'] = 'Configuración actualizada correctamente';
    header("Location: index.php");
    exit;
}

// Obtener valores actuales (simulado)
$nombre_sistema = $_SESSION['config_nombre_sistema'] ?? 'HealthTrack';
$email_contacto = $_SESSION['config_email_contacto'] ?? 'contacto@healthtrack.com';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-cog me-2"></i> Configuración del Sistema</h2>
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Configuración General</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="nombre_sistema" class="form-label">Nombre del Sistema</label>
                            <input type="text" class="form-control" id="nombre_sistema" name="nombre_sistema" 
                                   value="<?= htmlspecialchars($nombre_sistema) ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email_contacto" class="form-label">Email de Contacto</label>
                            <input type="email" class="form-control" id="email_contacto" name="email_contacto" 
                                   value="<?= htmlspecialchars($email_contacto) ?>" required>
                        </div>
                        
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-save me-1"></i> Guardar Cambios
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Otras Opciones</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <a href="backup.php" class="list-group-item list-group-item-action">
                            <i class="fas fa-database me-2"></i> Realizar Backup de la Base de Datos
                        </a>
                        <a href="logs.php" class="list-group-item list-group-item-action">
                            <i class="fas fa-clipboard-list me-2"></i> Ver Registros del Sistema
                        </a>
                        <a href="actualizar.php" class="list-group-item list-group-item-action">
                            <i class="fas fa-sync-alt me-2"></i> Actualizar Sistema
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>