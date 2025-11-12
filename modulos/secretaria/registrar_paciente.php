<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
verificarSesionSecretaria();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $dni = filter_input(INPUT_POST, 'dni', FILTER_SANITIZE_STRING);
    $telefono = filter_input(INPUT_POST, 'telefono', FILTER_SANITIZE_STRING);
    $direccion = filter_input(INPUT_POST, 'direccion', FILTER_SANITIZE_STRING);
    $fecha_nacimiento = $_POST['fecha_nacimiento']; // No se filtra porque es una fecha
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();
        
        // 1. Registrar en tabla usuarios
        $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, 'paciente')");
        $stmt->execute([$nombre, $email, $password]);
        $usuario_id = $pdo->lastInsertId();
        
        // 2. Registrar en tabla pacientes con todos los campos
        $stmt = $pdo->prepare("INSERT INTO pacientes 
                             (usuario_id, dni, telefono, direccion, fecha_nacimiento) 
                             VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $usuario_id, 
            $dni, 
            $telefono, 
            $direccion, 
            $fecha_nacimiento ?: null  // Si no se proporciona fecha, se guarda como NULL
        ]);
        
        $pdo->commit();
        $success = "Paciente registrado exitosamente";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Error al registrar: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Paciente | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-user-plus me-2"></i> Registrar Nuevo Paciente</h2>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" class="mt-4">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nombre Completo*</label>
                    <input type="text" class="form-control" name="nombre" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email*</label>
                    <input type="email" class="form-control" name="email" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">DNI*</label>
                    <input type="text" class="form-control" name="dni" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Teléfono*</label>
                    <input type="tel" class="form-control" name="telefono" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Fecha de Nacimiento</label>
                    <input type="date" class="form-control" name="fecha_nacimiento" id="fecha_nacimiento">
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Dirección*</label>
                <input type="text" class="form-control" name="direccion" required>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Contraseña*</label>
                    <input type="password" class="form-control" name="password" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Confirmar Contraseña*</label>
                    <input type="password" class="form-control" name="confirm_password" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i> Registrar Paciente
            </button>
                <a href="dashboard.php" class="btn btn-secondary ms-2">
                    <i class="fas fa-arrow-left me-1"></i> Volver al menu
                </a>

        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    <script>
        // Configuración del datepicker
        flatpickr("#fecha_nacimiento", {
            dateFormat: "Y-m-d",
            maxDate: new Date(),
            locale: "es"
        });
    </script>
</body>
</html>