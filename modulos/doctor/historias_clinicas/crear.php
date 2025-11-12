<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionDoctor();

$doctor_id = $_SESSION['doctor_id'];
$especialidad = $_SESSION['especialidad'];

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validar y sanitizar datos
        $paciente_id = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
        $motivo_consulta = filter_input(INPUT_POST, 'motivo_consulta', FILTER_SANITIZE_STRING);
        $historia_enfermedad = filter_input(INPUT_POST, 'historia_enfermedad', FILTER_SANITIZE_STRING);
        $antecedentes = filter_input(INPUT_POST, 'antecedentes', FILTER_SANITIZE_STRING);
        $examen_fisico = filter_input(INPUT_POST, 'examen_fisico', FILTER_SANITIZE_STRING);
        $diagnostico = filter_input(INPUT_POST, 'diagnostico', FILTER_SANITIZE_STRING);
        $tratamiento = filter_input(INPUT_POST, 'tratamiento', FILTER_SANITIZE_STRING);
        $observaciones = filter_input(INPUT_POST, 'observaciones', FILTER_SANITIZE_STRING);
        
        // Validaciones
        if (!$paciente_id || empty($motivo_consulta)) {
            throw new Exception("Los campos obligatorios son requeridos");
        }
        
        // Insertar historia clínica
        $stmt = $pdo->prepare("
            INSERT INTO historias_clinicas (
                paciente_id, 
                doctor_id, 
                especialidad,
                motivo_consulta, 
                historia_enfermedad, 
                antecedentes, 
                examen_fisico, 
                diagnostico, 
                tratamiento, 
                observaciones
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $paciente_id,
            $doctor_id,
            $especialidad,
            $motivo_consulta,
            $historia_enfermedad,
            $antecedentes,
            $examen_fisico,
            $diagnostico,
            $tratamiento,
            $observaciones
        ]);
        
        $_SESSION['mensaje'] = 'Historia clínica creada correctamente';
        header("Location: ver.php?id=" . $pdo->lastInsertId());
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error al crear la historia clínica: ' . $e->getMessage();
    }
}

// Obtener lista de pacientes para el select
$pacientes = $pdo->query("
    SELECT p.usuario_id as id, u.nombre 
    FROM pacientes p
    JOIN usuarios u ON p.usuario_id = u.id
    ORDER BY u.nombre
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Historia Clínica | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-group.required label:after {
            content: " *";
            color: red;
        }
        .card-section {
            margin-bottom: 2rem;
            border-left: 4px solid #dc3545;
        }
        .card-header {
            background-color: #f8f9fa;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-file-medical me-2"></i> Nueva Historia Clínica</h2>
            <a href="../dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver al Panel
            </a>
        </div>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="card card-section">
                <div class="card-header">
                    <i class="fas fa-user-injured me-2"></i> Datos del Paciente
                </div>
                <div class="card-body">
                    <div class="row">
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
                            <div class="form-group">
                                <label class="form-label">Doctor</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['doctor_nombre']) ?>" readonly>
                                <small class="text-muted"><?= ucfirst($especialidad) ?></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card card-section">
                <div class="card-header">
                    <i class="fas fa-notes-medical me-2"></i> Información Clínica
                </div>
                <div class="card-body">
                    <div class="form-group required">
                        <label for="motivo_consulta" class="form-label">Motivo de Consulta</label>
                        <textarea class="form-control" id="motivo_consulta" name="motivo_consulta" rows="2" required><?= isset($_POST['motivo_consulta']) ? htmlspecialchars($_POST['motivo_consulta']) : '' ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="historia_enfermedad" class="form-label">Historia de la Enfermedad Actual</label>
                        <textarea class="form-control" id="historia_enfermedad" name="historia_enfermedad" rows="3"><?= isset($_POST['historia_enfermedad']) ? htmlspecialchars($_POST['historia_enfermedad']) : '' ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="antecedentes" class="form-label">Antecedentes</label>
                        <textarea class="form-control" id="antecedentes" name="antecedentes" rows="3"><?= isset($_POST['antecedentes']) ? htmlspecialchars($_POST['antecedentes']) : '' ?></textarea>
                        <small class="text-muted">Personales, familiares, alergias, etc.</small>
                    </div>
                </div>
            </div>
            
            <div class="card card-section">
                <div class="card-header">
                    <i class="fas fa-stethoscope me-2"></i> Examen Físico
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="examen_fisico" class="form-label">Hallazgos</label>
                        <textarea class="form-control" id="examen_fisico" name="examen_fisico" rows="3"><?= isset($_POST['examen_fisico']) ? htmlspecialchars($_POST['examen_fisico']) : '' ?></textarea>
                        <small class="text-muted">Signos vitales, examen físico segmentario, etc.</small>
                    </div>
                </div>
            </div>
            
            <div class="card card-section">
                <div class="card-header">
                    <i class="fas fa-diagnoses me-2"></i> Diagnóstico y Tratamiento
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="diagnostico" class="form-label">Diagnóstico</label>
                        <textarea class="form-control" id="diagnostico" name="diagnostico" rows="3"><?= isset($_POST['diagnostico']) ? htmlspecialchars($_POST['diagnostico']) : '' ?></textarea>
                        <small class="text-muted">Diagnóstico principal y diagnósticos diferenciales si aplica</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="tratamiento" class="form-label">Tratamiento</label>
                        <textarea class="form-control" id="tratamiento" name="tratamiento" rows="3"><?= isset($_POST['tratamiento']) ? htmlspecialchars($_POST['tratamiento']) : '' ?></textarea>
                        <small class="text-muted">Medicamentos, dosis, frecuencia, duración, recomendaciones</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="observaciones" class="form-label">Observaciones</label>
                        <textarea class="form-control" id="observaciones" name="observaciones" rows="2"><?= isset($_POST['observaciones']) ? htmlspecialchars($_POST['observaciones']) : '' ?></textarea>
                        <small class="text-muted">Interconsultas, seguimiento requerido, etc.</small>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-end mt-3">
                <button type="reset" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-eraser me-1"></i> Limpiar
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i> Guardar Historia Clínica
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validación de formulario
        document.querySelector('form').addEventListener('submit', function(e) {
            const paciente = document.getElementById('paciente_id').value;
            const motivo = document.getElementById('motivo_consulta').value.trim();
            
            if (!paciente || !motivo) {
                e.preventDefault();
                alert('Los campos obligatorios deben ser completados');
                return false;
            }
            return true;
        });
    </script>
</body>
</html>