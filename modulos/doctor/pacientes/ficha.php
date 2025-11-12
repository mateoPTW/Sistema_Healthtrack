<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionDoctor();

$paciente_id = $_GET['id'] ?? null;

if (!$paciente_id) {
    header("Location: buscar.php");
    exit;
}

try {
    // Datos básicos del paciente
    $stmt = $pdo->prepare("SELECT u.id, u.nombre, u.email, p.telefono, p.direccion, 
                          p.fecha_nacimiento, TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) as edad
                          FROM usuarios u
                          JOIN pacientes p ON u.id = p.usuario_id
                          WHERE u.id = ?");
    $stmt->execute([$paciente_id]);
    $paciente = $stmt->fetch();

    if (!$paciente) {
        header("Location: buscar.php?error=paciente_no_encontrado");
        exit;
    }

    // Historial de citas con este doctor
    $stmt = $pdo->prepare("SELECT c.id, c.fecha, c.hora, c.motivo, c.diagnostico, c.tratamiento, c.estado
                          FROM citas c
                          WHERE c.paciente_id = ? AND c.doctor_id = ?
                          ORDER BY c.fecha DESC, c.hora DESC");
    $stmt->execute([$paciente_id, $_SESSION['doctor_id']]);
    $citas = $stmt->fetchAll();

    // Recetas emitidas
    $stmt = $pdo->prepare("SELECT r.id, r.fecha, r.medicamentos, r.instrucciones
                          FROM recetas r
                          WHERE r.paciente_id = ? AND r.doctor_id = ?
                          ORDER BY r.fecha DESC");
    $stmt->execute([$paciente_id, $_SESSION['doctor_id']]);
    $recetas = $stmt->fetchAll();

    // Exámenes solicitados
    $stmt = $pdo->prepare("SELECT e.id, e.tipo, e.fecha_solicitud, e.fecha_resultado, e.estado, e.resultados
                          FROM examenes e
                          WHERE e.paciente_id = ? AND e.doctor_id = ?
                          ORDER BY e.fecha_solicitud DESC");
    $stmt->execute([$paciente_id, $_SESSION['doctor_id']]);
    $examenes = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha Paciente | <?= htmlspecialchars($paciente['nombre']) ?> | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .info-card {
            border-left: 4px solid #0d6efd;
            transition: all 0.3s;
        }
        .info-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .badge-estado {
            font-size: 0.8rem;
            padding: 0.35em 0.65em;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-file-medical me-2"></i> Ficha Médica</h2>
            <a href="buscar.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver
            </a>
        </div>

        <!-- Datos del paciente -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Datos del Paciente</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Nombre:</strong> <?= htmlspecialchars($paciente['nombre']) ?></p>
                        <p><strong>Edad:</strong> <?= $paciente['edad'] ?> años</p>
                        <p><strong>Fecha Nacimiento:</strong> <?= date('d/m/Y', strtotime($paciente['fecha_nacimiento'])) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Email:</strong> <?= htmlspecialchars($paciente['email']) ?></p>
                        <p><strong>Teléfono:</strong> <?= htmlspecialchars($paciente['telefono']) ?></p>
                        <p><strong>Dirección:</strong> <?= htmlspecialchars($paciente['direccion']) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Historial de Citas -->
            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Historial de Citas</h5>
                        <a href="../agenda.php?paciente_id=<?= $paciente_id ?>" class="btn btn-sm btn-light">
                            <i class="fas fa-plus me-1"></i> Nueva
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (count($citas) > 0): ?>
                            <div class="list-group">
                                <?php foreach ($citas as $cita): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?= date('d/m/Y', strtotime($cita['fecha'])) ?> a las <?= substr($cita['hora'], 0, 5) ?></h6>
                                        <span class="badge bg-<?= $cita['estado'] == 'completada' ? 'success' : 'warning' ?> badge-estado">
                                            <?= ucfirst($cita['estado']) ?>
                                        </span>
                                    </div>
                                    <p class="mb-1"><strong>Motivo:</strong> <?= htmlspecialchars($cita['motivo']) ?></p>
                                    <?php if ($cita['diagnostico']): ?>
                                        <p class="mb-1"><strong>Diagnóstico:</strong> <?= htmlspecialchars($cita['diagnostico']) ?></p>
                                    <?php endif; ?>
                                    <a href="../../diagnostico.php?cita_id=<?= $cita['id'] ?>" class="btn btn-sm btn-outline-primary mt-2">
                                        <i class="fas fa-eye me-1"></i> Ver detalles
                                    </a>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">No hay citas registradas</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recetas y Exámenes -->
            <div class="col-md-6 mb-4">
                <!-- Recetas Médicas -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recetas Médicas</h5>
                        <a href="../recetas/crear.php?paciente_id=<?= $paciente_id ?>" class="btn btn-sm btn-light">
                            <i class="fas fa-plus me-1"></i> Nueva
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (count($recetas) > 0): ?>
                            <div class="list-group">
                                <?php foreach ($recetas as $receta): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">Receta #<?= $receta['id'] ?></h6>
                                        <small><?= date('d/m/Y', strtotime($receta['fecha'])) ?></small>
                                    </div>
                                    <p class="mb-1"><strong>Medicamentos:</strong> <?= nl2br(htmlspecialchars($receta['medicamentos'])) ?></p>
                                    <a href="../recetas/imprimir.php?id=<?= $receta['id'] ?>" class="btn btn-sm btn-outline-primary mt-2">
                                        <i class="fas fa-print me-1"></i> Imprimir
                                    </a>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">No hay recetas registradas</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Exámenes Solicitados -->
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Exámenes Médicos</h5>
                        <a href="../examenes/solicitar.php?paciente_id=<?= $paciente_id ?>" class="btn btn-sm btn-light">
                            <i class="fas fa-plus me-1"></i> Nuevo
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (count($examenes) > 0): ?>
                            <div class="list-group">
                                <?php foreach ($examenes as $examen): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?= htmlspecialchars($examen['tipo']) ?></h6>
                                        <span class="badge bg-<?= 
                                            $examen['estado'] == 'pendiente' ? 'warning' : 
                                            ($examen['estado'] == 'completado' ? 'success' : 'secondary') 
                                        ?> badge-estado">
                                            <?= ucfirst($examen['estado']) ?>
                                        </span>
                                    </div>
                                    <p class="mb-1"><small>Solicitado: <?= date('d/m/Y', strtotime($examen['fecha_solicitud'])) ?></small></p>
                                    <?php if ($examen['resultados']): ?>
                                        <a href="../../examenes/ver.php?id=<?= $examen['id'] ?>" class="btn btn-sm btn-outline-success mt-2">
                                            <i class="fas fa-file-alt me-1"></i> Ver resultados
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">No hay exámenes registrados</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>