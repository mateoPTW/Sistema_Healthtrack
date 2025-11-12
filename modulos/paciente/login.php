<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

iniciarSesionSegura();

// Procesar formulario
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Email y contraseña son requeridos";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, nombre, password FROM usuarios WHERE email = ? AND rol = 'paciente'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION = [
                    'paciente_id' => $user['id'],
                    'paciente_nombre' => $user['nombre'],
                    'rol' => 'paciente',
                    'last_activity' => time()
                ];
                header("Location: dashboard.php");
                exit;
            }

            $error = "Credenciales inválidas";
        } catch (PDOException $e) {
            error_log("Error en login paciente: " . $e->getMessage());
            $error = "Error del sistema. Intenta más tarde.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Login - Paciente | HealthTrack</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    body {
      background-color: #fff9e6;
      font-family: 'Arial', sans-serif;
    }
    .login-box {
      border: 2px solid #FFC107;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(255, 193, 7, 0.1);
      background: white;
    }
    .btn-paciente {
      background: #FFC107;
      color: #000;
      font-weight: 500;
      transition: all 0.3s;
    }
    .btn-paciente:hover {
      background: #e0a800;
      transform: translateY(-2px);
    }
  </style>
</head>
<body>
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-5">
        <div class="login-box p-4">
          <div class="text-center mb-4">
            <i class="fas fa-user-injured fa-3x text-warning mb-3"></i>
            <h3 class="text-warning">Acceso Pacientes</h3>
            <p class="text-muted">Ingresa con tus credenciales</p>
          </div>

          <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>

          <form method="POST" action="">
            <input type="hidden" name="rol" value="paciente">
            
            <div class="mb-3">
              <label for="email" class="form-label">Email</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                <input type="email" class="form-control" id="email" name="email" placeholder="tucorreo@ejemplo.com" required>
              </div>
            </div>
            
            <div class="mb-3">
              <label for="password" class="form-label">Contraseña</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
              </div>
            </div>
            
            <div class="d-grid mb-3">
              <button type="submit" class="btn btn-paciente btn-lg">
                <i class="fas fa-sign-in-alt me-2"></i> Ingresar
              </button>
            </div>
            
            <div class="text-center">
              <a href="../../registro.php" class="btn btn-outline-warning">
                <i class="fas fa-user-plus me-1"></i> Registrarse como nuevo paciente
              </a>
              <!-- Botón para volver al index -->
                            <a href="../../index.php" class="btn btn-return w-100">
                                <i class="fas fa-arrow-left me-2"></i> Volver al Inicio
                            </a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
