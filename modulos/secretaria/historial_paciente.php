<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
verificarSesionSecretaria();

// Obtener ID del paciente desde URL
$paciente_id = $_GET['id'] ?? null;

if (!$paciente_id) {
    header("Location: buscar_paciente.php");
    exit;
}

// Obtener información del paciente
$stmt = $pdo->prepare("
    SELECT u.nombre, u.email, p.telefono, p.direccion 
    FROM usuarios u 
    JOIN pacientes p ON u.id = p.usuario_id 
    WHERE u.id = ?
");
$stmt->execute([$paciente_id]);
$paciente = $stmt->fetch();

if (!$paciente) {
    header("Location: buscar_paciente.php?error=Paciente+no+encontrado");
    exit;
}

// Obtener historial de citas
$stmt = $pdo->prepare("
    SELECT c.id, c.fecha, c.hora, c.motivo, c.estado, 
           d.nombre as doctor, u.nombre as paciente
    FROM citas c
    JOIN usuarios d ON c.doctor_id = d.id
    JOIN usuarios u ON c.paciente_id = u.id
    WHERE c.paciente_id = ?
    ORDER BY c.fecha DESC, c.hora DESC
");
$stmt->execute([$paciente_id]);
$citas = $stmt->fetchAll();

// Obtener estadísticas
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
        SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas
    FROM citas 
    WHERE paciente_id = ?
");
$stmt->execute([$paciente_id]);
$estadisticas = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial Médico | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>
                <i class="fas fa-history me-2"></i> Historial Médico
            </h2>
            <a href="buscar_paciente.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-1"></i> Volver
            </a>
        </div>

        <!-- Datos del paciente -->
        <div class="card shadow mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-user me-2"></i> Información del Paciente</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Nombre:</strong> <?= htmlspecialchars($paciente['nombre']) ?></p>
                        <p><strong>Teléfono:</strong> <?= htmlspecialchars($paciente['telefono']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Email:</strong> <?= htmlspecialchars($paciente['email']) ?></p>
                        <p><strong>Dirección:</strong> <?= htmlspecialchars($paciente['direccion']) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-info">
                    <div class="card-body text-center">
                        <h5>Total Citas</h5>
                        <h2><?= $estadisticas['total'] ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-success">
                    <div class="card-body text-center">
                        <h5>Completadas</h5>
                        <h2><?= $estadisticas['completadas'] ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-danger">
                    <div class="card-body text-center">
                        <h5>Canceladas</h5>
                        <h2><?= $estadisticas['canceladas'] ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Historial de citas -->
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i> Registro de Citas</h5>
            </div>
            <div class="card-body">
                <?php if (count($citas) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Médico</th>
                                    <th>Motivo</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citas as $cita): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($cita['fecha'])) ?></td>
                                    <td><?= substr($cita['hora'], 0, 5) ?> hrs</td>
                                    <td><?= htmlspecialchars($cita['doctor']) ?></td>
                                    <td><?= htmlspecialchars($cita['motivo']) ?></td>
                                    <td>
                                        <span class="badge <?= 
                                            $cita['estado'] == 'completada' ? 'bg-success' : 
                                            ($cita['estado'] == 'cancelada' ? 'bg-danger' : 'bg-warning') 
                                        ?>">
                                            <?= ucfirst($cita['estado']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="ver_cita.php?id=<?= $cita['id'] ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">No se encontraron citas registradas</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>