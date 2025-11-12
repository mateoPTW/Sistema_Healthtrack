<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
verificarSesionDoctor();

// Obtener estadísticas
$doctor_id = $_SESSION['doctor_id'];
$especialidad = $_SESSION['especialidad'];

try {
    // Citas pendientes hoy
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM citas 
                          WHERE doctor_id = ? AND estado = 'pendiente' AND fecha = CURDATE()");
    $stmt->execute([$doctor_id]);
    $citas_hoy = $stmt->fetchColumn();

    // Citas completadas esta semana
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM citas 
                          WHERE doctor_id = ? AND estado = 'completada' 
                          AND fecha BETWEEN DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND CURDATE()");
    $stmt->execute([$doctor_id]);
    $citas_semana = $stmt->fetchColumn();

    // Próximas citas (5 más cercanas)
    $stmt = $pdo->prepare("SELECT c.id, p.nombre as paciente, c.fecha, c.hora, c.motivo 
                          FROM citas c
                          JOIN usuarios p ON c.paciente_id = p.id
                          WHERE c.doctor_id = ? AND c.estado = 'pendiente' AND c.fecha >= CURDATE()
                          ORDER BY c.fecha, c.hora
                          LIMIT 5");
    $stmt->execute([$doctor_id]);
    $proximas_citas = $stmt->fetchAll();

    // Últimos pacientes atendidos
    $stmt = $pdo->prepare("SELECT p.id, p.nombre, MAX(c.fecha) as ultima_visita
                          FROM citas c
                          JOIN usuarios p ON c.paciente_id = p.id
                          WHERE c.doctor_id = ? AND c.estado = 'completada'
                          GROUP BY p.id
                          ORDER BY ultima_visita DESC
                          LIMIT 5");
    $stmt->execute([$doctor_id]);
    $ultimos_pacientes = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Doctor | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-counter {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: all 0.3s;
            border-radius: 10px;
        }
        .card-counter:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }
        .bg-especialidad {
            background-color: <?= 
                $especialidad == 'cardiologia' ? '#dc3545' : 
                ($especialidad == 'pediatria' ? '#17a2b8' : '#6f42c1') 
            ?>;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0"><i class="fas fa-user-md me-2"></i> Panel Doctor - <?= ucfirst($especialidad) ?></h2>
            <span class="badge bg-especialidad text-white p-2"><?= strtoupper($especialidad) ?></span>
        </div>
        
        <!-- Tarjetas de resumen -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card card-counter text-white bg-primary">
                    <div class="card-body text-center">
                        <h5><i class="fas fa-calendar-day me-2"></i> Citas Hoy</h5>
                        <h2><?= $citas_hoy ?></h2>
                        <a href="agenda.php?fecha=<?= date('Y-m-d') ?>" class="text-white">Ver agenda</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card card-counter text-white bg-success">
                    <div class="card-body text-center">
                        <h5><i class="fas fa-check-circle me-2"></i> Atendidas (7 días)</h5>
                        <h2><?= $citas_semana ?></h2>
                        <a href="agenda.php?estado=completada" class="text-white">Ver historial</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card card-counter text-white bg-info">
                    <div class="card-body text-center">
                        <h5><i class="fas fa-stethoscope me-2"></i> Acciones Rápidas</h5>
                        <div class="d-grid gap-2 mt-2">
                            <a href="pacientes/buscar.php" class="btn btn-light btn-sm">
                                <i class="fas fa-search me-1"></i> Buscar Paciente
                            </a>
                            <a href="recetas/crear.php" class="btn btn-light btn-sm">
                                <i class="fas fa-prescription me-1"></i> Nueva Receta
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Próximas citas -->
            <div class="col-md-6 mb-4">
                <div class="card shadow h-100">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-clock me-2"></i> Próximas Citas</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($proximas_citas) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Hora</th>
                                            <th>Paciente</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($proximas_citas as $cita): ?>
                                        <tr>
                                            <td><?= date('d/m/Y', strtotime($cita['fecha'])) ?></td>
                                            <td><?= substr($cita['hora'], 0, 5) ?> hrs</td>
                                            <td>
                                                <div><?= htmlspecialchars($cita['paciente']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($cita['motivo']) ?></small>
                                            </td>
                                            <td>
                                                <a href="diagnostico.php?cita_id=<?= $cita['id'] ?>" class="btn btn-sm btn-success">
                                                    <i class="fas fa-notes-medical"></i> Atender
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">No hay citas programadas</div>
                            <a href="agenda.php" class="btn btn-outline-primary">Ver agenda completa</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Últimos pacientes -->
            <div class="col-md-6 mb-4">
                <div class="card shadow h-100">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i> Últimos Pacientes</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($ultimos_pacientes) > 0): ?>
                            <div class="list-group">
                                <?php foreach ($ultimos_pacientes as $paciente): ?>
                                <a href="pacientes/ficha.php?id=<?= $paciente['id'] ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?= htmlspecialchars($paciente['nombre']) ?></h6>
                                        <small><?= date('d/m/Y', strtotime($paciente['ultima_visita'])) ?></small>
                                    </div>
                                    <small class="text-muted">Ver historial médico completo</small>
                                </a>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-3 text-center">
                                <a href="pacientes/buscar.php" class="btn btn-outline-primary">Ver todos los pacientes</a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">No hay pacientes recientes</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Acciones rápidas -->
        <div class="card shadow mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i> Acciones Rápidas</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="historias_clinicas/crear.php" class="btn btn-outline-primary w-100">
                            <i class="fas fa-file-medical me-1"></i> Nueva Historia
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="examenes/solicitar.php" class="btn btn-outline-success w-100">
                            <i class="fas fa-flask me-1"></i> Solicitar Exámen
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="recetas/historial.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-prescription me-1"></i> Ver Recetas
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="agenda.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-calendar-alt me-1"></i> Agenda Completa
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>