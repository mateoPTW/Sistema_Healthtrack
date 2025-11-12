<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: index.php");
    exit;
}

// Obtener datos del paciente
$stmt = $pdo->prepare("
    SELECT p.*, u.nombre, u.email, u.fecha_registro 
    FROM pacientes p
    JOIN usuarios u ON p.usuario_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$paciente = $stmt->fetch();

if (!$paciente) {
    $_SESSION['error'] = 'Paciente no encontrado';
    header("Location: index.php");
    exit;
}

// Obtener citas del paciente
$citas = $pdo->prepare("
    SELECT c.id, c.fecha, c.hora, c.estado, 
           d.usuario_id as doctor_id, ud.nombre as doctor_nombre
    FROM citas c
    JOIN doctores d ON c.doctor_id = d.usuario_id
    JOIN usuarios ud ON d.usuario_id = ud.id
    WHERE c.paciente_id = ?
    ORDER BY c.fecha DESC, c.hora DESC
    LIMIT 5
");
$citas->execute([$paciente['usuario_id']]);
$citas = $citas->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Paciente | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-user me-2"></i> Detalles del Paciente</h2>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver
                </a>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Información Personal</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label text-muted">Nombre Completo</label>
                                <p class="form-control-static"><?= htmlspecialchars($paciente['nombre']) ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Email</label>
                                <p class="form-control-static"><?= htmlspecialchars($paciente['email']) ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">DNI</label>
                                <p class="form-control-static"><?= htmlspecialchars($paciente['dni']) ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Teléfono</label>
                                <p class="form-control-static"><?= htmlspecialchars($paciente['telefono']) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Información Adicional</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label text-muted">Dirección</label>
                                <p class="form-control-static"><?= htmlspecialchars($paciente['direccion']) ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Fecha de Nacimiento</label>
                                <p class="form-control-static"><?= date('d/m/Y', strtotime($paciente['fecha_nacimiento'])) ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Fecha de Registro</label>
                                <p class="form-control-static"><?= date('d/m/Y H:i', strtotime($paciente['fecha_registro'])) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i> Últimas Citas</h5>
                </div>
                <div class="card-body">
                    <?php if (count($citas) > 0): ?>
                        <div class="list-group">
                            <?php foreach ($citas as $cita): ?>
                            <a href="../citas/ver.php?id=<?= $cita['id'] ?>" class="list-group-item list-group-item-action">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6><?= date('d/m/Y', strtotime($cita['fecha'])) ?></h6>
                                        <small class="text-muted"><?= substr($cita['hora'], 0, 5) ?></small>
                                    </div>
                                    <div>
                                        <span class="badge bg-<?= 
                                            $cita['estado'] == 'completada' ? 'success' : 
                                            ($cita['estado'] == 'pendiente' ? 'warning' : 'danger')
                                        ?>">
                                            <?= ucfirst($cita['estado']) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <small>Doctor: <?= htmlspecialchars($cita['doctor_nombre']) ?></small>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No hay citas registradas para este paciente.</div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-white">
                    <a href="../citas/agregar.php?paciente_id=<?= $paciente['usuario_id'] ?>" class="btn btn-sm btn-danger">
                        <i class="fas fa-plus me-1"></i> Nueva Cita
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>