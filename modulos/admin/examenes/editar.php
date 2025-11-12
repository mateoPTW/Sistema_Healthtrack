<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['error'] = 'ID de examen no válido';
    header("Location: index.php");
    exit;
}

// Obtener información del examen
$stmt = $pdo->prepare("SELECT * FROM examenes WHERE id = ?");
$stmt->execute([$id]);
$examen = $stmt->fetch();

if (!$examen) {
    $_SESSION['error'] = 'Examen no encontrado';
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

$citas = $pdo->query("
    SELECT c.id, c.fecha, c.hora, u.nombre as paciente_nombre
    FROM citas c
    JOIN pacientes p ON c.paciente_id = p.usuario_id
    JOIN usuarios u ON p.usuario_id = u.id
    ORDER BY c.fecha DESC
")->fetchAll();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tipo = filter_input(INPUT_POST, 'tipo', FILTER_SANITIZE_STRING);
    $paciente_id = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
    $doctor_id = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT);
    $cita_id = filter_input(INPUT_POST, 'cita_id', FILTER_VALIDATE_INT);
    $estado = filter_input(INPUT_POST, 'estado', FILTER_SANITIZE_STRING);
    $resultados = filter_input(INPUT_POST, 'resultados', FILTER_SANITIZE_STRING);
    
    // Manejar archivo subido
    $archivo_nombre = $examen['archivo'];
    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] == UPLOAD_ERR_OK) {
        // Eliminar archivo anterior si existe
        if ($archivo_nombre && file_exists(__DIR__ . '/../../uploads/examenes/' . $archivo_nombre)) {
            unlink(__DIR__ . '/../../uploads/examenes/' . $archivo_nombre);
        }
        
        $extension = pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION);
        $archivo_nombre = 'examen_' . time() . '.' . $extension;
        $destino = __DIR__ . '/../../uploads/examenes/' . $archivo_nombre;
        
        if (!move_uploaded_file($_FILES['archivo']['tmp_name'], $destino)) {
            $_SESSION['error'] = 'Error al subir el archivo';
        }
    }
    
    if (empty($tipo) || empty($paciente_id) || empty($doctor_id) || empty($estado)) {
        $_SESSION['error'] = 'Campos requeridos faltantes';
    } else {
        try {
            $fecha_resultado = ($estado == 'completado' && $examen['estado'] != 'completado') ? 'NOW()' : 'fecha_resultado';
            
            $stmt = $pdo->prepare("
                UPDATE examenes SET 
                tipo = ?, 
                paciente_id = ?, 
                doctor_id = ?, 
                cita_id = ?, 
                estado = ?, 
                resultados = ?, 
                archivo = ?,
                fecha_resultado = $fecha_resultado
                WHERE id = ?
            ");
            
            $stmt->execute([
                $tipo, 
                $paciente_id, 
                $doctor_id, 
                $cita_id, 
                $estado, 
                $resultados, 
                $archivo_nombre,
                $id
            ]);
            
            $_SESSION['mensaje'] = 'Examen actualizado correctamente';
            header("Location: ver.php?id=$id");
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
    <title>Editar Examen | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-flask me-2"></i> Editar Examen</h2>
                <a href="ver.php?id=<?= $id ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver
                </a>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tipo" class="form-label">Tipo de Examen *</label>
                                <input type="text" class="form-control" id="tipo" name="tipo" 
                                       value="<?= htmlspecialchars($examen['tipo']) ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="estado" class="form-label">Estado *</label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="pendiente" <?= $examen['estado'] == 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                    <option value="completado" <?= $examen['estado'] == 'completado' ? 'selected' : '' ?>>Completado</option>
                                    <option value="cancelado" <?= $examen['estado'] == 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="paciente_id" class="form-label">Paciente *</label>
                                <select class="form-select" id="paciente_id" name="paciente_id" required>
                                    <?php foreach ($pacientes as $paciente): ?>
                                    <option value="<?= $paciente['id'] ?>" <?= $examen['paciente_id'] == $paciente['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($paciente['nombre']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="doctor_id" class="form-label">Doctor *</label>
                                <select class="form-select" id="doctor_id" name="doctor_id" required>
                                    <?php foreach ($doctores as $doctor): ?>
                                    <option value="<?= $doctor['id'] ?>" <?= $examen['doctor_id'] == $doctor['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($doctor['nombre']) ?> (<?= ucfirst($doctor['especialidad']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="cita_id" class="form-label">Asociar a Cita (opcional)</label>
                                <select class="form-select" id="cita_id" name="cita_id">
                                    <option value="">No asociar a cita</option>
                                    <?php foreach ($citas as $cita): ?>
                                    <option value="<?= $cita['id'] ?>" <?= $examen['cita_id'] == $cita['id'] ? 'selected' : '' ?>>
                                        <?= date('d/m/Y', strtotime($cita['fecha'])) ?> - <?= htmlspecialchars($cita['paciente_nombre']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="archivo" class="form-label">Archivo Adjunto</label>
                                <input class="form-control" type="file" id="archivo" name="archivo">
                                <small class="text-muted">Actual: 
                                    <?= $examen['archivo'] ? htmlspecialchars($examen['archivo']) : 'Ninguno' ?>
                                </small>
                            </div>
                            
                            <div class="col-md-12 mb-3">
                                <label for="resultados" class="form-label">Resultados</label>
                                <textarea class="form-control" id="resultados" name="resultados" rows="5"><?= htmlspecialchars($examen['resultados']) ?></textarea>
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
</body>
</html>