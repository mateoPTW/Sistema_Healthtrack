<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

// Obtener lista de doctores con información de usuario
$doctores = $pdo->query("
    SELECT d.*, u.nombre, u.email, u.fecha_registro 
    FROM doctores d
    JOIN usuarios u ON d.usuario_id = u.id
    ORDER BY u.nombre
")->fetchAll();

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    $id = filter_input(INPUT_GET, 'eliminar', FILTER_VALIDATE_INT);
    if ($id) {
        try {
            $pdo->beginTransaction();
            
            // Obtener usuario_id del doctor
            $stmt = $pdo->prepare("SELECT usuario_id FROM doctores WHERE id = ?");
            $stmt->execute([$id]);
            $doctor = $stmt->fetch();
            
            if ($doctor) {
                // Eliminar doctor
                $pdo->exec("DELETE FROM doctores WHERE id = $id");
                
                // Eliminar usuario
                $pdo->exec("DELETE FROM usuarios WHERE id = {$doctor['usuario_id']}");
                
                $pdo->commit();
                $_SESSION['mensaje'] = 'Doctor eliminado correctamente';
                header("Location: index.php");
                exit;
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error'] = 'Error al eliminar el doctor';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Doctores | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-user-md me-2"></i> Gestionar Doctores</h2>
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Lista de Doctores</h5>
                    <a href="agregar.php" class="btn btn-danger btn-sm">
                        <i class="fas fa-plus me-1"></i> Nuevo Doctor
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Especialidad</th>
                                    <th>Licencia</th>
                                    <th>Registro</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($doctores as $doctor): ?>
                                <tr>
                                    <td><?= $doctor['id'] ?></td>
                                    <td><?= htmlspecialchars($doctor['nombre']) ?></td>
                                    <td><?= htmlspecialchars($doctor['email']) ?></td>
                                    <td><?= ucfirst($doctor['especialidad']) ?></td>
                                    <td><?= htmlspecialchars($doctor['licencia']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($doctor['fecha_registro'])) ?></td>
                                    <td>
                                        <a href="editar.php?id=<?= $doctor['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="ver.php?id=<?= $doctor['id'] ?>" class="btn btn-sm btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="index.php?eliminar=<?= $doctor['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar este doctor?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>