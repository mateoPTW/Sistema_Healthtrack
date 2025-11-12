<?php
require_once '../../includes/conexion.php';

// Inicializar variables
$error = '';
$email = '';

// Verificar si ya está logueada
session_start();
if (isset($_SESSION['secretaria_id'])) {
    header("Location: dashboard.php");
    exit;
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    try {
        $stmt = $pdo->prepare("SELECT id, nombre, password FROM usuarios 
                             WHERE email = ? AND rol = 'secretaria'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['secretaria_id'] = $user['id'];
                $_SESSION['secretaria_nombre'] = $user['nombre'];
                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Contraseña incorrecta";
            }
        } else {
            $error = "Usuario no encontrado o no es secretaria";
        }
    } catch (PDOException $e) {
        $error = "Error en el sistema: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Secretaria | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #f8f9fa 100%);
            height: 100vh;
        }
        .login-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(247, 129, 216, 0.2);
            border-top: 5px solid #F781D8;
        }
    </style>
</head>
<body>
    <div class="container h-100">
        <div class="row h-100 justify-content-center align-items-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <i class="fas fa-user-secret fa-3x text-pink mb-3"></i>
                            <h2 class="text-pink">Secretaria</h2>
                            <p class="text-muted">Sistema de Gestión de Citas</p>
                        </div>
                        
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="login.php">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?= htmlspecialchars($email) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-pink text-white w-100 py-2">
                                <i class="fas fa-sign-in-alt me-2"></i> Ingresar
                            </button>
                            <!-- Botón para volver al index -->
                            <a href="../../index.php" class="btn btn-return w-100">
                                <i class="fas fa-arrow-left me-2"></i> Volver al Inicio
                            </a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>  
    <script>
        // Dinámicamente aplicamos el color rosa
        document.querySelectorAll('.text-pink, .btn-pink').forEach(el => {
            el.style.color = '#F781D8';
        });
        document.querySelector('.btn-pink').style.backgroundColor = '#F781D8';
    </script>
</body>
</html>