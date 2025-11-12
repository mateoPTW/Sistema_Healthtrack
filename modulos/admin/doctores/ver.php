<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['error'] = 'ID de doctor no válido';
    header("Location: index.php");
    exit;
}

// Obtener información del doctor
$stmt = $pdo->prepare("
    SELECT d.*, u.nombre, u.email, u.fecha_registro, 
           COUNT(c.id) as total_citas
    FROM doctores d
    JOIN usuarios u ON d.usuario_id = u.id
    LEFT JOIN citas c ON d.usuario_id = c.doctor_id
    WHERE d.id = ?
    GROUP BY d.id
");
$stmt->execute([$id]);
$doctor = $stmt->fetch();

if (!$doctor) {
    $_SESSION['error'] = 'Doctor no encontrado';
    header("Location: index.php");
    exit;
}

// Obtener citas recientes del doctor
$citas = $pdo->prepare("
    SELECT c.*, u.nombre as paciente_nombre
    FROM citas c
    JOIN pacientes p ON c.paciente_id = p.usuario_id
    JOIN usuarios u ON p.usuario_id = u.id
    WHERE c.doctor_id = ?
    ORDER BY c.fecha DESC, c.hora DESC
    LIMIT 5
");
$citas->execute([$doctor['usuario_id']]);
$citas = $citas->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Doctor | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-user-md me-2"></i> Detalles de Doctor</h2>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver
                </a>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Información Personal</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>Nombre Completo</h6>
                                <p><?= htmlspecialchars($doctor['nombre']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Email</h6>
                                <p><?= htmlspecialchars($doctor['email']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Fecha de Registro</h6>
                                <p><?= date('d/m/Y', strtotime($doctor['fecha_registro'])) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Información Profesional</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>Especialidad</h6>
                                <p><?= ucfirst($doctor['especialidad']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Número de Licencia</h6>
                                <p><?= htmlspecialchars($doctor['licencia']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Citas Atendidas</h6>
                                <p><?= $doctor['total_citas'] ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-12 mb-4">
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Últimas Citas</h5>
                            <a href="../citas/?doctor=<?= $doctor['usuario_id'] ?>" class="btn btn-sm btn-outline-danger">
                                Ver todas las citas
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($citas)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Hora</th>
                                                <th>Paciente</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($citas as $cita): ?>
                                            <tr>
                                                <td><?= date('d/m/Y', strtotime($cita['fecha'])) ?></td>
                                                <td><?= substr($cita['hora'], 0, 5) ?></td>
                                                <td><?= htmlspecialchars($cita['paciente_nombre']) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= 
                                                        $cita['estado'] == 'completada' ? 'success' : 
                                                        ($cita['estado'] == 'pendiente' ? 'warning' : 'danger')
                                                    ?>">
                                                        <?= ucfirst($cita['estado']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="../citas/ver.php?id=<?= $cita['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No hay citas registradas para este doctor.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>