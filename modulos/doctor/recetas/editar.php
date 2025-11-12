<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionDoctor();

$receta_id = $_GET['id'] ?? null;
$doctor_id = $_SESSION['doctor_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $receta_id) {
    $medicamentos = filter_input(INPUT_POST, 'medicamentos', FILTER_SANITIZE_STRING);
    $instrucciones = filter_input(INPUT_POST, 'instrucciones', FILTER_SANITIZE_STRING);
    
    try {
        $stmt = $pdo->prepare("UPDATE recetas SET 
                              medicamentos = ?, 
                              instrucciones = ?
                              WHERE id = ? AND doctor_id = ?");
        $stmt->execute([$medicamentos, $instrucciones, $receta_id, $doctor_id]);
        
        $_SESSION['success'] = "Receta actualizada correctamente";
        header("Location: historial.php");
        exit;
    } catch (PDOException $e) {
        $error = "Error al actualizar receta: " . $e->getMessage();
    }
}

// Obtener datos de la receta
try {
    $stmt = $pdo->prepare("SELECT r.*, p.nombre as paciente, c.fecha as fecha_cita, c.motivo
                          FROM recetas r
                          JOIN usuarios p ON r.paciente_id = p.id
                          LEFT JOIN citas c ON r.cita_id = c.id
                          WHERE r.id = ? AND r.doctor_id = ?");
    $stmt->execute([$receta_id, $doctor_id]);
    $receta = $stmt->fetch();

    if (!$receta) {
        header("Location: historial.php");
        exit;
    }
} catch (PDOException $e) {
    die("Error al obtener receta: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Receta | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-edit me-2"></i> Editar Receta Médica</h2>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5>Receta #<?= $receta['id'] ?></h5>
                <p>Paciente: <?= htmlspecialchars($receta['paciente']) ?></p>
                <?php if ($receta['cita_id']): ?>
                <p>Fecha de consulta: <?= date('d/m/Y', strtotime($receta['fecha_cita'])) ?></p>
                <p>Motivo: <?= htmlspecialchars($receta['motivo']) ?></p>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Medicamentos</label>
                        <textarea class="form-control" name="medicamentos" rows="6" required><?= 
                            htmlspecialchars($receta['medicamentos']) 
                        ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Instrucciones</label>
                        <textarea class="form-control" name="instrucciones" rows="6"><?= 
                            htmlspecialchars($receta['instrucciones']) 
                        ?></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="historial.php" class="btn btn-secondary me-md-2">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>