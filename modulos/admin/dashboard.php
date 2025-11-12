<?php
require_once __DIR__ . '/../../includes/conexion.php';
require_once __DIR__ . '/auth.php';
adminIniciarSesion();

// Verificar autenticación y rol de admin
if (empty($_SESSION['admin_id']) || $_SESSION['rol'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Obtener estadísticas
$stats = [
    'secretarias' => $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'secretaria'")->fetchColumn(),
    'pacientes' => $pdo->query("SELECT COUNT(*) FROM pacientes")->fetchColumn(),
    'doctores' => $pdo->query("SELECT COUNT(*) FROM doctores")->fetchColumn(),
    'citas_hoy' => $pdo->query("SELECT COUNT(*) FROM citas WHERE fecha = CURDATE()")->fetchColumn(),
    'citas_pendientes' => $pdo->query("SELECT COUNT(*) FROM citas WHERE estado = 'pendiente'")->fetchColumn()
];

// Últimas citas
$ultimas_citas = $pdo->query("
    SELECT c.id, c.fecha, c.hora, c.estado, 
           p.usuario_id as paciente_id, up.nombre as paciente_nombre,
           d.usuario_id as doctor_id, ud.nombre as doctor_nombre
    FROM citas c
    JOIN pacientes p ON c.paciente_id = p.usuario_id
    JOIN usuarios up ON p.usuario_id = up.id
    JOIN doctores d ON c.doctor_id = d.usuario_id
    JOIN usuarios ud ON d.usuario_id = ud.id
    ORDER BY c.fecha DESC, c.hora DESC
    LIMIT 5
")->fetchAll();

// Últimas secretarias registradas
$ultimas_secretarias = $pdo->query("
    SELECT id, nombre, email, fecha_registro 
    FROM usuarios 
    WHERE rol = 'secretaria'
    ORDER BY fecha_registro DESC 
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --sidebar-width: 250px;
            --admin-primary: #dc3545;
            --admin-secondary: #f8f9fa;
            --secretaria-color: #6f42c1;
        }
        
        body {
            background-color: #f5f5f5;
        }
        
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            background: #343a40;
            color: white;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: all 0.3s;
        }
        
        .sidebar-header {
            padding: 20px;
            background: rgba(0, 0, 0, 0.2);
        }
        
        .sidebar-menu {
            padding: 0;
            list-style: none;
        }
        
        .sidebar-menu li a {
            padding: 12px 20px;
            display: block;
            color: #adb5bd;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-menu li a:hover, 
        .sidebar-menu li a.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-menu li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .stat-card {
            border-left: 4px solid var(--admin-primary);
            transition: all 0.3s;
        }
        
        .secretaria-card {
            border-left: 4px solid var(--secretaria-color);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            color: var(--admin-primary);
            opacity: 0.7;
        }
        
        .secretaria-icon {
            color: var(--secretaria-color);
        }
        
        .badge-secretaria {
            background-color: var(--secretaria-color);
        }
        
        .navbar-admin {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -250px;
            }
            .sidebar.active {
                margin-left: 0;
            }
            .main-content {
                margin-left: 0;
            }
            .main-content.active {
                margin-left: 250px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4>HealthTrack</h4>
            <small>Panel Administrativo</small>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="secretarias/"><i class="fas fa-user-shield"></i> Secretarias</a></li>
            <li><a href="pacientes/"><i class="fas fa-user-injured"></i> Pacientes</a></li>
            <li><a href="doctores/"><i class="fas fa-user-md"></i> Doctores</a></li>
            <li><a href="citas/"><i class="fas fa-calendar-alt"></i> Citas</a></li>
            <li><a href="examenes/"><i class="fas fa-flask"></i> Exámenes</a></li>
            <li><a href="configuracion/"><i class="fas fa-cog"></i> Configuración</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-admin mb-4">
            <div class="container-fluid">
                <button class="btn btn-sm d-md-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="ms-auto d-flex align-items-center">
                    <span class="me-3"><?= htmlspecialchars($_SESSION['admin_nombre'] ?? 'Admin') ?></span>
                    <img src="../assets/img/admin-avatar.png" alt="Admin" class="rounded-circle" width="40">
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-tachometer-alt me-2"></i> Panel Administrador</h2>
            
            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <div class="card stat-card secretaria-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted">Secretarias</h6>
                                    <h3><?= $stats['secretarias'] ?></h3>
                                </div>
                                <div class="stat-icon secretaria-icon">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted">Pacientes</h6>
                                    <h3><?= $stats['pacientes'] ?></h3>
                                </div>
                                <div class="stat-icon">
                                    <i class="fas fa-user-injured"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted">Doctores</h6>
                                    <h3><?= $stats['doctores'] ?></h3>
                                </div>
                                <div class="stat-icon">
                                    <i class="fas fa-user-md"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted">Citas Hoy</h6>
                                    <h3><?= $stats['citas_hoy'] ?></h3>
                                </div>
                                <div class="stat-icon">
                                    <i class="fas fa-calendar-day"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted">Citas Pendientes</h6>
                                    <h3><?= $stats['citas_pendientes'] ?></h3>
                                </div>
                                <div class="stat-icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="fas fa-calendar me-2"></i> Últimas Citas</h5>
                        </div>
                        <div class="card-body">
                            <div class="list-group">
                                <?php foreach ($ultimas_citas as $cita): ?>
                                <a href="citas/ver.php?id=<?= $cita['id'] ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6><?= date('d/m/Y', strtotime($cita['fecha'])) ?></h6>
                                            <small class="text-muted"><?= substr($cita['hora'], 0, 5) ?></small>
                                        </div>
                                        <div>
                                            <span class="badge bg-<?= 
                                                $cita['estado'] == 'completada' ? 'success' : 
                                                ($cita['estado'] == 'pendiente' ? 'warning' : 'danger')
                                            ?>">
                                                <?= ucfirst($cita['estado']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <small>Paciente: <?= htmlspecialchars($cita['paciente_nombre']) ?></small><br>
                                        <small>Doctor: <?= htmlspecialchars($cita['doctor_nombre']) ?></small>
                                    </div>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="card-footer bg-white">
                            <a href="citas/" class="btn btn-sm btn-outline-danger">Ver todas las citas</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="fas fa-user-shield me-2"></i> Últimas Secretarias</h5>
                        </div>
                        <div class="card-body">
                            <div class="list-group">
                                <?php foreach ($ultimas_secretarias as $secretaria): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6><?= htmlspecialchars($secretaria['nombre']) ?></h6>
                                            <small class="text-muted"><?= htmlspecialchars($secretaria['email']) ?></small>
                                        </div>
                                        <div>
                                            <span class="badge badge-secretaria">
                                                Secretaria
                                            </span>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <small>Registrada: <?= date('d/m/Y', strtotime($secretaria['fecha_registro'])) ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="card-footer bg-white">
                            <a href="secretarias/" class="btn btn-sm btn-outline-danger">Gestionar Secretarias</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar on mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
            document.querySelector('.main-content').classList.toggle('active');
        });
    </script>
</body>
</html>