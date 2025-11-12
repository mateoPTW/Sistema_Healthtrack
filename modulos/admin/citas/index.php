<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

// Obtener lista de citas con información de paciente y doctor
$citas = $pdo->query("
    SELECT c.*, 
           up.nombre as paciente_nombre, 
           ud.nombre as doctor_nombre,
           d.especialidad
    FROM citas c
    JOIN pacientes p ON c.paciente_id = p.usuario_id
    JOIN usuarios up ON p.usuario_id = up.id
    JOIN doctores d ON c.doctor_id = d.usuario_id
    JOIN usuarios ud ON d.usuario_id = ud.id
    ORDER BY c.fecha DESC, c.hora DESC
")->fetchAll();

// Procesar cancelación
if (isset($_GET['cancelar'])) {
    $id = filter_input(INPUT_GET, 'cancelar', FILTER_VALIDATE_INT);
    if ($id) {
        try {
            $stmt = $pdo->prepare("UPDATE citas SET estado = 'cancelada' WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['mensaje'] = 'Cita cancelada correctamente';
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Error al cancelar la cita';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Citas | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-calendar-alt me-2"></i> Gestionar Citas</h2>
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Lista de Citas</h5>
                    <a href="agendar.php" class="btn btn-danger btn-sm">
                        <i class="fas fa-plus me-1"></i> Agendar Cita
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Paciente</th>
                                    <th>Doctor</th>
                                    <th>Especialidad</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citas as $cita): ?>
                                <tr>
                                    <td><?= $cita['id'] ?></td>
                                    <td><?= date('d/m/Y', strtotime($cita['fecha'])) ?></td>
                                    <td><?= substr($cita['hora'], 0, 5) ?></td>
                                    <td><?= htmlspecialchars($cita['paciente_nombre']) ?></td>
                                    <td><?= htmlspecialchars($cita['doctor_nombre']) ?></td>
                                    <td><?= ucfirst($cita['especialidad']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $cita['estado'] == 'completada' ? 'success' : 
                                            ($cita['estado'] == 'pendiente' ? 'warning' : 'danger')
                                        ?>">
                                            <?= ucfirst($cita['estado']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="ver.php?id=<?= $cita['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($cita['estado'] == 'pendiente'): ?>
                                        <a href="editar.php?id=<?= $cita['id'] ?>" class="btn btn-sm btn-outline-info">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="index.php?cancelar=<?= $cita['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Cancelar esta cita?')">
                                            <i class="fas fa-times"></i>
                                        </a>
                                        <?php endif; ?>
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