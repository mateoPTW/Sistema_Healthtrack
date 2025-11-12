<?php
    require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
adminVerificarSesion();

$titulo = "Agregar Nueva Secretaria";
$secretaria = ['id' => '', 'nombre' => '', 'email' => ''];
$editar = false;

// Si estamos editando
if (isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ? AND rol = 'secretaria'");
        $stmt->execute([$id]);
        $secretaria = $stmt->fetch();
        
        if ($secretaria) {
            $titulo = "Editar Secretaria";
            $editar = true;
        } else {
            $_SESSION['error'] = 'Secretaria no encontrada';
            header("Location: index.php");
            exit;
        }
    }
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validaciones
    if (empty($nombre) || empty($email)) {
        $_SESSION['error'] = 'Nombre y email son requeridos';
    } elseif (!$editar && empty($password)) {
        $_SESSION['error'] = 'La contraseña es requerida';
    } elseif (!$editar && $password !== $confirm_password) {
        $_SESSION['error'] = 'Las contraseñas no coinciden';
    } else {
        try {
            $pdo->beginTransaction();
            
            if ($editar) {
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, password = ? WHERE id = ?");
                    $stmt->execute([$nombre, $email, $hashed_password, $secretaria['id']]);
                } else {
                    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?");
                    $stmt->execute([$nombre, $email, $secretaria['id']]);
                }
                $_SESSION['mensaje'] = 'Secretaria actualizada correctamente';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, 'secretaria')");
                $stmt->execute([$nombre, $email, $hashed_password]);
                $_SESSION['mensaje'] = 'Secretaria agregada correctamente';
            }
            
            $pdo->commit();
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() == 23000) {
                $_SESSION['error'] = 'El email ya está registrado';
            } else {
                $_SESSION['error'] = 'Error al guardar la secretaria';
            }
        }
    }
    
    // Rellenar datos del formulario en caso de error
    $secretaria = [
        'nombre' => $nombre,
        'email' => $email
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-user-shield me-2"></i> <?= $titulo ?></h2>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre Completo</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" 
                                   value="<?= htmlspecialchars($secretaria['nombre']) ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= htmlspecialchars($secretaria['email']) ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label"><?= $editar ? 'Nueva ' : '' ?>Contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   <?= $editar ? '' : 'required' ?>>
                            <?php if ($editar): ?>
                                <small class="text-muted">Dejar en blanco para no cambiar</small>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (!$editar): ?>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirmar Contraseña</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        <?php endif; ?>
                        
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-save me-1"></i> Guardar
                        </button>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Cancelar
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>