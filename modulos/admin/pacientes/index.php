<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

// Obtener lista de pacientes con información de usuario
$pacientes = $pdo->query("
    SELECT p.*, u.nombre, u.email, u.fecha_registro 
    FROM pacientes p
    JOIN usuarios u ON p.usuario_id = u.id
    ORDER BY u.nombre
")->fetchAll();

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    $id = filter_input(INPUT_GET, 'eliminar', FILTER_VALIDATE_INT);
    if ($id) {
        try {
            $pdo->beginTransaction();
            
            // Obtener usuario_id del paciente
            $stmt = $pdo->prepare("SELECT usuario_id FROM pacientes WHERE id = ?");
            $stmt->execute([$id]);
            $paciente = $stmt->fetch();
            
            if ($paciente) {
                // Eliminar paciente
                $pdo->exec("DELETE FROM pacientes WHERE id = $id");
                
                // Eliminar usuario
                $pdo->exec("DELETE FROM usuarios WHERE id = {$paciente['usuario_id']}");
                
                $pdo->commit();
                $_SESSION['mensaje'] = 'Paciente eliminado correctamente';
                header("Location: index.php");
                exit;
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error'] = 'Error al eliminar el paciente';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Pacientes | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
   <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-user-injured me-2"></i> Gestionar Pacientes</h2>
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Lista de Pacientes</h5>
                    <a href="agregar.php" class="btn btn-danger btn-sm">
                        <i class="fas fa-plus me-1"></i> Nuevo Paciente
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
                                    <th>DNI</th>
                                    <th>Teléfono</th>
                                    <th>Registro</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pacientes as $paciente): ?>
                                <tr>
                                    <td><?= $paciente['id'] ?></td>
                                    <td><?= htmlspecialchars($paciente['nombre']) ?></td>
                                    <td><?= htmlspecialchars($paciente['email']) ?></td>
                                    <td><?= htmlspecialchars($paciente['dni']) ?></td>
                                    <td><?= htmlspecialchars($paciente['telefono']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($paciente['fecha_registro'])) ?></td>
                                    <td>
                                        <a href="editar.php?id=<?= $paciente['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="ver.php?id=<?= $paciente['id'] ?>" class="btn btn-sm btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="index.php?eliminar=<?= $paciente['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar este paciente?')">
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