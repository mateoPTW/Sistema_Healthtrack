<?php
// Habilitar reporte de errores para desarrollo
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

// Verificar sesión de secretaría
if (!isset($_SESSION['secretaria_id'])) {
    $_SESSION['error'] = "Debe iniciar sesión primero";
    header("Location: login.php");
    exit;
}

// Validar ID de cita
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "ID de cita no válido";
    header("Location: citas.php");
    exit;
}

$cita_id = (int)$_GET['id'];

// Obtener datos de la cita con información completa
try {
    $sql = "SELECT c.*, 
            u_pac.nombre as paciente_nombre, 
            u_doc.nombre as doctor_nombre,
            d.especialidad
            FROM citas c
            JOIN usuarios u_pac ON c.paciente_id = u_pac.id
            JOIN usuarios u_doc ON c.doctor_id = u_doc.id
            JOIN doctores d ON u_doc.id = d.usuario_id
            WHERE c.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cita_id]);
    $cita = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cita) {
        $_SESSION['error'] = "Cita no encontrada";
        header("Location: citas.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Error al obtener cita: " . $e->getMessage());
    $_SESSION['error'] = "Error al cargar los datos de la cita";
    header("Location: citas.php");
    exit;
}

// Procesar actualización
$error = null;
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Validar campos requeridos
        $required = ['fecha', 'hora', 'motivo', 'estado'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("El campo $field es requerido");
            }
        }

        // Sanitizar inputs
        $fecha = filter_input(INPUT_POST, 'fecha', FILTER_SANITIZE_STRING);
        $hora = filter_input(INPUT_POST, 'hora', FILTER_SANITIZE_STRING);
        $motivo = filter_input(INPUT_POST, 'motivo', FILTER_SANITIZE_STRING);
        $estado = filter_input(INPUT_POST, 'estado', FILTER_SANITIZE_STRING);

        // Validar formato de hora
        if (!preg_match('/^\d{2}:\d{2}$/', $hora)) {
            throw new Exception("Formato de hora inválido. Use HH:MM");
        }
        $hora .= ':00'; // Añadir segundos para la base de datos

        // Validar estado permitido
        $estados_permitidos = ['pendiente', 'completada', 'cancelada'];
        if (!in_array($estado, $estados_permitidos)) {
            throw new Exception("Estado de cita no válido");
        }

        // Actualizar en base de datos
        $sql_update = "UPDATE citas SET 
                      fecha = ?, 
                      hora = ?, 
                      motivo = ?, 
                      estado = ?,
                      updated_at = NOW()
                      WHERE id = ?";
        
        $stmt = $pdo->prepare($sql_update);
        $stmt->execute([$fecha, $hora, $motivo, $estado, $cita_id]);

        $_SESSION['success'] = "Cita actualizada correctamente";
        header("Location: citas.php");
        exit;

    } catch (PDOException $e) {
        $error = "Error de base de datos: " . $e->getMessage();
        error_log("Error al actualizar cita: " . $e->getMessage());
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("Error de validación: " . $e->getMessage());
    }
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
        .card-edit {
            border-left: 4px solid #F781D8;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .required-field::after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>
    
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card card-edit">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fas fa-calendar-edit me-2"></i> Editar Cita #<?= $cita_id ?></h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                            <?php unset($_SESSION['error']); ?>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" id="citaForm">
                            <div class="mb-3">
                                <label for="paciente" class="form-label">Paciente</label>
                                <input type="text" class="form-control" id="paciente" 
                                       value="<?= htmlspecialchars($cita['paciente_nombre']) ?>" disabled>
                            </div>
                            
                            <div class="mb-3">
                                <label for="doctor" class="form-label">Doctor</label>
                                <input type="text" class="form-control" id="doctor" 
                                       value="<?= htmlspecialchars($cita['doctor_nombre']) ?>" disabled>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="fecha" class="form-label required-field">Fecha</label>
                                    <input type="date" class="form-control" id="fecha" name="fecha" 
                                           value="<?= htmlspecialchars($cita['fecha']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="hora" class="form-label required-field">Hora</label>
                                    <input type="time" class="form-control" id="hora" name="hora" 
                                           value="<?= htmlspecialchars(substr($cita['hora'], 0, 5)) ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="motivo" class="form-label required-field">Motivo</label>
                                <textarea class="form-control" id="motivo" name="motivo" rows="3" required><?= 
                                    htmlspecialchars($cita['motivo']) ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="estado" class="form-label required-field">Estado</label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="pendiente" <?= $cita['estado'] == 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                    <option value="completada" <?= $cita['estado'] == 'completada' ? 'selected' : '' ?>>Completada</option>
                                    <option value="cancelada" <?= $cita['estado'] == 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                                </select>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="citas.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Volver
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Guardar Cambios
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validación del formulario
        document.getElementById('citaForm').addEventListener('submit', function(e) {
            const fecha = document.getElementById('fecha').value;
            const hora = document.getElementById('hora').value;
            
            if (!fecha || !hora) {
                e.preventDefault();
                alert('Por favor complete todos los campos requeridos');
                return false;
            }
            
            // Validar fecha futura (opcional)
            const today = new Date().toISOString().split('T')[0];
            if (fecha < today) {
                if (!confirm('¿Está seguro de querer programar una cita en el pasado?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });
    </script>
</body>
</html>