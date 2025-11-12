<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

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
    WHERE c.estado = 'completada'
    ORDER BY c.fecha DESC
")->fetchAll();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tipo = filter_input(INPUT_POST, 'tipo', FILTER_SANITIZE_STRING);
    $paciente_id = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
    $doctor_id = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT);
    $cita_id = filter_input(INPUT_POST, 'cita_id', FILTER_VALIDATE_INT);
    $observaciones = filter_input(INPUT_POST, 'observaciones', FILTER_SANITIZE_STRING);
    
    // Validar archivo subido
    $archivo_nombre = null;
    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] == UPLOAD_ERR_OK) {
        $extension = pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION);
        $archivo_nombre = 'examen_' . time() . '.' . $extension;
        $destino = __DIR__ . '/../../uploads/examenes/' . $archivo_nombre;
        
        if (!move_uploaded_file($_FILES['archivo']['tmp_name'], $destino)) {
            $_SESSION['error'] = 'Error al subir el archivo';
        }
    }
    
    if (empty($tipo) || empty($paciente_id) || empty($doctor_id)) {
        $_SESSION['error'] = 'Tipo, paciente y doctor son requeridos';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO examenes 
                (tipo, paciente_id, doctor_id, cita_id, fecha_solicitud, estado, archivo, resultados) 
                VALUES (?, ?, ?, ?, NOW(), 'pendiente', ?, ?)
            ");
            $stmt->execute([
                $tipo, 
                $paciente_id, 
                $doctor_id, 
                $cita_id, 
                $archivo_nombre, 
                $observaciones
            ]);
            
            $_SESSION['mensaje'] = 'Examen solicitado correctamente';
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Error al solicitar el examen';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar Examen | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-flask me-2"></i> Solicitar Nuevo Examen</h2>
                <a href="index.php" class="btn btn-secondary">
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
                                <input type="text" class="form-control" id="tipo" name="tipo" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="paciente_id" class="form-label">Paciente *</label>
                                <select class="form-select" id="paciente_id" name="paciente_id" required>
                                    <option value="">Seleccionar Paciente</option>
                                    <?php foreach ($pacientes as $paciente): ?>
                                    <option value="<?= $paciente['id'] ?>" <?= isset($_POST['paciente_id']) && $_POST['paciente_id'] == $paciente['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($paciente['nombre']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="doctor_id" class="form-label">Doctor *</label>
                                <select class="form-select" id="doctor_id" name="doctor_id" required>
                                    <option value="">Seleccionar Doctor</option>
                                    <?php foreach ($doctores as $doctor): ?>
                                    <option value="<?= $doctor['id'] ?>" <?= isset($_POST['doctor_id']) && $_POST['doctor_id'] == $doctor['id'] ? 'selected' : '' ?>>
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
                                    <option value="<?= $cita['id'] ?>" <?= isset($_POST['cita_id']) && $_POST['cita_id'] == $cita['id'] ? 'selected' : '' ?>>
                                        <?= date('d/m/Y', strtotime($cita['fecha'])) ?> - <?= htmlspecialchars($cita['paciente_nombre']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-12 mb-3">
                                <label for="archivo" class="form-label">Archivo Adjunto (opcional)</label>
                                <input class="form-control" type="file" id="archivo" name="archivo">
                                <small class="text-muted">Formatos permitidos: PDF, JPG, PNG (Max. 5MB)</small>
                            </div>
                            
                            <div class="col-md-12 mb-3">
                                <label for="observaciones" class="form-label">Observaciones/Resultados (opcional)</label>
                                <textarea class="form-control" id="observaciones" name="observaciones" rows="3"><?= isset($_POST['observaciones']) ? htmlspecialchars($_POST['observaciones']) : '' ?></textarea>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-save me-1"></i> Solicitar Examen
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>