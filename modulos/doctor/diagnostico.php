<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
verificarSesionDoctor();

$cita_id = $_GET['cita_id'] ?? null;
$doctor_id = $_SESSION['doctor_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cita_id) {
    $diagnostico = filter_input(INPUT_POST, 'diagnostico', FILTER_SANITIZE_STRING);
    $tratamiento = filter_input(INPUT_POST, 'tratamiento', FILTER_SANITIZE_STRING);
    $receta = filter_input(INPUT_POST, 'receta', FILTER_SANITIZE_STRING);
    
    try {
        $pdo->beginTransaction();

        // Actualizar cita
        $stmt = $pdo->prepare("UPDATE citas SET 
                              diagnostico = ?, 
                              tratamiento = ?,
                              estado = 'completada'
                              WHERE id = ? AND doctor_id = ?");
        $stmt->execute([$diagnostico, $tratamiento, $cita_id, $doctor_id]);

        // Si hay receta, obtener paciente_id y guardar receta
        if (!empty($receta)) {
            $stmt = $pdo->prepare("SELECT paciente_id FROM citas WHERE id = ?");
            $stmt->execute([$cita_id]);
            $paciente_id = $stmt->fetchColumn();

            $stmt = $pdo->prepare("INSERT INTO recetas 
                                  (cita_id, doctor_id, paciente_id, medicamentos, instrucciones, fecha)
                                  VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$cita_id, $doctor_id, $paciente_id, $receta, $tratamiento]);
        }

        $pdo->commit();
        $success = "Diagnóstico registrado correctamente";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Error al guardar: " . $e->getMessage();
    }
}

// Obtener datos de la cita
$stmt = $pdo->prepare("SELECT c.*, p.nombre as paciente, p.id as paciente_id 
                      FROM citas c
                      JOIN usuarios p ON c.paciente_id = p.id
                      WHERE c.id = ? AND c.doctor_id = ?");
$stmt->execute([$cita_id, $doctor_id]);
$cita = $stmt->fetch();

if (!$cita) {
    header("Location: agenda.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Diagnóstico | <?= ucfirst($_SESSION['especialidad']) ?> | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.ckeditor.com/4.16.2/standard/ckeditor.js"></script>
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-notes-medical me-2"></i> Registro de Diagnóstico</h2>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5>Paciente: <?= htmlspecialchars($cita['paciente']) ?></h5>
                <p>Cita: <?= date('d/m/Y', strtotime($cita['fecha'])) ?> a las <?= substr($cita['hora'], 0, 5) ?></p>
                <p>Motivo: <?= htmlspecialchars($cita['motivo']) ?></p>
            </div>
            <div class="card-body">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Diagnóstico</label>
                        <textarea class="form-control" name="diagnostico" rows="4" required><?= 
                            htmlspecialchars($cita['diagnostico'] ?? '') 
                        ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Tratamiento/Indicaciones</label>
                        <textarea class="form-control" name="tratamiento" rows="4" required><?= 
                            htmlspecialchars($cita['tratamiento'] ?? '') 
                        ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Receta Médica (opcional)</label>
                        <textarea class="form-control" name="receta" rows="4" id="editor"><?= 
                            htmlspecialchars($cita['receta'] ?? '') 
                        ?></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="agenda.php" class="btn btn-secondary me-md-2">Volver</a>
                        <button type="submit" class="btn btn-primary">Guardar Diagnóstico</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        CKEDITOR.replace('editor');
    </script>
</body>
</html>
