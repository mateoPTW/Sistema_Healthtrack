<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

// Verificar si se proporcionó un ID de paciente
$paciente_id = null;
if (isset($_GET['paciente_id'])) {
    $paciente_id = filter_input(INPUT_GET, 'paciente_id', FILTER_VALIDATE_INT);
}

// Obtener lista de doctores
$doctores = $pdo->query("
    SELECT d.usuario_id, u.nombre, d.especialidad 
    FROM doctores d
    JOIN usuarios u ON d.usuario_id = u.id
    ORDER BY u.nombre
")->fetchAll();

// Obtener información del paciente si se especificó
$paciente = null;
if ($paciente_id) {
    $stmt = $pdo->prepare("SELECT id, nombre FROM usuarios WHERE id = ? AND rol = 'paciente'");
    $stmt->execute([$paciente_id]);
    $paciente = $stmt->fetch();
}

// Procesar formulario de agregar cita
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validar y sanitizar datos
        $paciente_id = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
        $doctor_id = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT);
        $fecha = filter_input(INPUT_POST, 'fecha', FILTER_SANITIZE_STRING);
        $hora = filter_input(INPUT_POST, 'hora', FILTER_SANITIZE_STRING);
        $motivo = filter_input(INPUT_POST, 'motivo', FILTER_SANITIZE_STRING);
        
        // Validaciones adicionales
        if (!$paciente_id || !$doctor_id || !$fecha || !$hora) {
            throw new Exception("Todos los campos obligatorios deben ser completados");
        }
        
        // Convertir fecha y hora a formato MySQL
        $fecha_mysql = date('Y-m-d', strtotime($fecha));
        $hora_mysql = date('H:i:s', strtotime($hora));
        
        // Verificar disponibilidad del doctor
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM citas 
            WHERE doctor_id = ? 
            AND fecha = ? 
            AND hora = ?
        ");
        $stmt->execute([$doctor_id, $fecha_mysql, $hora_mysql]);
        
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("El doctor ya tiene una cita programada para esa fecha y hora");
        }
        
        // Insertar cita
        $stmt = $pdo->prepare("
            INSERT INTO citas (paciente_id, doctor_id, fecha, hora, motivo, estado)
            VALUES (?, ?, ?, ?, ?, 'pendiente')
        ");
        $stmt->execute([$paciente_id, $doctor_id, $fecha_mysql, $hora_mysql, $motivo]);
        
        $_SESSION['mensaje'] = 'Cita agregada correctamente';
        header("Location: index.php");
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error al agregar la cita: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Cita | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-plus me-2"></i> Agregar Nueva Cita</h2>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver
                </a>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Datos de la Cita</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="paciente_id" class="form-label">Paciente</label>
                                <?php if ($paciente): ?>
                                    <input type="hidden" name="paciente_id" value="<?= $paciente['id'] ?>">
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($paciente['nombre']) ?>" readonly>
                                <?php else: ?>
                                    <select class="form-select" id="paciente_id" name="paciente_id" required>
                                        <option value="">Seleccionar paciente...</option>
                                        <?php 
                                        $pacientes = $pdo->query("
                                            SELECT p.usuario_id, u.nombre 
                                            FROM pacientes p
                                            JOIN usuarios u ON p.usuario_id = u.id
                                            ORDER BY u.nombre
                                        ")->fetchAll();
                                        
                                        foreach ($pacientes as $p): ?>
                                            <option value="<?= $p['usuario_id'] ?>" <?= ($paciente_id == $p['usuario_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($p['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label for="doctor_id" class="form-label">Doctor</label>
                                <select class="form-select" id="doctor_id" name="doctor_id" required>
                                    <option value="">Seleccionar doctor...</option>
                                    <?php foreach ($doctores as $doctor): ?>
                                        <option value="<?= $doctor['usuario_id'] ?>" <?= (isset($_POST['doctor_id']) && $_POST['doctor_id'] == $doctor['usuario_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($doctor['nombre']) ?> (<?= ucfirst($doctor['especialidad']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="fecha" class="form-label">Fecha</label>
                                <input type="date" class="form-control" id="fecha" name="fecha" 
                                       value="<?= isset($_POST['fecha']) ? htmlspecialchars($_POST['fecha']) : '' ?>" 
                                       min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="hora" class="form-label">Hora</label>
                                <select class="form-select" id="hora" name="hora" required>
                                    <option value="">Seleccionar hora...</option>
                                    <?php 
                                    // Generar opciones de hora cada 30 minutos desde las 8:00 hasta las 18:00
                                    for ($h = 8; $h <= 18; $h++): 
                                        for ($m = 0; $m < 60; $m += 30): 
                                            $hora_str = sprintf("%02d:%02d", $h, $m);
                                            $selected = (isset($_POST['hora']) && $_POST['hora'] == $hora_str) ? 'selected' : '';
                                    ?>
                                        <option value="<?= $hora_str ?>" <?= $selected ?>>
                                            <?= $hora_str ?>
                                        </option>
                                    <?php endfor; endfor; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="motivo" class="form-label">Motivo de la consulta</label>
                            <textarea class="form-control" id="motivo" name="motivo" rows="3"><?= isset($_POST['motivo']) ? htmlspecialchars($_POST['motivo']) : '' ?></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-end">
                            <button type="reset" class="btn btn-outline-secondary me-2">Limpiar</button>
                            <button type="submit" class="btn btn-danger">Agendar Cita</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Configuración de Flatpickr para la fecha
        flatpickr("#fecha", {
            dateFormat: "Y-m-d",
            minDate: "today",
            locale: "es"
        });
        
        // Validación de formulario
        document.querySelector('form').addEventListener('submit', function(e) {
            const fecha = document.getElementById('fecha').value;
            const hoy = new Date().toISOString().split('T')[0];
            
            if (fecha < hoy) {
                e.preventDefault();
                alert('No se pueden agendar citas en fechas pasadas');
                return false;
            }
            return true;
        });
    </script>
</body>
</html>