<?php
require_once __DIR__ . '/../auth.php';
adminVerificarSesion();

// Configuración de logs
$log_file = 'logs/system.log';
$logs = [];

// Leer archivo de logs si existe
if (file_exists($log_file)) {
    $file = fopen($log_file, 'r');
    if ($file) {
        while (($line = fgets($file)) !== false) {
            $logs[] = $line;
        }
        fclose($file);
        $logs = array_reverse($logs); // Mostrar los más recientes primero
    }
}

// Procesar limpieza de logs
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['limpiar_logs'])) {
    if (file_put_contents($log_file, '') !== false) {
        $_SESSION['mensaje'] = 'Logs limpiados correctamente';
        header("Location: logs.php");
        exit;
    } else {
        $_SESSION['error'] = 'Error al limpiar los logs';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registros del Sistema | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .log-entry {
            font-family: monospace;
            white-space: pre-wrap;
            margin-bottom: 5px;
            padding: 5px;
            border-radius: 3px;
        }
        .log-error { background-color: #fff0f0; color: #dc3545; }
        .log-warning { background-color: #fff8e1; color: #ffc107; }
        .log-info { background-color: #f0f8ff; color: #17a2b8; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-clipboard-list me-2"></i> Registros del Sistema</h2>
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Registros de Actividad</h5>
                    <form method="POST">
                        <button type="submit" name="limpiar_logs" class="btn btn-sm btn-outline-danger" 
                                onclick="return confirm('¿Limpiar todos los registros?')">
                            <i class="fas fa-trash me-1"></i> Limpiar Registros
                        </button>
                    </form>
                </div>
                <div class="card-body">
                    <?php if (!empty($logs)): ?>
                        <div class="logs-container" style="max-height: 500px; overflow-y: auto;">
                            <?php foreach ($logs as $log): 
                                $class = '';
                                if (strpos($log, 'ERROR') !== false) $class = 'log-error';
                                elseif (strpos($log, 'WARNING') !== false) $class = 'log-warning';
                                elseif (strpos($log, 'INFO') !== false) $class = 'log-info';
                            ?>
                                <div class="log-entry <?= $class ?>"><?= htmlspecialchars($log) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No hay registros disponibles.</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Tipos de Registros</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="d-flex align-items-center mb-2">
                                <span class="badge bg-danger me-2">&nbsp;</span>
                                <span>Errores del sistema</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center mb-2">
                                <span class="badge bg-warning me-2">&nbsp;</span>
                                <span>Advertencias</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center mb-2">
                                <span class="badge bg-info me-2">&nbsp;</span>
                                <span>Información</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>