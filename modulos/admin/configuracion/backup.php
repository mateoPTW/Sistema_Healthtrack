<?php
require_once __DIR__ . '/../auth.php';
adminVerificarSesion();

// Procesar solicitud de backup
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_backup'])) {
    try {
        // Configuración de la base de datos
        $db_host = 'localhost';
        $db_name = 'healthtrack';
        $db_user = 'root'; // Cambiar por tus credenciales
        $db_pass = '';     // Cambiar por tus credenciales
        
        // Nombre del archivo de backup
        $backup_file = 'backups/healthtrack_backup_' . date('Y-m-d_H-i-s') . '.sql';
        
        // Comando para crear el backup
        $command = "mysqldump --host=$db_host --user=$db_user --password=$db_pass $db_name > $backup_file";
        system($command, $output);
        
        if ($output === 0) {
            $_SESSION['mensaje'] = 'Backup creado correctamente: ' . basename($backup_file);
        } else {
            throw new Exception('Error al ejecutar mysqldump');
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error al crear el backup: ' . $e->getMessage();
    }
    
    header("Location: backup.php");
    exit;
}

// Obtener lista de backups existentes
$backups = [];
if (is_dir('backups')) {
    $files = scandir('backups', SCANDIR_SORT_DESCENDING);
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $backups[] = [
                'nombre' => $file,
                'ruta' => 'backups/' . $file,
                'tamano' => filesize('backups/' . $file),
                'fecha' => date('d/m/Y H:i', filemtime('backups/' . $file))
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-database me-2"></i> Backup del Sistema</h2>
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Crear Nuevo Backup</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <p class="text-muted">Creará un respaldo completo de la base de datos en formato SQL.</p>
                        <button type="submit" name="crear_backup" class="btn btn-danger">
                            <i class="fas fa-database me-1"></i> Crear Backup Ahora
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Backups Existentes</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($backups)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nombre</th>
                                        <th>Tamaño</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($backups as $backup): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($backup['nombre']) ?></td>
                                        <td><?= round($backup['tamano'] / 1024, 2) ?> KB</td>
                                        <td><?= $backup['fecha'] ?></td>
                                        <td>
                                            <a href="<?= $backup['ruta'] ?>" download class="btn btn-sm btn-outline-primary me-1">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <a href="eliminar_backup.php?file=<?= urlencode($backup['nombre']) ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('¿Eliminar este backup?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No hay backups disponibles.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>