<?php
require_once 'auth.php';
adminIniciarSesion();

// Redirigir si ya es admin
if (!empty($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Login | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .admin-login {
            border-top: 5px solid #dc3545;
        }
        .admin-icon {
            color: #dc3545;
            font-size: 4rem;
        }
        .btn-return {
            margin-top: 15px;
            background-color: #6c757d;
            border-color: #6c757d;
        }
        .btn-return:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card admin-login shadow">
                    <div class="card-body text-center">
                        <i class="fas fa-lock admin-icon mb-3"></i>
                        <h3 class="text-danger">Acceso Administrador</h3>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger mt-3"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="procesar_login.php" class="mt-4">
                            <div class="mb-3">
                                <input type="email" name="email" class="form-control" placeholder="Email admin" required>
                            </div>
                            <div class="mb-3">
                                <input type="password" name="password" class="form-control" placeholder="Clave maestra" required>
                            </div>
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="fas fa-unlock-alt me-2"></i> Ingresar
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>