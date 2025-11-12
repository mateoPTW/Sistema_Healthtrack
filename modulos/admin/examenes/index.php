<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

// Obtener lista de exámenes con información relacionada
$examenes = $pdo->query("
    SELECT e.*, 
           up.nombre as paciente_nombre,
           ud.nombre as doctor_nombre,
           c.fecha as cita_fecha, c.hora as cita_hora
    FROM examenes e
    LEFT JOIN pacientes p ON e.paciente_id = p.usuario_id
    LEFT JOIN usuarios up ON p.usuario_id = up.id
    LEFT JOIN doctores d ON e.doctor_id = d.usuario_id
    LEFT JOIN usuarios ud ON d.usuario_id = ud.id
    LEFT JOIN citas c ON e.cita_id = c.id
    ORDER BY e.fecha_solicitud DESC
")->fetchAll();

// Procesar cambio de estado
if (isset($_GET['cambiar_estado'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $estado = filter_input(INPUT_GET, 'estado', FILTER_SANITIZE_STRING);
    
    if ($id && in_array($estado, ['pendiente', 'completado', 'cancelado'])) {
        try {
            $stmt = $pdo->prepare("UPDATE examenes SET estado = ? WHERE id = ?");
            $stmt->execute([$estado, $id]);
            $_SESSION['mensaje'] = 'Estado del examen actualizado';
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Error al actualizar el examen';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Exámenes | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-flask me-2"></i> Gestionar Exámenes Médicos</h2>
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Lista de Exámenes</h5>
                    <a href="solicitar.php" class="btn btn-danger btn-sm">
                        <i class="fas fa-plus me-1"></i> Solicitar Examen
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tipo</th>
                                    <th>Paciente</th>
                                    <th>Doctor</th>
                                    <th>Solicitado</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($examenes as $examen): ?>
                                <tr>
                                    <td><?= $examen['id'] ?></td>
                                    <td><?= htmlspecialchars($examen['tipo']) ?></td>
                                    <td><?= htmlspecialchars($examen['paciente_nombre'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($examen['doctor_nombre'] ?? 'N/A') ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($examen['fecha_solicitud'])) ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $examen['estado'] == 'completado' ? 'success' : 
                                            ($examen['estado'] == 'pendiente' ? 'warning' : 'danger')
                                        ?>">
                                            <?= ucfirst($examen['estado']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="ver.php?id=<?= $examen['id'] ?>">
                                                    <i class="fas fa-eye me-1"></i> Ver
                                                </a></li>
                                                <li><a class="dropdown-item" href="editar.php?id=<?= $examen['id'] ?>">
                                                    <i class="fas fa-edit me-1"></i> Editar
                                                </a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item" href="index.php?cambiar_estado&id=<?= $examen['id'] ?>&estado=pendiente">
                                                    <i class="fas fa-clock me-1"></i> Marcar Pendiente
                                                </a></li>
                                                <li><a class="dropdown-item" href="index.php?cambiar_estado&id=<?= $examen['id'] ?>&estado=completado">
                                                    <i class="fas fa-check me-1"></i> Marcar Completado
                                                </a></li>
                                                <li><a class="dropdown-item" href="index.php?cambiar_estado&id=<?= $examen['id'] ?>&estado=cancelado">
                                                    <i class="fas fa-times me-1"></i> Cancelar
                                                </a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>