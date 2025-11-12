<?php
require_once '../../includes/conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT id, nombre, password FROM usuarios 
                          WHERE email = ? AND rol = 'secretaria'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_start();
        $_SESSION['secretaria_id'] = $user['id'];
        $_SESSION['secretaria_nombre'] = $user['nombre']; // Cambiado a 'secretaria_nombre'
        $_SESSION['rol'] = 'secretaria';
        header("Location: dashboard.php");
        exit;
    } else {
        header("Location: login.php?error=Credenciales+incorrectas");
        exit;
    }
}

header("Location: ../secretaria/dashboard.php");
?>