<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['error'] = 'ID de cita no válido';
    header("Location: index.php");
    exit;
}

// Obtener información de la cita
$stmt = $pdo->prepare("
    SELECT c.*, 
           p.usuario_id as paciente_id,
           d.usuario_id as doctor_id
    FROM citas c
    JOIN pacientes p ON c.paciente_id = p.usuario_id
    JOIN doctores d ON c.doctor_id = d.usuario_id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$cita = $stmt->fetch();

if (!$cita) {
    $_SESSION['error'] = 'Cita no encontrada';
    header("Location: index.php");
    exit;
}

// Obtener listas para selects
$pacientes = $pdo->query("
    SELECT p.usuario_id as id, u.nombre 
    FROM pacientes p
    JOIN usuarios u ON p.usuario_id = u.id
    ORDER BY u.nombre
")->fetchAll();

$doctores = $pdo->query("
    SELECT d.usuario_id as id, u.nombre, d.especialidad 
    FROM doctores d
    JOIN usuarios u ON d.usuario_id = u.id
    ORDER BY u.nombre
")->fetchAll();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $paciente_id = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
    $doctor_id = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT);
    $fecha = filter_input(INPUT_POST, 'fecha', FILTER_SANITIZE_STRING);
    $hora = filter_input(INPUT_POST, 'hora', FILTER_SANITIZE_STRING);
    $motivo = filter_input(INPUT_POST, 'motivo', FILTER_SANITIZE_STRING);
    $diagnostico = filter_input(INPUT_POST, 'diagnostico', FILTER_SANITIZE_STRING);
    $tratamiento = filter_input(INPUT_POST, 'tratamiento', FILTER_SANITIZE_STRING);
    $estado = filter_input(INPUT_POST, 'estado', FILTER_SANITIZE_STRING);

    // Validaciones
    if (empty($paciente_id) || empty($doctor_id) || empty($fecha) || empty($hora)) {
        $_SESSION['error'] = 'Los campos obligatorios son requeridos';
    } else {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                UPDATE citas SET 
                paciente_id = ?, 
                doctor_id = ?, 
                fecha = ?, 
                hora = ?, 
                motivo = ?, 
                diagnostico = ?, 
                tratamiento = ?,
                estado = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $paciente_id,
                $doctor_id,
                $fecha,
                $hora,
                $motivo,
                $diagnostico,
                $tratamiento,
                $estado,
                $id
            ]);
            
            $pdo->commit();
            $_SESSION['mensaje'] = 'Cita actualizada correctamente';
            header("Location: ver.php?id=$id");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error'] = 'Error al actualizar la cita: ' . $e->getMessage();
        }
    }
    
    // Rellenar datos del formulario en caso de error
    $cita = [
        'paciente_id' => $paciente_id,
        'doctor_id' => $doctor_id,
        'fecha' => $fecha,
        'hora' => $hora,
        'motivo' => $motivo,
        'diagnostico' => $diagnostico,
        'tratamiento' => $tratamiento,
        'estado' => $estado
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cita | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-group.required label:after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-edit me-2"></i> Editar Cita</h2>
                <a href="ver.php?id=<?= $id ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver
                </a>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3 form-group required">
                                <label for="paciente_id" class="form-label">Paciente</label>
                                <select class="form-select" id="paciente_id" name="paciente_id" required>
                                    <?php foreach ($pacientes as $paciente): ?>
                                    <option value="<?= $paciente['id'] ?>" <?= $cita['paciente_id'] == $paciente['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($paciente['nombre']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3 form-group required">
                                <label for="doctor_id" class="form-label">Doctor</label>
                                <select class="form-select" id="doctor_id" name="doctor_id" required>
                                    <?php foreach ($doctores as $doctor): ?>
                                    <option value="<?= $doctor['id'] ?>" <?= $cita['doctor_id'] == $doctor['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($doctor['nombre']) ?> (<?= ucfirst($doctor['especialidad']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3 form-group required">
                                <label for="fecha" class="form-label">Fecha</label>
                                <input type="date" class="form-control" id="fecha" name="fecha" 
                                       value="<?= htmlspecialchars($cita['fecha']) ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3 form-group required">
                                <label for="hora" class="form-label">Hora</label>
                                <input type="time" class="form-control" id="hora" name="hora" 
                                       value="<?= htmlspecialchars($cita['hora']) ?>" required>
                            </div>
                            
                            <div class="col-md-12 mb-3">
                                <label for="motivo" class="form-label">Motivo</label>
                                <textarea class="form-control" id="motivo" name="motivo" rows="2"><?= htmlspecialchars($cita['motivo']) ?></textarea>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="diagnostico" class="form-label">Diagnóstico</label>
                                <textarea class="form-control" id="diagnostico" name="diagnostico" rows="3"><?= htmlspecialchars($cita['diagnostico']) ?></textarea>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="tratamiento" class="form-label">Tratamiento</label>
                                <textarea class="form-control" id="tratamiento" name="tratamiento" rows="3"><?= htmlspecialchars($cita['tratamiento']) ?></textarea>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="estado" class="form-label">Estado</label>
                                <select class="form-select" id="estado" name="estado">
                                    <option value="pendiente" <?= $cita['estado'] == 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                    <option value="completada" <?= $cita['estado'] == 'completada' ? 'selected' : '' ?>>Completada</option>
                                    <option value="cancelada" <?= $cita['estado'] == 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                                </select>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-save me-1"></i> Guardar Cambios
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validación de fecha futura
        document.getElementById('fecha').addEventListener('change', function() {
            const fechaSeleccionada = new Date(this.value);
            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);
            
            if (fechaSeleccionada < hoy) {
                alert('La fecha no puede ser anterior al día de hoy');
                this.value = '';
            }
        });
    </script>
</body>
</html>