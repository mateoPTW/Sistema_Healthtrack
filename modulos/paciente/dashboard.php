<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
verificarSesionPaciente();


$paciente_id = $_SESSION['paciente_id'];

// Obtener datos del paciente
$stmt = $pdo->prepare("SELECT u.nombre, u.email, p.telefono, p.direccion 
                      FROM usuarios u
                      JOIN pacientes p ON u.id = p.usuario_id
                      WHERE u.id = ?");
$stmt->execute([$paciente_id]);
$paciente = $stmt->fetch();

// Próximas citas
$stmt = $pdo->prepare("SELECT c.id, c.fecha, c.hora, u.nombre as doctor, c.motivo, c.estado
                      FROM citas c
                      JOIN usuarios u ON c.doctor_id = u.id
                      WHERE c.paciente_id = ? AND c.estado = 'pendiente' AND c.fecha >= CURDATE()
                      ORDER BY c.fecha, c.hora
                      LIMIT 3");
$stmt->execute([$paciente_id]);
$proximas_citas = $stmt->fetchAll();

// Historial médico reciente
$stmt = $pdo->prepare("SELECT c.fecha, c.diagnostico 
                      FROM citas c
                      WHERE c.paciente_id = ? AND c.estado = 'completada'
                      ORDER BY c.fecha DESC
                      LIMIT 3");
$stmt->execute([$paciente_id]);
$historial = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Paciente | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-paciente {
            border-left: 4px solid #FFC107;
            transition: all 0.3s;
        }
        .card-paciente:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(255, 193, 7, 0.1);
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-user me-2"></i> Bienvenido, <?= htmlspecialchars($paciente['nombre']) ?></h2>
            <a href="perfil/editar.php" class="btn btn-warning">
                <i class="fas fa-user-edit me-1"></i> Editar Perfil
            </a>
        </div>

        <div class="row">
            <!-- Información rápida -->
            <div class="col-md-4 mb-4">
                <div class="card card-paciente">
                    <div class="card-header bg-warning text-white">
                        <h5><i class="fas fa-info-circle me-2"></i> Mi Información</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Email:</strong> <?= htmlspecialchars($paciente['email']) ?></p>
                        <p><strong>Teléfono:</strong> <?= htmlspecialchars($paciente['telefono']) ?></p>
                        <p><strong>Dirección:</strong> <?= htmlspecialchars($paciente['direccion']) ?></p>
                    </div>
                </div>
            </div>

            <!-- Próximas citas -->
            <div class="col-md-4 mb-4">
                <div class="card card-paciente">
                    <div class="card-header bg-warning text-white">
                        <h5><i class="fas fa-calendar-alt me-2"></i> Próximas Citas</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($proximas_citas) > 0): ?>
                            <div class="list-group">
                                <?php foreach ($proximas_citas as $cita): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6><?= date('d/m/Y', strtotime($cita['fecha'])) ?></h6>
                                            <small><?= substr($cita['hora'], 0, 5) ?> - Dr. <?= htmlspecialchars($cita['doctor']) ?></small>
                                        </div>
                                        <a href="citas/cancelar.php?id=<?= $cita['id'] ?>" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    </div>
                                    <p class="mt-2 mb-0"><small>Motivo: <?= htmlspecialchars($cita['motivo']) ?></small></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <a href="citas/historial.php" class="btn btn-outline-warning btn-sm mt-3 w-100">
                                Ver todas mis citas
                            </a>
                        <?php else: ?>
                            <div class="alert alert-info">No tienes citas programadas</div>
                            <a href="citas/solicitar.php" class="btn btn-warning btn-sm w-100">
                                <i class="fas fa-plus me-1"></i> Solicitar cita
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Historial reciente -->
            <div class="col-md-4 mb-4">
                <div class="card card-paciente">
                    <div class="card-header bg-warning text-white">
                        <h5><i class="fas fa-file-medical me-2"></i> Historial Reciente</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($historial) > 0): ?>
                            <div class="list-group">
                                <?php foreach ($historial as $item): ?>
                                <a href="historial/ver.php?fecha=<?= $item['fecha'] ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex justify-content-between">
                                        <h6><?= date('d/m/Y', strtotime($item['fecha'])) ?></h6>
                                    </div>
                                    <?php if ($item['diagnostico']): ?>
                                        <p class="mb-0 text-truncate"><small><?= htmlspecialchars(substr($item['diagnostico'], 0, 50)) ?>...</small></p>
                                    <?php endif; ?>
                                </a>
                                <?php endforeach; ?>
                            </div>
                            <a href="historial/ver.php" class="btn btn-outline-warning btn-sm mt-3 w-100">
                                Ver historial completo
                            </a>
                        <?php else: ?>
                            <div class="alert alert-info">No hay registros médicos recientes</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Acciones rápidas -->
        <div class="card card-paciente mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i> Acciones Rápidas</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="citas/solicitar.php" class="btn btn-outline-warning w-100">
                            <i class="fas fa-calendar-plus me-1"></i> Nueva Cita
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="historial/ver.php" class="btn btn-outline-warning w-100">
                            <i class="fas fa-file-medical me-1"></i> Historial Clínico
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="historial/examenes.php" class="btn btn-outline-warning w-100">
                            <i class="fas fa-flask me-1"></i> Exámenes
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="perfil/editar.php" class="btn btn-outline-warning w-100">
                            <i class="fas fa-user-cog me-1"></i> Configuración
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>