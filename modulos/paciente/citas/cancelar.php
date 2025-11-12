<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionPaciente();

// Verificar que se haya proporcionado un ID de cita
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "No se especificó la cita a cancelar";
    header('Location: /historial.php');
    exit();
}

$paciente_id = $_SESSION['paciente_id'];
$cita_id = $_GET['id'];

// Verificar que la cita pertenece al paciente y está pendiente
$stmt = $pdo->prepare("SELECT id FROM citas WHERE id = ? AND paciente_id = ? AND estado = 'pendiente'");
$stmt->execute([$cita_id, $paciente_id]);
$cita = $stmt->fetch();

if (!$cita) {
    $_SESSION['error'] = "La cita no existe o no se puede cancelar";
    header('Location: /historial.php');
    exit();
}

// Procesar cancelación si se confirmó
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("UPDATE citas SET estado = 'cancelada' WHERE id = ?");
        $stmt->execute([$cita_id]);
        
        $_SESSION['success'] = "Cita cancelada correctamente";
        header('Location: historial.php'); // Corregida esta ruta
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error al cancelar la cita: " . $e->getMessage();
        header("Location: cancelar.php?id=$cita_id");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cancelar Cita | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card border-warning">
                    <div class="card-header bg-warning text-white">
                        <h4><i class="fas fa-calendar-times me-2"></i> Cancelar Cita</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger">
                                <?= $_SESSION['error'] ?>
                                <?php unset($_SESSION['error']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="alert alert-warning">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i> ¿Estás seguro que deseas cancelar esta cita?</h5>
                            <p class="mb-0">Esta acción no se puede deshacer. Si necesitas reagendar, deberás solicitar una nueva cita.</p>
                        </div>
                        
                        <form method="POST">
                            <div class="d-flex justify-content-between mt-4">
                                <a href="historial.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Volver al Historial
                                </a>
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-times me-1"></i> Confirmar Cancelación
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>