<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['error'] = 'ID de doctor no válido';
    header("Location: index.php");
    exit;
}

// Obtener información del doctor
$stmt = $pdo->prepare("
    SELECT d.*, u.nombre, u.email 
    FROM doctores d
    JOIN usuarios u ON d.usuario_id = u.id
    WHERE d.id = ?
");
$stmt->execute([$id]);
$doctor = $stmt->fetch();

if (!$doctor) {
    $_SESSION['error'] = 'Doctor no encontrado';
    header("Location: index.php");
    exit;
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $especialidad = filter_input(INPUT_POST, 'especialidad', FILTER_SANITIZE_STRING);
    $licencia = filter_input(INPUT_POST, 'licencia', FILTER_SANITIZE_STRING);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validaciones
    if (empty($nombre) || empty($email) || empty($especialidad) || empty($licencia)) {
        $_SESSION['error'] = 'Los campos obligatorios son requeridos';
    } elseif (!empty($password) && $password !== $confirm_password) {
        $_SESSION['error'] = 'Las contraseñas no coinciden';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Actualizar usuario
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, password = ? WHERE id = ?");
                $stmt->execute([$nombre, $email, $hashed_password, $doctor['usuario_id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?");
                $stmt->execute([$nombre, $email, $doctor['usuario_id']]);
            }
            
            // Actualizar doctor
            $stmt = $pdo->prepare("UPDATE doctores SET especialidad = ?, licencia = ? WHERE id = ?");
            $stmt->execute([$especialidad, $licencia, $id]);
            
            $pdo->commit();
            $_SESSION['mensaje'] = 'Doctor actualizado correctamente';
            header("Location: ver.php?id=$id");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() == 23000) {
                $_SESSION['error'] = 'El email ya está registrado';
            } else {
                $_SESSION['error'] = 'Error al actualizar el doctor: ' . $e->getMessage();
            }
        }
    }
    
    // Rellenar datos del formulario en caso de error
    $doctor = [
        'nombre' => $nombre,
        'email' => $email,
        'especialidad' => $especialidad,
        'licencia' => $licencia
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Doctor | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-group.required label:after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-user-md me-2"></i> Editar Doctor</h2>
                <a href="ver.php?id=<?= $id ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver
                </a>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3 form-group required">
                                <label for="nombre" class="form-label">Nombre Completo</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?= htmlspecialchars($doctor['nombre']) ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3 form-group required">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?= htmlspecialchars($doctor['email']) ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3 form-group required">
                                <label for="especialidad" class="form-label">Especialidad</label>
                                <select class="form-select" id="especialidad" name="especialidad" required>
                                    <option value="cardiologia" <?= $doctor['especialidad'] == 'cardiologia' ? 'selected' : '' ?>>Cardiología</option>
                                    <option value="pediatria" <?= $doctor['especialidad'] == 'pediatria' ? 'selected' : '' ?>>Pediatría</option>
                                    <option value="oncologia" <?= $doctor['especialidad'] == 'oncologia' ? 'selected' : '' ?>>Oncología</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3 form-group required">
                                <label for="licencia" class="form-label">Número de Licencia</label>
                                <input type="text" class="form-control" id="licencia" name="licencia" 
                                       value="<?= htmlspecialchars($doctor['licencia']) ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Nueva Contraseña</label>
                                <input type="password" class="form-control" id="password" name="password">
                                <small class="text-muted">Dejar en blanco para mantener la actual</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirmar Contraseña</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-save me-1"></i> Guardar Cambios
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>