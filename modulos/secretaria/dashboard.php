<?php
// Inicio seguro de sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 86400,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

// Verificación de autenticación
if (empty($_SESSION['secretaria_id'])) {
    header("Location: /healthtrack/modulos/secretaria/login.php");
    exit;
}

// Conexión a base de datos
require_once __DIR__ . '/../../includes/conexion.php';

// Inicializar variables con valores por defecto
$citas_hoy = 0;
$citas_pendientes = 0;
$proximas_citas = [];

try {
    // Verificar conexión
    if (!$pdo) {
        throw new Exception("No hay conexión a la base de datos");
    }

    // Consulta para citas de hoy (usando estado 'pendiente' en lugar de 'programada')
    $sql_hoy = "SELECT COUNT(*) as total FROM citas 
                WHERE fecha = CURDATE() AND estado = 'pendiente'";
    $stmt_hoy = $pdo->prepare($sql_hoy);
    $stmt_hoy->execute();
    $citas_hoy = $stmt_hoy->fetchColumn();

    // Consulta para citas pendientes (futuras)
    $sql_pendientes = "SELECT COUNT(*) as total FROM citas 
                      WHERE fecha >= CURDATE() AND estado = 'pendiente'";
    $stmt_pendientes = $pdo->prepare($sql_pendientes);
    $stmt_pendientes->execute();
    $citas_pendientes = $stmt_pendientes->fetchColumn();

    // Consulta para próximas citas (corregido JOIN con usuarios en lugar de pacientes)
    $sql_proximas = "SELECT c.id, c.fecha, c.hora, 
                    u.nombre as paciente
                    FROM citas c
                    JOIN usuarios u ON c.paciente_id = u.id
                    WHERE c.fecha BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                    AND c.estado = 'pendiente'
                    ORDER BY c.fecha ASC, c.hora ASC
                    LIMIT 10";
    
    $stmt_proximas = $pdo->prepare($sql_proximas);
    $stmt_proximas->execute();
    $proximas_citas = $stmt_proximas->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error PDO en dashboard: " . $e->getMessage());
    // Mensaje genérico para producción
    die("Error al cargar el dashboard. Por favor intente más tarde. Error: " . $e->getMessage());
} catch (Exception $e) {
    error_log("Error general en dashboard: " . $e->getMessage());
    die("Error al cargar el dashboard. Por favor intente más tarde.");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Secretaria | HealthTrack</title>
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
        .bg-pink {
            background-color: #F781D8;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(247, 129, 216, 0.1);
        }
    </style>
</head>
<body>
    <!-- Barra de navegación -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-heartbeat me-2"></i> HealthTrack
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="nav-link">Bienvenida, <?= htmlspecialchars($_SESSION['secretaria_nombre']) ?></span>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <h2 class="mb-4"><i class="fas fa-tachometer-alt me-2"></i> Panel de Control</h2>
        
        <!-- Tarjetas de resumen -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card card-counter bg-pink text-white">
                    <div class="card-body text-center">
                        <h5><i class="fas fa-calendar-day me-2"></i> Citas Hoy</h5>
                        <h2><?= $citas_hoy ?></h2>
                        <a href="citas.php?fecha=<?= date('Y-m-d') ?>" class="text-white">Ver detalles</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card card-counter bg-success text-white">
                    <div class="card-body text-center">
                        <h5><i class="fas fa-calendar-alt me-2"></i> Citas Pendientes</h5>
                        <h2><?= $citas_pendientes ?></h2>
                        <a href="citas.php" class="text-white">Gestionar</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card card-counter bg-info text-white">
                    <div class="card-body text-center">
                        <h5><i class="fas fa-user-plus me-2"></i> Acciones</h5>
                        <div class="d-grid gap-2">
                            <a href="buscar_paciente.php" class="btn btn-light btn-sm">Ver Historial</a>
                            <a href="registrar_paciente.php" class="btn btn-light btn-sm">Nuevo Paciente</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Próximas citas -->
        <div class="card shadow mb-4">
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
                                    <td><?= htmlspecialchars($cita['paciente']) ?></td>
                                    <td>
                                      <a href="<?= htmlspecialchars('/healthtrack/modulos/secretaria/editar_cita.php?id=' . $cita['id']) ?>" 
                                       class="btn btn-sm btn-warning"
                                       onclick="return confirm('¿Editar esta cita?')">
                                       <i class="fas fa-edit"></i>
                                       </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">No hay citas programadas</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>