<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionDoctor();

$doctor_id = $_SESSION['doctor_id'];
$especialidad = $_SESSION['especialidad'];

// Tipos de exámenes disponibles por especialidad
$tipos_examenes = [
    'cardiologia' => [
        'Electrocardiograma',
        'Ecocardiograma',
        'Prueba de esfuerzo',
        'Holter de 24 horas',
        'Angiografía coronaria'
    ],
    'pediatria' => [
        'Hemograma completo',
        'Examen de orina',
        'Perfil lipídico infantil',
        'Prueba de alergias',
        'Radiografía de tórax'
    ],
    'oncologia' => [
        'Biopsia',
        'Tomografía computarizada',
        'Resonancia magnética',
        'Marcadores tumorales',
        'PET scan'
    ]
];

// Obtener pacientes para el select
$pacientes = $pdo->query("
    SELECT p.usuario_id as id, u.nombre 
    FROM pacientes p
    JOIN usuarios u ON p.usuario_id = u.id
    ORDER BY u.nombre
")->fetchAll();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $paciente_id = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
        $tipo = filter_input(INPUT_POST, 'tipo', FILTER_SANITIZE_STRING);
        $instrucciones = filter_input(INPUT_POST, 'instrucciones', FILTER_SANITIZE_STRING);
        $cita_id = filter_input(INPUT_POST, 'cita_id', FILTER_VALIDATE_INT) ?: null;

        if (!$paciente_id || empty($tipo)) {
            throw new Exception("Los campos obligatorios son requeridos");
        }

        // Validar que la cita pertenezca al doctor si fue seleccionada
        if ($cita_id) {
            $stmt = $pdo->prepare("SELECT id FROM citas WHERE id = ? AND doctor_id = ?");
            $stmt->execute([$cita_id, $doctor_id]);
            if (!$stmt->fetch()) {
                throw new Exception("La cita no es válida o no pertenece al doctor actual.");
            }
        }

        // Insertar examen
        $stmt = $pdo->prepare("
            INSERT INTO examenes (
                tipo,
                paciente_id,
                doctor_id,
                instrucciones,
                cita_id,
                estado
            ) VALUES (?, ?, ?, ?, ?, 'pendiente')
        ");

        $stmt->execute([
            $tipo,
            $paciente_id,
            $doctor_id,
            $instrucciones,
            $cita_id
        ]);

        $_SESSION['mensaje'] = 'Examen solicitado correctamente';
        header("Location: solicitar.php?success=1");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = 'Error al solicitar el examen: ' . $e->getMessage();
    }
}

// Obtener citas pendientes del doctor para selección
$citas_pendientes = $pdo->prepare("
    SELECT c.id, u.nombre as paciente, c.fecha, c.hora
    FROM citas c
    JOIN usuarios u ON c.paciente_id = u.id
    WHERE c.doctor_id = ? AND c.estado = 'pendiente' AND c.fecha >= CURDATE()
    ORDER BY c.fecha, c.hora
");
$citas_pendientes->execute([$doctor_id]);
$citas_pendientes = $citas_pendientes->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar Examen | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-group.required label:after {
            content: " *";
            color: red;
        }
        .card-section {
            margin-bottom: 2rem;
            border-left: 4px solid #17a2b8;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-flask me-2"></i> Solicitar Examen Médico</h2>
            <a href="../dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver al Panel
            </a>
        </div>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <div class="card card-section">
            <div class="card-header bg-info text-white">
                <i class="fas fa-file-medical me-2"></i> Datos del Examen
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-group required">
                                <label for="paciente_id" class="form-label">Paciente</label>
                                <select class="form-select" id="paciente_id" name="paciente_id" required>
                                    <option value="">Seleccionar paciente...</option>
                                    <?php foreach ($pacientes as $paciente): ?>
                                        <option value="<?= $paciente['id'] ?>" <?= isset($_POST['paciente_id']) && $_POST['paciente_id'] == $paciente['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($paciente['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group required">
                                <label for="tipo" class="form-label">Tipo de Examen</label>
                                <select class="form-select" id="tipo" name="tipo" required>
                                    <option value="">Seleccionar tipo...</option>
                                    <?php foreach ($tipos_examenes[$especialidad] as $tipo): ?>
                                        <option value="<?= htmlspecialchars($tipo) ?>" <?= isset($_POST['tipo']) && $_POST['tipo'] == $tipo ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($tipo) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="cita_id" class="form-label">Asociar a Cita (opcional)</label>
                                <select class="form-select" id="cita_id" name="cita_id">
                                    <option value="">No asociar a cita</option>
                                    <?php foreach ($citas_pendientes as $cita): ?>
                                        <option value="<?= $cita['id'] ?>" <?= isset($_POST['cita_id']) && $_POST['cita_id'] == $cita['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cita['paciente']) ?> - <?= date('d/m/Y', strtotime($cita['fecha'])) ?> <?= substr($cita['hora'], 0, 5) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Doctor</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['doctor_nombre']) ?>" readonly>
                                <small class="text-muted"><?= ucfirst($especialidad) ?></small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="instrucciones" class="form-label">Instrucciones Especiales</label>
                        <textarea class="form-control" id="instrucciones" name="instrucciones" rows="3"><?= isset($_POST['instrucciones']) ? htmlspecialchars($_POST['instrucciones']) : '' ?></textarea>
                        <small class="text-muted">Preparación requerida, horarios específicos, etc.</small>
                    </div>
                    
                    <div class="d-flex justify-content-end mt-3">
                        <button type="reset" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-eraser me-1"></i> Limpiar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-1"></i> Solicitar Examen
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i> Tipos de Exámenes Disponibles</h5>
            </div>
            <div class="card-body">
                <h6 class="text-primary"><?= ucfirst($especialidad) ?></h6>
                <ul>
                    <?php foreach ($tipos_examenes[$especialidad] as $tipo): ?>
                        <li><?= htmlspecialchars($tipo) ?></li>
                    <?php endforeach; ?>
                </ul>
                <small class="text-muted">Seleccione el tipo de examen más apropiado para el diagnóstico del paciente.</small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validación de formulario
        document.querySelector('form').addEventListener('submit', function(e) {
            const paciente = document.getElementById('paciente_id').value;
            const tipo = document.getElementById('tipo').value;
            
            if (!paciente || !tipo) {
                e.preventDefault();
                alert('Los campos obligatorios deben ser completados');
                return false;
            }
            return true;
        });
        
        // Actualizar select de citas al cambiar paciente
        document.getElementById('paciente_id').addEventListener('change', function() {
            const pacienteId = this.value;
            const citaSelect = document.getElementById('cita_id');
            
            // Si no hay paciente seleccionado, deshabilitar select de citas
            if (!pacienteId) {
                citaSelect.disabled = true;
                return;
            }
            
            // Habilitar select de citas
            citaSelect.disabled = false;
        });
    </script>
</body>
</html>