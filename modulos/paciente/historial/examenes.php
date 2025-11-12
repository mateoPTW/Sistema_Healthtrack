<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionPaciente();

// Obtener todos los exámenes del paciente
$stmt = $pdo->prepare("
    SELECT 
        e.id,
        e.tipo,
        e.fecha_solicitud,
        e.fecha_resultado,
        e.resultados,
        e.archivo,
        e.estado,
        u.nombre as doctor,
        d.especialidad,
        c.fecha as fecha_consulta
    FROM examenes e
    JOIN usuarios u ON e.doctor_id = u.id
    JOIN doctores d ON u.id = d.usuario_id
    LEFT JOIN citas c ON e.cita_id = c.id
    WHERE e.paciente_id = ?
    ORDER BY e.fecha_solicitud DESC
");
$stmt->execute([$_SESSION['paciente_id']]);
$examenes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Exámenes de Laboratorio | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .examen-card {
            border-left: 4px solid #6f42c1;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        .examen-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .badge-estado {
            font-size: 0.9em;
        }
        .resultados-pre {
            white-space: pre-wrap;
            font-family: inherit;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #dee2e6;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-flask me-2"></i> Exámenes de Laboratorio</h2>
            <a href="../dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver
            </a>
        </div>

        <?php if (count($examenes) > 0): ?>
            <div class="row">
                <?php foreach ($examenes as $examen): ?>
                <div class="col-md-6">
                    <div class="card examen-card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <?= htmlspecialchars($examen['tipo']) ?>
                                <?php if ($examen['fecha_consulta']): ?>
                                    <small class="text-muted">(Consulta: <?= date('d/m/Y', strtotime($examen['fecha_consulta'])) ?>)</small>
                                <?php endif; ?>
                            </h5>
                            <span class="badge rounded-pill bg-<?= 
                                $examen['estado'] == 'completado' ? 'success' : 
                                ($examen['estado'] == 'pendiente' ? 'warning' : 'secondary') 
                            ?> badge-estado">
                                <?= ucfirst($examen['estado']) ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h6>Solicitado por:</h6>
                                    <p><?= htmlspecialchars($examen['doctor']) ?> (<?= htmlspecialchars($examen['especialidad']) ?>)</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Fecha de solicitud:</h6>
                                    <p><?= date('d/m/Y H:i', strtotime($examen['fecha_solicitud'])) ?></p>
                                </div>
                            </div>
                            
                            <?php if ($examen['fecha_resultado']): ?>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h6>Fecha de resultado:</h6>
                                    <p><?= date('d/m/Y H:i', strtotime($examen['fecha_resultado'])) ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Estado:</h6>
                                    <p class="text-<?= $examen['estado'] == 'completado' ? 'success' : 'warning' ?>">
                                        <?= ucfirst($examen['estado']) ?>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($examen['resultados']): ?>
                            <div class="mb-3">
                                <h6>Resultados:</h6>
                                <div class="resultados-pre"><?= nl2br(htmlspecialchars($examen['resultados'])) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between">
                                <?php if ($examen['archivo']): ?>
                                <a href="descargar_examen.php?id=<?= $examen['id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-download me-1"></i> Descargar Resultado
                                </a>
                                <?php else: ?>
                                <span class="text-muted">No hay archivo adjunto</span>
                                <?php endif; ?>
                                
                                <?php if ($examen['fecha_consulta']): ?>
                                <a href="../citas/historial.php?fecha=<?= $examen['fecha_consulta'] ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-calendar-alt me-1"></i> Ver Consulta
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i> No hay exámenes de laboratorio registrados.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>