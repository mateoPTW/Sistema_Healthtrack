<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionPaciente();

$error = '';
$success = '';

// Procesar actualización de datos básicos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['actualizar_datos'])) {
        try {
            $pdo->beginTransaction();
            
            // Actualizar tabla usuarios
            $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?");
            $stmt->execute([
                filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_STRING),
                filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL),
                $_SESSION['paciente_id']
            ]);
            
            // Actualizar tabla pacientes
            $stmt = $pdo->prepare("UPDATE pacientes SET telefono = ?, direccion = ?, fecha_nacimiento = ? WHERE usuario_id = ?");
            $stmt->execute([
                filter_input(INPUT_POST, 'telefono', FILTER_SANITIZE_STRING),
                filter_input(INPUT_POST, 'direccion', FILTER_SANITIZE_STRING),
                $_POST['fecha_nacimiento'],
                $_SESSION['paciente_id']
            ]);
            
            $pdo->commit();
            $_SESSION['paciente_nombre'] = $_POST['nombre'];
            $success = "Datos actualizados correctamente";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Error al actualizar datos: " . $e->getMessage();
        }
    }
    
    // Procesar cambio de contraseña
    if (isset($_POST['cambiar_password'])) {
        $actual = $_POST['password_actual'];
        $nueva = $_POST['password_nueva'];
        $confirmar = $_POST['password_confirmar'];
        
        if ($nueva !== $confirmar) {
            $error = "Las contraseñas nuevas no coinciden";
        } else {
            try {
                // Verificar contraseña actual
                $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE id = ?");
                $stmt->execute([$_SESSION['paciente_id']]);
                $usuario = $stmt->fetch();
                
                if ($usuario && password_verify($actual, $usuario['password'])) {
                    $nuevaHash = password_hash($nueva, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?")
                        ->execute([$nuevaHash, $_SESSION['paciente_id']]);
                    $success = "Contraseña cambiada exitosamente";
                } else {
                    $error = "La contraseña actual es incorrecta";
                }
            } catch (PDOException $e) {
                $error = "Error al cambiar contraseña: " . $e->getMessage();
            }
        }
    }
}

// Obtener datos actuales (CORRECCIÓN APLICADA AQUÍ)
$stmt = $pdo->prepare("SELECT u.nombre, u.email, p.telefono, p.direccion, p.fecha_nacimiento
                      FROM usuarios u JOIN pacientes p ON u.id = p.usuario_id
                      WHERE u.id = ?");
$stmt->execute([$_SESSION['paciente_id']]);
$datos = $stmt->fetch();

if (!$datos) {
    $error = "No se encontraron datos del paciente";
    $datos = []; // Para evitar errores en la vista
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Perfil | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-user-edit me-2"></i> Editar Perfil</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <ul class="nav nav-tabs mt-4" id="perfilTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="datos-tab" data-bs-toggle="tab" 
                        data-bs-target="#datos" type="button">Datos Personales</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="password-tab" data-bs-toggle="tab" 
                        data-bs-target="#password" type="button">Cambiar Contraseña</button>
            </li>
        </ul>
        
        <div class="tab-content p-3 border border-top-0 rounded-bottom" id="perfilTabsContent">
            <!-- Pestaña Datos Personales -->
            <div class="tab-pane fade show active" id="datos" role="tabpanel">
                <form method="POST">
                    <input type="hidden" name="actualizar_datos" value="1">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" name="nombre" class="form-control" 
                                   value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= htmlspecialchars($datos['email'] ?? '') ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" name="telefono" class="form-control" 
                                   value="<?= htmlspecialchars($datos['telefono'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fecha de Nacimiento</label>
                            <input type="date" name="fecha_nacimiento" class="form-control" 
                                   value="<?= htmlspecialchars($datos['fecha_nacimiento'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Dirección</label>
                            <input type="text" name="direccion" class="form-control" 
                                   value="<?= htmlspecialchars($datos['direccion'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Guardar Cambios
                    </button>
                </form>
            </div>
            
            <!-- Pestaña Cambiar Contraseña -->
            <div class="tab-pane fade" id="password" role="tabpanel">
                <form method="POST">
                    <input type="hidden" name="cambiar_password" value="1">
                    
                    <div class="mb-3">
                        <label class="form-label">Contraseña Actual</label>
                        <input type="password" name="password_actual" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Nueva Contraseña</label>
                        <input type="password" name="password_nueva" class="form-control" required minlength="8">
                        <small class="text-muted">Mínimo 8 caracteres</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Confirmar Nueva Contraseña</label>
                        <input type="password" name="password_confirmar" class="form-control" required minlength="8">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-key me-1"></i> Cambiar Contraseña
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>