<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
verificarSesionDoctor();

$fecha = $_GET['fecha'] ?? date('Y-m-d');
$doctor_id = $_SESSION['doctor_id'];

try {
    $stmt = $pdo->prepare("SELECT c.id, c.fecha, c.hora, p.nombre as paciente, c.motivo, c.estado
                          FROM citas c
                          JOIN usuarios p ON c.paciente_id = p.id
                          WHERE c.doctor_id = ? AND c.fecha = ?
                          ORDER BY c.hora");
    $stmt->execute([$doctor_id, $fecha]);
    $citas = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Agenda | <?= ucfirst($_SESSION['especialidad']) ?> | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-calendar-day me-2"></i> Agenda Médica - <?= date('d/m/Y', strtotime($fecha)) ?></h2>
        
        <div class="card mt-4">
            <div class="card-header">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="date" class="form-control" name="fecha" value="<?= $fecha ?>">
                        
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                    </div>
                </form>
            </div>
            <div class="card-body">
                <?php if (count($citas) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Hora</th>
                                    <th>Paciente</th>
                                    <th>Motivo</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citas as $cita): ?>
                                <tr>
                                    <td><?= substr($cita['hora'], 0, 5) ?></td>
                                    <td><?= htmlspecialchars($cita['paciente']) ?></td>
                                    <td><?= htmlspecialchars($cita['motivo']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $cita['estado'] == 'pendiente' ? 'warning' : 
                                            ($cita['estado'] == 'completada' ? 'success' : 'secondary') 
                                        ?>">
                                            <?= ucfirst($cita['estado']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="diagnostico.php?cita_id=<?= $cita['id'] ?>" 
                                           class="btn btn-sm btn-<?= $cita['estado'] == 'pendiente' ? 'primary' : 'outline-primary' ?>">
                                            <i class="fas fa-notes-medical"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">No hay citas programadas para esta fecha</div>
                <?php endif; ?>
            </div>
        </div>
        <a href="dashboard.php" class="btn btn-outline-primary me-2">
            <i class="fas fa-tachometer-alt me-1"></i> Volver al menu
        </a>
    </div>
</body>
</html>