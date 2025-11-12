<?php
require_once __DIR__ . '/../auth.php';
adminVerificarSesion();

// Simulación de versión actual y última versión disponible
$version_actual = '1.2.3';
$ultima_version = '1.3.0';

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar'])) {
    try {
        // Simular proceso de actualización
        sleep(2); // Simular tiempo de espera
        
        // En un caso real, aquí se ejecutarían los scripts de actualización
        // y se verificaría que todo salió bien
        
        $_SESSION['mensaje'] = 'Sistema actualizado correctamente a la versión ' . $ultima_version;
        $version_actual = $ultima_version;
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error durante la actualización: ' . $e->getMessage();
    }
    
    header("Location: actualizar.php");
    exit;
}

// Obtener changelog (simulado)
$changelog = [
    '1.3.0' => [
        'Nueva función: Exportación de reportes en PDF',
        'Mejora: Rendimiento en listados grandes',
        'Corrección: Error al editar pacientes con DNI especial'
    ],
    '1.2.3' => [
        'Corrección: Problema de seguridad en formularios',
        'Mejora: Compatibilidad con PHP 8.2'
    ]
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualizar Sistema | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-sync-alt me-2"></i> Actualizar Sistema</h2>
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Estado del Sistema</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="alert alert-<?= ($version_actual == $ultima_version) ? 'success' : 'warning' ?>">
                                <h5><i class="fas fa-info-circle me-2"></i> Versión Actual</h5>
                                <p class="mb-0"><?= $version_actual ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <h5><i class="fas fa-cloud-download-alt me-2"></i> Última Versión Disponible</h5>
                                <p class="mb-0"><?= $ultima_version ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($version_actual != $ultima_version): ?>
                        <div class="alert alert-warning">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i> Actualización Disponible</h5>
                            <p>Hay una nueva versión del sistema disponible. Se recomienda realizar una copia de seguridad antes de actualizar.</p>
                            
                            <form method="POST" class="mt-3">
                                <button type="submit" name="actualizar" class="btn btn-danger" 
                                        onclick="return confirm('¿Está seguro de actualizar el sistema?')">
                                    <i class="fas fa-sync-alt me-1"></i> Actualizar Ahora
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <h5><i class="fas fa-check-circle me-2"></i> Sistema Actualizado</h5>
                            <p class="mb-0">Su sistema está ejecutando la última versión disponible.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Historial de Cambios</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($changelog as $version => $cambios): ?>
                        <div class="mb-4">
                            <h5 class="<?= ($version == $ultima_version) ? 'text-danger' : '' ?>">
                                Versión <?= $version ?>
                                <?php if ($version == $version_actual): ?>
                                    <span class="badge bg-secondary">Actual</span>
                                <?php endif; ?>
                            </h5>
                            <ul>
                                <?php foreach ($cambios as $cambio): ?>
                                    <li><?= $cambio ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>