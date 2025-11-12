<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionPaciente();

// Verificar que se haya proporcionado un ID de cita
if (!isset($_GET['id'])) {
    header('Location: historial.php');
    exit();
}

$paciente_id = $_SESSION['paciente_id'];
$cita_id = $_GET['id'];

// Obtener los detalles completos de la cita
$stmt = $pdo->prepare("SELECT 
    c.id, c.fecha, c.hora, c.motivo, c.diagnostico, c.tratamiento, c.receta, c.estado,
    u.nombre as doctor_nombre, u.email as doctor_email,
    d.especialidad, d.licencia
    FROM citas c
    JOIN usuarios u ON c.doctor_id = u.id
    JOIN doctores d ON u.id = d.usuario_id
    WHERE c.id = ? AND c.paciente_id = ?");
$stmt->execute([$cita_id, $paciente_id]);
$cita = $stmt->fetch();

// Si no se encuentra la cita o no pertenece al paciente
if (!$cita) {
    header('Location: historial.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalles de Cita | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-detail {
            border-left: 4px solid #FFC107;
        }
        .detail-section {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .detail-section:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>
                <i class="fas fa-calendar-check me-2"></i> 
                Detalles de Cita - <?= date('d/m/Y', strtotime($cita['fecha'])) ?>
            </h2>
            <a href="historial.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver al Historial
            </a>
        </div>

        <div class="card card-detail mb-4">
            <div class="card-header bg-warning text-white d-flex justify-content-between">
                <h5 class="mb-0">
                    <?= date('l, d F Y', strtotime($cita['fecha'])) ?> 
                    a las <?= substr($cita['hora'], 0, 5) ?>
                </h5>
                <span class="badge bg-<?= 
                    $cita['estado'] == 'completada' ? 'success' : 
                    ($cita['estado'] == 'pendiente' ? 'warning' : 'danger')
                ?>">
                    <?= ucfirst($cita['estado']) ?>
                </span>
            </div>
            
            <div class="card-body">
                <!-- Información del Doctor -->
                <div class="detail-section">
                    <h4><i class="fas fa-user-md me-2"></i> Información del Médico</h4>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <h6>Nombre:</h6>
                            <p><?= htmlspecialchars($cita['doctor_nombre']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Especialidad:</h6>
                            <p><?= htmlspecialchars($cita['especialidad']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Licencia:</h6>
                            <p><?= htmlspecialchars($cita['licencia']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Contacto:</h6>
                            <p><?= htmlspecialchars($cita['doctor_email']) ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Detalles de la Cita -->
                <div class="detail-section">
                    <h4><i class="fas fa-info-circle me-2"></i> Detalles de la Consulta</h4>
                    <div class="row mt-3">
                        <div class="col-md-12 mb-3">
                            <h6>Motivo:</h6>
                            <p><?= nl2br(htmlspecialchars($cita['motivo'])) ?></p>
                        </div>
                        
                        <?php if ($cita['diagnostico']): ?>
                        <div class="col-md-12 mb-3">
                            <h6>Diagnóstico:</h6>
                            <p><?= nl2br(htmlspecialchars($cita['diagnostico'])) ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($cita['tratamiento']): ?>
                        <div class="col-md-12 mb-3">
                            <h6>Tratamiento:</h6>
                            <p><?= nl2br(htmlspecialchars($cita['tratamiento'])) ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Receta Médica -->
                <?php if ($cita['receta']): ?>
                <div class="detail-section">
                    <h4><i class="fas fa-prescription-bottle-alt me-2"></i> Receta Médica</h4>
                    <div class="mt-3 p-3 bg-light rounded">
                        <?= nl2br(htmlspecialchars($cita['receta'])) ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Acciones -->
                <div class="d-flex justify-content-between mt-4">
                    <?php if ($cita['estado'] == 'pendiente'): ?>
                    <a href="cancelar.php?id=<?= $cita['id'] ?>" class="btn btn-outline-danger">
                        <i class="fas fa-times me-1"></i> Cancelar Cita
                    </a>
                    <?php else: ?>
                    <span class="text-muted">Consulta <?= $cita['estado'] ?></span>
                    <?php endif; ?>
                    
                    <a href="../dashboard.php" class="btn btn-warning">
                        <i class="fas fa-home me-1"></i> Volver al Inicio
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>