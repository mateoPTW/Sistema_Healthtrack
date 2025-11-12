<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionPaciente();

$paciente_id = $_SESSION['paciente_id'];

// Obtener todas las citas del paciente
$stmt = $pdo->prepare("SELECT c.id, c.fecha, c.hora, u.nombre as doctor, 
                      c.motivo, c.diagnostico, c.estado
                      FROM citas c
                      JOIN usuarios u ON c.doctor_id = u.id
                      WHERE c.paciente_id = ?
                      ORDER BY c.fecha DESC, c.hora DESC");
$stmt->execute([$paciente_id]);
$citas = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de Citas | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-cita {
            border-left: 4px solid #FFC107;
            margin-bottom: 15px;
        }
        .badge-estado {
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-calendar-alt me-2"></i> Historial de Citas</h2>
            <a href="../dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver
            </a>
        </div>

        <?php if (count($citas) > 0): ?>
            <div class="row">
                <?php foreach ($citas as $cita): ?>
                <div class="col-md-6">
                    <div class="card card-cita">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <?= date('d/m/Y', strtotime($cita['fecha'])) ?>
                                <small class="text-muted"><?= substr($cita['hora'], 0, 5) ?></small>
                            </h5>
                            <span class="badge rounded-pill bg-<?= 
                                $cita['estado'] == 'completada' ? 'success' : 
                                ($cita['estado'] == 'pendiente' ? 'warning' : 'danger') 
                            ?> badge-estado">
                                <?= ucfirst($cita['estado']) ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h6>Doctor:</h6>
                                    <p><?= htmlspecialchars($cita['doctor']) ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Motivo:</h6>
                                    <p><?= htmlspecialchars($cita['motivo']) ?></p>
                                </div>
                            </div>
                            
                            <?php if ($cita['diagnostico']): ?>
                            <div class="mb-3">
                                <h6>Diagnóstico:</h6>
                                <p><?= nl2br(htmlspecialchars($cita['diagnostico'])) ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between">
                                <?php if ($cita['estado'] == 'pendiente'): ?>
                                <a href="cancelar.php?id=<?= $cita['id'] ?>" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-times me-1"></i> Cancelar Cita
                                </a>
                                <?php else: ?>
                                <span class="text-muted">Consulta <?= $cita['estado'] ?></span>
                                <?php endif; ?>
                                
                                <a href="ver.php?id=<?= $cita['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye me-1"></i> Ver Detalles
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i> No hay citas registradas.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>