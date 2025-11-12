<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionDoctor();

$doctor_id = $_SESSION['doctor_id'];
$cita_id = $_GET['cita_id'] ?? null;

// Obtener pacientes para select
try {
    $stmt = $pdo->prepare("SELECT id, nombre FROM usuarios WHERE rol = 'paciente' ORDER BY nombre");
    $stmt->execute();
    $pacientes = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error al obtener pacientes: " . $e->getMessage());
}

// Obtener datos de la cita si existe
$cita = null;
if ($cita_id) {
    try {
        $stmt = $pdo->prepare("SELECT c.*, p.nombre as paciente, p.id as paciente_id
                              FROM citas c
                              JOIN usuarios p ON c.paciente_id = p.id
                              WHERE c.id = ? AND c.doctor_id = ?");
        $stmt->execute([$cita_id, $doctor_id]);
        $cita = $stmt->fetch();
    } catch (PDOException $e) {
        die("Error al obtener cita: " . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paciente_id = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
    $medicamentos = filter_input(INPUT_POST, 'medicamentos', FILTER_SANITIZE_STRING);
    $instrucciones = filter_input(INPUT_POST, 'instrucciones', FILTER_SANITIZE_STRING);
    
    if ($paciente_id && $medicamentos) {
        try {
            $pdo->beginTransaction();
            
            // Insertar receta
            $stmt = $pdo->prepare("INSERT INTO recetas 
                                  (cita_id, doctor_id, paciente_id, medicamentos, instrucciones, fecha)
                                  VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $cita_id ?: null,
                $doctor_id,
                $paciente_id,
                $medicamentos,
                $instrucciones
            ]);
            
            // Si viene de una cita, marcarla como completada
            if ($cita_id && $cita['estado'] === 'pendiente') {
                $stmt = $pdo->prepare("UPDATE citas SET estado = 'completada' WHERE id = ?");
                $stmt->execute([$cita_id]);
            }
            
            $pdo->commit();
            
            $_SESSION['success'] = "Receta creada correctamente";
            header("Location: historial.php");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Error al crear receta: " . $e->getMessage();
        }
    } else {
        $error = "Todos los campos requeridos deben ser completados";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nueva Receta | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-prescription me-2"></i> Nueva Receta Médica</h2>
        
        <div class="card mt-4">
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Paciente</label>
                        <?php if ($cita): ?>
                            <input type="hidden" name="paciente_id" value="<?= $cita['paciente_id'] ?>">
                            <input type="text" class="form-control" value="<?= htmlspecialchars($cita['paciente']) ?>" readonly>
                        <?php else: ?>
                            <select class="form-select" name="paciente_id" required>
                                <option value="">Seleccione un paciente</option>
                                <?php foreach ($pacientes as $paciente): ?>
                                    <option value="<?= $paciente['id'] ?>"><?= htmlspecialchars($paciente['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($cita): ?>
                    <div class="mb-3">
                        <label class="form-label">Motivo de Consulta</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($cita['motivo']) ?>" readonly>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Medicamentos *</label>
                        <textarea class="form-control" name="medicamentos" rows="6" required placeholder="Ejemplo:&#10;- Paracetamol 500mg: 1 tableta cada 8 horas por 5 días&#10;- Ibuprofeno 400mg: 1 tableta cada 12 horas por 3 días"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Instrucciones</label>
                        <textarea class="form-control" name="instrucciones" rows="6" placeholder="Indicaciones adicionales..."></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="<?= $cita_id ? '../agenda.php' : 'historial.php' ?>" class="btn btn-secondary me-md-2">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar Receta</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>