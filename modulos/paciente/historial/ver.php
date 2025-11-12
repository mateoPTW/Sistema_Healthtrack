<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionPaciente();

// Obtener historial médico completo
$stmt = $pdo->prepare("
    SELECT 
        c.id,
        c.fecha,
        c.hora,
        c.motivo,
        c.diagnostico,
        c.tratamiento,
        c.receta,
        c.estado,
        u.nombre as doctor,
        d.especialidad,
        TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) as edad_paciente
    FROM citas c
    JOIN usuarios u ON c.doctor_id = u.id
    JOIN doctores d ON u.id = d.usuario_id
    JOIN pacientes p ON c.paciente_id = p.usuario_id
    WHERE c.paciente_id = ? 
    AND (c.estado = 'completada' OR c.diagnostico IS NOT NULL)
    ORDER BY c.fecha DESC, c.hora DESC
");
$stmt->execute([$_SESSION['paciente_id']]);
$historial = $stmt->fetchAll();

// Obtener alergias y condiciones crónicas
$stmt = $pdo->prepare("SELECT id, fecha, diagnostico, tratamiento 
FROM citas WHERE paciente_id = ?");
$stmt->execute([$_SESSION['paciente_id']]);
$info_medica = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial Clínico | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .historial-card {
            border-left: 4px solid #0d6efd;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        .historial-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .badge-diagnostico {
            background-color: #198754;
        }
        .info-importante {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-file-medical me-2"></i> Historial Clínico</h2>
            <a href="../dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver
            </a>
        </div>

        <!-- Información médica importante -->
        <div class="info-importante rounded mb-4">
    <h4><i class="fas fa-exclamation-circle me-2"></i>Información Médica Relevante</h4>
    <div class="row mt-3">
        <div class="col-md-6">
            <h5>Alergias</h5>
            <p>No registradas</p>
        </div>
        <div class="col-md-6">
            <h5>Condiciones Crónicas</h5>
            <p>No registradas</p>
        </div>
    </div>
</div>

        <!-- Listado de consultas -->
        <?php if (count($historial) > 0): ?>
            <div class="accordion" id="historialAccordion">
                <?php foreach ($historial as $consulta): ?>
                <div class="card historial-card mb-3">
                    <div class="card-header" id="heading<?= $consulta['id'] ?>">
                        <h3 class="mb-0">
                            <button class="btn btn-link w-100 text-start d-flex justify-content-between align-items-center" 
                                    type="button" data-bs-toggle="collapse" 
                                    data-bs-target="#collapse<?= $consulta['id'] ?>" 
                                    aria-expanded="true" 
                                    aria-controls="collapse<?= $consulta['id'] ?>">
                                <span>
                                    <strong><?= date('d/m/Y', strtotime($consulta['fecha'])) ?></strong> - 
                                    <?= htmlspecialchars($consulta['doctor']) ?> (<?= htmlspecialchars($consulta['especialidad']) ?>)
                                </span>
                                <span class="badge bg-primary">
                                    <?= substr($consulta['hora'], 0, 5) ?>
                                </span>
                            </button>
                        </h3>
                    </div>

                    <div id="collapse<?= $consulta['id'] ?>" class="collapse" 
                         aria-labelledby="heading<?= $consulta['id'] ?>" 
                         data-bs-parent="#historialAccordion">
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h5>Motivo de Consulta</h5>
                                    <p><?= htmlspecialchars($consulta['motivo']) ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h5>Diagnóstico</h5>
                                    <?php if ($consulta['diagnostico']): ?>
                                        <div class="alert alert-success">
                                            <?= nl2br(htmlspecialchars($consulta['diagnostico'])) ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted">No registrado</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h5>Tratamiento</h5>
                                    <?php if ($consulta['tratamiento']): ?>
                                        <p><?= nl2br(htmlspecialchars($consulta['tratamiento'])) ?></p>
                                    <?php else: ?>
                                        <p class="text-muted">No registrado</p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <h5>Receta Médica</h5>
                                    <?php if ($consulta['receta']): ?>
                                        <div class="alert alert-info">
                                            <?= nl2br(htmlspecialchars($consulta['receta'])) ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted">No se recetaron medicamentos</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($consulta['receta']): ?>
                            <div class="text-end">
                                <a href="generar_pdf.php?id=<?= $consulta['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-file-pdf me-1"></i> Descargar Receta
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i> No hay registros clínicos disponibles.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>