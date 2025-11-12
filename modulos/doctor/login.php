    <?php
    require_once __DIR__ . '/auth.php';
    require_once __DIR__ . '/../../includes/conexion.php';

    iniciarSesionSegura();

    // Redirigir si ya está logueado
    if (!empty($_SESSION['doctor_id'])) {
        header("Location: dashboard.php");
        exit;
    }

    // Procesar formulario
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'];

        if (empty($email) || empty($password)) {
            $error = "Email y contraseña son requeridos";
        } else {
            try {
                // Depuración: Verificar datos recibidos
                error_log("Intento de login con email: $email");
                
                $stmt = $pdo->prepare("SELECT u.id, u.nombre, u.password, d.especialidad 
                                    FROM usuarios u
                                    JOIN doctores d ON u.id = d.usuario_id
                                    WHERE u.email = ? AND u.rol = 'doctor'");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                // Depuración: Verificar resultado de la consulta
                error_log("Resultado de la consulta: " . print_r($user, true));
                
                if ($user) {
                    // Depuración: Verificar contraseña
                    error_log("Contraseña almacenada: " . $user['password']);
                    error_log("Verificación: " . (password_verify($password, $user['password']) ? 'éxito' : 'fallo'));
                    
                    if (password_verify($password, $user['password'])) {
                        $_SESSION = [
                            'doctor_id' => $user['id'],
                            'doctor_nombre' => $user['nombre'],
                            'especialidad' => $user['especialidad'],
                            'rol' => 'doctor',
                            'last_activity' => time()
                        ];
                        
                        header("Location: dashboard.php");
                        exit;
                    }
                }
                $error = "Credenciales inválidas";
            } catch (PDOException $e) {
                error_log("Error de login: " . $e->getMessage());
                $error = "Error del sistema. Por favor intente más tarde.";
            }
        }
    }
    ?>

    <!DOCTYPE html>
    <html lang="es">
    <!-- [El resto del HTML permanece igual] -->
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login Doctor | HealthTrack</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <style>
            body {
                background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
                height: 100vh;
            }
            .login-card {
                border-radius: 15px;
                box-shadow: 0 10px 30px rgba(0, 123, 255, 0.2);
                border-top: 5px solid #0d6efd;
            }
            .specialty-icon {
                font-size: 2.5rem;
                margin-bottom: 1rem;
                color: #0d6efd;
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
                                <i class="fas fa-user-md specialty-icon"></i>
                                <h2 class="text-primary">Acceso Doctores</h2>
                                <p class="text-muted">Sistema de Gestión Médica</p>
                            </div>
                            
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                            <?php endif; ?>

                            <form method="POST" action="login.php">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Contraseña</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                    <i class="fas fa-sign-in-alt me-2"></i> Ingresar
                                </button>
                                <!-- Botón para volver al index -->
                            <a href="../../index.php" class="btn btn-return w-100">
                                <i class="fas fa-arrow-left me-2"></i> Volver al Inicio
                            </a>
                                <div class="text-center">
                                    <small class="text-muted">
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>  
    login
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>