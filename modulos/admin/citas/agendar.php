<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

// Obtener lista de doctores
$doctores = $pdo->query("
    SELECT d.usuario_id, u.nombre, d.especialidad 
    FROM doctores d
    JOIN usuarios u ON d.usuario_id = u.id
    ORDER BY u.nombre
")->fetchAll();

// Obtener lista de pacientes
$pacientes = $pdo->query("
    SELECT p.usuario_id, u.nombre 
    FROM pacientes p
    JOIN usuarios u ON p.usuario_id = u.id
    ORDER BY u.nombre
")->fetchAll();

// Procesar formulario de agendar cita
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
        
        // Verificar disponibilidad del paciente
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM citas 
            WHERE paciente_id = ? 
            AND fecha = ? 
            AND hora = ?
        ");
        $stmt->execute([$paciente_id, $fecha_mysql, $hora_mysql]);
        
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("El paciente ya tiene una cita programada para esa fecha y hora");
        }
        
        // Insertar cita
        $stmt = $pdo->prepare("
            INSERT INTO citas (paciente_id, doctor_id, fecha, hora, motivo, estado)
            VALUES (?, ?, ?, ?, ?, 'pendiente')
        ");
        $stmt->execute([$paciente_id, $doctor_id, $fecha_mysql, $hora_mysql, $motivo]);
        
        $_SESSION['mensaje'] = 'Cita agendada correctamente';
        header("Location: index.php");
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error al agendar la cita: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Cita | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .form-group.required label:after {
            content: " *";
            color: red;
        }
        .doctor-card {
            cursor: pointer;
            transition: all 0.3s;
        }
        .doctor-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .doctor-card.selected {
            border: 2px solid #dc3545;
            background-color: #fff5f5;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-plus me-2"></i> Agendar Nueva Cita</h2>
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
                    <form method="POST" id="citaForm">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="form-group required">
                                    <label for="paciente_id" class="form-label">Paciente</label>
                                    <select class="form-select" id="paciente_id" name="paciente_id" required>
                                        <option value="">Seleccionar paciente...</option>
                                        <?php foreach ($pacientes as $paciente): ?>
                                            <option value="<?= $paciente['usuario_id'] ?>" <?= (isset($_POST['paciente_id']) && $_POST['paciente_id'] == $paciente['usuario_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($paciente['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group required">
                                    <label class="form-label">Doctor</label>
                                    <input type="hidden" id="doctor_id" name="doctor_id" required>
                                    <div id="doctorAlert" class="alert alert-info mb-0" style="display: none;">
                                        Por favor seleccione un doctor
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Selección de doctores -->
                        <div class="row mb-4" id="doctoresContainer">
                            <?php foreach ($doctores as $doctor): ?>
                            <div class="col-md-4 mb-3">
                                <div class="card doctor-card" data-doctor-id="<?= $doctor['usuario_id'] ?>">
                                    <div class="card-body text-center">
                                        <h5 class="card-title"><?= htmlspecialchars($doctor['nombre']) ?></h5>
                                        <p class="card-text text-muted"><?= ucfirst($doctor['especialidad']) ?></p>
                                        <div class="doctor-selected" style="display: none;">
                                            <i class="fas fa-check-circle text-danger"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="form-group required">
                                    <label for="fecha" class="form-label">Fecha</label>
                                    <input type="date" class="form-control" id="fecha" name="fecha" 
                                           value="<?= isset($_POST['fecha']) ? htmlspecialchars($_POST['fecha']) : '' ?>" 
                                           min="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group required">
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
                        </div>
                        
                        <div class="mb-4">
                            <div class="form-group">
                                <label for="motivo" class="form-label">Motivo de la consulta</label>
                                <textarea class="form-control" id="motivo" name="motivo" rows="3"><?= isset($_POST['motivo']) ? htmlspecialchars($_POST['motivo']) : '' ?></textarea>
                            </div>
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
        
        // Selección de doctor con tarjetas
        const doctorCards = document.querySelectorAll('.doctor-card');
        const doctorIdInput = document.getElementById('doctor_id');
        const doctorAlert = document.getElementById('doctorAlert');
        const citaForm = document.getElementById('citaForm');
        
        let selectedDoctor = null;
        
        doctorCards.forEach(card => {
            card.addEventListener('click', function() {
                // Remover selección anterior
                if (selectedDoctor) {
                    selectedDoctor.classList.remove('selected');
                    selectedDoctor.querySelector('.doctor-selected').style.display = 'none';
                }
                
                // Establecer nueva selección
                selectedDoctor = this;
                const doctorId = this.getAttribute('data-doctor-id');
                doctorIdInput.value = doctorId;
                
                // Estilos visuales
                this.classList.add('selected');
                this.querySelector('.doctor-selected').style.display = 'block';
                doctorAlert.style.display = 'none';
            });
        });
        
        // Validación de formulario
        citaForm.addEventListener('submit', function(e) {
            const fecha = document.getElementById('fecha').value;
            const hoy = new Date().toISOString().split('T')[0];
            
            if (fecha < hoy) {
                e.preventDefault();
                alert('No se pueden agendar citas en fechas pasadas');
                return false;
            }
            
            if (!doctorIdInput.value) {
                e.preventDefault();
                doctorAlert.style.display = 'block';
                doctorAlert.scrollIntoView({ behavior: 'smooth' });
                return false;
            }
            
            return true;
        });
        
        // Si hay un doctor seleccionado previamente (por error en el formulario)
        <?php if (isset($_POST['doctor_id'])): ?>
            const doctorId = <?= json_encode($_POST['doctor_id']) ?>;
            const card = document.querySelector(`.doctor-card[data-doctor-id="${doctorId}"]`);
            if (card) {
                card.click(); // Simular click para seleccionar
            }
        <?php endif; ?>
    </script>
</body>
</html>