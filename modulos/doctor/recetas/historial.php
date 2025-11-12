<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionDoctor();

$doctor_id = $_SESSION['doctor_id'];

try {
    // Obtener recetas con información de paciente y cita
    $stmt = $pdo->prepare("SELECT r.*, p.nombre as paciente, p.id as paciente_id, 
                          c.fecha as fecha_cita, c.motivo as motivo_consulta
                          FROM recetas r
                          JOIN usuarios p ON r.paciente_id = p.id
                          LEFT JOIN citas c ON r.cita_id = c.id
                          WHERE r.doctor_id = ?
                          ORDER BY r.fecha DESC");
    $stmt->execute([$doctor_id]);
    $recetas = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error al obtener recetas: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de Recetas | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .receta-card {
            border-left: 4px solid #0d6efd;
            transition: all 0.3s;
        }
        .receta-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-prescription me-2"></i> Historial de Recetas Médicas</h2>
            <a href="crear.php" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Nueva Receta
            </a>
        </div>

        <?php if (count($recetas) > 0): ?>
            <div class="row">
                <?php foreach ($recetas as $receta): ?>
                <div class="col-md-6 mb-4">
                    <div class="card receta-card h-100">
                        <div class="card-header bg-light">
                            <div class="d-flex justify-content-between">
                                <h5 class="mb-0">Receta #<?= $receta['id'] ?></h5>
                                <span class="text-muted"><?= date('d/m/Y', strtotime($receta['fecha'])) ?></span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6 class="text-primary"><i class="fas fa-user me-2"></i> Paciente</h6>
                                <p><?= htmlspecialchars($receta['paciente']) ?></p>
                            </div>
                            
                            <?php if ($receta['cita_id']): ?>
                            <div class="mb-3">
                                <h6 class="text-primary"><i class="fas fa-calendar-day me-2"></i> Consulta</h6>
                                <p><?= date('d/m/Y', strtotime($receta['fecha_cita'])) ?> - <?= htmlspecialchars($receta['motivo_consulta']) ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <h6 class="text-primary"><i class="fas fa-pills me-2"></i> Medicamentos</h6>
                                <div class="px-3">
                                    <?= nl2br(htmlspecialchars($receta['medicamentos'])) ?>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <h6 class="text-primary"><i class="fas fa-stethoscope me-2"></i> Instrucciones</h6>
                                <p><?= nl2br(htmlspecialchars($receta['instrucciones'])) ?></p>
                            </div>
                        </div>
                        <div class="card-footer bg-white">
                            <div class="d-flex justify-content-end">
                                <a href="imprimir.php?id=<?= $receta['id'] ?>" class="btn btn-sm btn-outline-primary me-2" target="_blank">
                                    <i class="fas fa-print me-1"></i> Imprimir
                                </a>
                                <a href="editar.php?id=<?= $receta['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-edit me-1"></i> Editar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i> No hay recetas registradas en su historial.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>