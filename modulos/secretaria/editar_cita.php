<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
verificarSesionSecretaria();

$cita_id = $_GET['id'] ?? null;

if (!$cita_id) {
    header("Location: citas.php");
    exit;
}

// Obtener datos de la cita actual
try {
    $stmt = $pdo->prepare("SELECT c.*, 
                          u_p.nombre as paciente_nombre,
                          u_d.nombre as doctor_nombre
                          FROM citas c
                          JOIN usuarios u_p ON c.paciente_id = u_p.id
                          JOIN usuarios u_d ON c.doctor_id = u_d.id
                          WHERE c.id = ?");
    $stmt->execute([$cita_id]);
    $cita = $stmt->fetch();

    if (!$cita) {
        header("Location: citas.php?error=Cita no encontrada");
        exit;
    }
} catch (PDOException $e) {
    die("Error al obtener cita: " . $e->getMessage());
}

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_cita'])) {
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $motivo = filter_input(INPUT_POST, 'motivo', FILTER_SANITIZE_STRING);
    $estado = $_POST['estado'];

    try {
        // Verificar disponibilidad solo si se cambió fecha/hora
        if ($fecha != $cita['fecha'] || $hora != $cita['hora']) {
            $stmt = $pdo->prepare("SELECT id FROM citas 
                                 WHERE doctor_id = ? AND fecha = ? AND hora = ? 
                                 AND id != ? AND estado != 'cancelada'");
            $stmt->execute([$cita['doctor_id'], $fecha, $hora, $cita_id]);
            
            if ($stmt->fetch()) {
                $error = "El doctor ya tiene una cita programada en ese horario";
            }
        }

        if (!isset($error)) {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("UPDATE citas 
                                 SET fecha = ?, hora = ?, motivo = ?, estado = ?
                                 WHERE id = ?");
            $stmt->execute([$fecha, $hora, $motivo, $estado, $cita_id]);
            
            $pdo->commit();
            
            $_SESSION['success'] = "Cita actualizada correctamente";
            header("Location: citas.php");
            exit;
        }
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "Error al actualizar: " . $e->getMessage();
    }
}

// Obtener listas para selects
$pacientes = $pdo->query("SELECT u.id, u.nombre FROM usuarios u JOIN pacientes p ON u.id = p.usuario_id ORDER BY u.nombre")->fetchAll();
$doctores = $pdo->query("SELECT u.id, u.nombre FROM usuarios u JOIN doctores d ON u.id = d.usuario_id ORDER BY u.nombre")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cita | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-header {
            background-color: #0d6efd;
            color: white;
        }
        .form-label {
            font-weight: 500;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-edit me-2"></i> Editar Cita Médica</h2>
            <a href="citas.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver
            </a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card shadow">
            <div class="card-header">
                <h5 class="mb-0">Cita #<?= $cita['id'] ?></h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Paciente</label>
                            <select class="form-select" name="paciente_id" required disabled>
                                <?php foreach ($pacientes as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= $p['id'] == $cita['paciente_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Para cambiar de paciente, cancele esta cita y cree una nueva</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Doctor</label>
                            <select class="form-select" name="doctor_id" required disabled>
                                <?php foreach ($doctores as $d): ?>
                                    <option value="<?= $d['id'] ?>" <?= $d['id'] == $cita['doctor_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($d['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Para cambiar de doctor, cancele esta cita y cree una nueva</small>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Fecha</label>
                            <input type="date" class="form-control" name="fecha" id="fecha" 
                                   value="<?= htmlspecialchars($cita['fecha']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Hora</label>
                            <input type="time" class="form-control" name="hora" 
                                   value="<?= substr($cita['hora'], 0, 5) ?>" min="08:00" max="18:00" step="900" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Motivo de Consulta</label>
                        <textarea class="form-control" name="motivo" rows="3" required><?= 
                            htmlspecialchars($cita['motivo']) 
                        ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Estado</label>
                        <select class="form-select" name="estado" required>
                            <option value="pendiente" <?= $cita['estado'] == 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                            <option value="completada" <?= $cita['estado'] == 'completada' ? 'selected' : '' ?>>Completada</option>
                            <option value="cancelada" <?= $cita['estado'] == 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                        </select>
                    </div>

                    <div class="d-flex justify-content-between">
                        <button type="submit" name="actualizar_cita" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Guardar Cambios
                        </button>
                        
                        <a href="eliminar_cita.php?id=<?= $cita['id'] ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('¿Está seguro de cancelar esta cita?')">
                            <i class="fas fa-times me-1"></i> Cancelar Cita
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    <script>
        flatpickr("#fecha", {
            locale: "es",
            minDate: "today",
            dateFormat: "Y-m-d"
        });
    </script>
</body>
</html>