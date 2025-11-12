<?php
require_once 'auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

adminIniciarSesion();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    try {
        // Consulta solo para admins
        $stmt = $pdo->prepare("SELECT id, nombre, password FROM usuarios WHERE email = ? AND rol = 'admin'");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nombre'] = $admin['nombre'];
            $_SESSION['rol'] = 'admin';
            header("Location: dashboard.php");
            exit;
        } else {
            header("Location: login.php?error=Credenciales+inválidas");
            exit;
        }
    } catch (PDOException $e) {
        error_log("Error admin: " . $e->getMessage());
        header("Location: login.php?error=Error+del+sistema");
        exit;
    }
}

header("Location: login.php");
?>