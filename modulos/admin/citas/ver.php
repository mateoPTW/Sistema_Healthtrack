<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['error'] = 'ID de cita no válido';
    header("Location: index.php");
    exit;
}

// Obtener información de la cita
$stmt = $pdo->prepare("
    SELECT c.*, 
           up.nombre as paciente_nombre, up.email as paciente_email,
           ud.nombre as doctor_nombre, d.especialidad, d.licencia,
           p.dni, p.telefono, p.direccion, p.fecha_nacimiento
    FROM citas c
    JOIN pacientes p ON c.paciente_id = p.usuario_id
    JOIN usuarios up ON p.usuario_id = up.id
    JOIN doctores d ON c.doctor_id = d.usuario_id
    JOIN usuarios ud ON d.usuario_id = ud.id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$cita = $stmt->fetch();

if (!$cita) {
    $_SESSION['error'] = 'Cita no encontrada';
    header("Location: index.php");
    exit;
}

// Obtener recetas asociadas si existen
$recetas = $pdo->prepare("SELECT * FROM recetas WHERE cita_id = ?");
$recetas->execute([$id]);
$recetas = $recetas->fetchAll();

// Obtener exámenes asociados si existen
$examenes = $pdo->prepare("SELECT * FROM examenes WHERE cita_id = ?");
$examenes->execute([$id]);
$examenes = $examenes->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Cita | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-alt me-2"></i> Detalles de Cita</h2>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver
                </a>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Información de la Cita</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>Fecha y Hora</h6>
                                <p><?= date('d/m/Y', strtotime($cita['fecha'])) ?> a las <?= substr($cita['hora'], 0, 5) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Estado</h6>
                                <span class="badge bg-<?= 
                                    $cita['estado'] == 'completada' ? 'success' : 
                                    ($cita['estado'] == 'pendiente' ? 'warning' : 'danger')
                                ?>">
                                    <?= ucfirst($cita['estado']) ?>
                                </span>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Motivo</h6>
                                <p><?= $cita['motivo'] ? htmlspecialchars($cita['motivo']) : 'No especificado' ?></p>
                            </div>
                            
                            <?php if ($cita['diagnostico']): ?>
                            <div class="mb-3">
                                <h6>Diagnóstico</h6>
                                <p><?= htmlspecialchars($cita['diagnostico']) ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($cita['tratamiento']): ?>
                            <div class="mb-3">
                                <h6>Tratamiento</h6>
                                <p><?= htmlspecialchars($cita['tratamiento']) ?></p>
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
                                <p><?= htmlspecialchars($cita['paciente_nombre']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Email</h6>
                                <p><?= htmlspecialchars($cita['paciente_email']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>DNI</h6>
                                <p><?= htmlspecialchars($cita['dni']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Teléfono</h6>
                                <p><?= htmlspecialchars($cita['telefono']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Dirección</h6>
                                <p><?= htmlspecialchars($cita['direccion']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Fecha de Nacimiento</h6>
                                <p><?= date('d/m/Y', strtotime($cita['fecha_nacimiento'])) ?></p>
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
                                <p><?= htmlspecialchars($cita['doctor_nombre']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Especialidad</h6>
                                <p><?= ucfirst($cita['especialidad']) ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Licencia</h6>
                                <p><?= htmlspecialchars($cita['licencia']) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($recetas)): ?>
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Recetas Médicas</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($recetas as $receta): ?>
                            <div class="mb-3">
                                <h6>Medicamentos</h6>
                                <p><?= nl2br(htmlspecialchars($receta['medicamentos'])) ?></p>
                                
                                <?php if ($receta['instrucciones']): ?>
                                <h6>Instrucciones</h6>
                                <p><?= nl2br(htmlspecialchars($receta['instrucciones'])) ?></p>
                                <?php endif; ?>
                                
                                <small class="text-muted">Fecha: <?= date('d/m/Y H:i', strtotime($receta['fecha'])) ?></small>
                            </div>
                            <hr>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($examenes)): ?>
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Exámenes Solicitados</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($examenes as $examen): ?>
                            <div class="mb-3">
                                <h6><?= htmlspecialchars($examen['tipo']) ?></h6>
                                <p>Estado: <?= ucfirst($examen['estado']) ?></p>
                                
                                <?php if ($examen['resultados']): ?>
                                <h6>Resultados</h6>
                                <p><?= nl2br(htmlspecialchars($examen['resultados'])) ?></p>
                                <?php endif; ?>
                                
                                <?php if ($examen['archivo']): ?>
                                <a href="<?= htmlspecialchars($examen['archivo']) ?>" class="btn btn-sm btn-primary" target="_blank">
                                    <i class="fas fa-download me-1"></i> Descargar Archivo
                                </a>
                                <?php endif; ?>
                                
                                <small class="text-muted d-block mt-2">
                                    Solicitado: <?= date('d/m/Y H:i', strtotime($examen['fecha_solicitud'])) ?>
                                </small>
                            </div>
                            <hr>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>