<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['error'] = 'ID de examen no válido';
    header("Location: index.php");
    exit;
}

// Obtener información del examen
$stmt = $pdo->prepare("
    SELECT e.*, 
           up.nombre as paciente_nombre, up.email as paciente_email,
           ud.nombre as doctor_nombre, d.especialidad,
           p.dni, p.telefono,
           c.fecha as cita_fecha, c.hora as cita_hora
    FROM examenes e
    LEFT JOIN pacientes p ON e.paciente_id = p.usuario_id
    LEFT JOIN usuarios up ON p.usuario_id = up.id
    LEFT JOIN doctores d ON e.doctor_id = d.usuario_id
    LEFT JOIN usuarios ud ON d.usuario_id = ud.id
    LEFT JOIN citas c ON e.cita_id = c.id
    WHERE e.id = ?
");
$stmt->execute([$id]);
$examen = $stmt->fetch();

if (!$examen) {
    $_SESSION['error'] = 'Examen no encontrado';
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Examen | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-flask me-2"></i> Detalles de Examen</h2>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver
                </a>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Información del Examen</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>Tipo de Examen</h6>
                                <p><?= htmlspecialchars($examen['tipo']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Estado</h6>
                                <span class="badge bg-<?= 
                                    $examen['estado'] == 'completado' ? 'success' : 
                                    ($examen['estado'] == 'pendiente' ? 'warning' : 'danger')
                                ?>">
                                    <?= ucfirst($examen['estado']) ?>
                                </span>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Solicitado</h6>
                                <p><?= date('d/m/Y H:i', strtotime($examen['fecha_solicitud'])) ?></p>
                            </div>
                            
                            <?php if ($examen['fecha_resultado']): ?>
                            <div class="mb-3">
                                <h6>Resultado Registrado</h6>
                                <p><?= date('d/m/Y H:i', strtotime($examen['fecha_resultado'])) ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($examen['cita_fecha']): ?>
                            <div class="mb-3">
                                <h6>Cita Asociada</h6>
                                <p>
                                    <?= date('d/m/Y', strtotime($examen['cita_fecha'])) ?> 
                                    a las <?= substr($examen['cita_hora'], 0, 5) ?>
                                </p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Información del Paciente</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>Nombre</h6>
                                <p><?= htmlspecialchars($examen['paciente_nombre']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Email</h6>
                                <p><?= htmlspecialchars($examen['paciente_email']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>DNI</h6>
                                <p><?= htmlspecialchars($examen['dni']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Teléfono</h6>
                                <p><?= htmlspecialchars($examen['telefono']) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Información del Doctor</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>Nombre</h6>
                                <p><?= htmlspecialchars($examen['doctor_nombre']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Especialidad</h6>
                                <p><?= ucfirst($examen['especialidad']) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Resultados y Archivos</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($examen['resultados']): ?>
                            <div class="mb-3">
                                <h6>Resultados</h6>
                                <p><?= nl2br(htmlspecialchars($examen['resultados'])) ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($examen['archivo']): ?>
                            <div class="mb-3">
                                <h6>Archivo Adjunto</h6>
                                <a href="<?= htmlspecialchars($examen['archivo']) ?>" class="btn btn-primary" target="_blank">
                                    <i class="fas fa-download me-1"></i> Descargar Archivo
                                </a>
                            </div>
                            <?php else: ?>
                            <p class="text-muted">No hay archivos adjuntos</p>
                            <?php endif; ?>
                            
                            <a href="editar.php?id=<?= $examen['id'] ?>" class="btn btn-danger mt-3">
                                <i class="fas fa-edit me-1"></i> Editar Examen
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>