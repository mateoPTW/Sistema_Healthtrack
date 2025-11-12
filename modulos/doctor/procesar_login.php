<?php
require_once '../../includes/conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT u.id, u.nombre, u.password, d.especialidad 
                          FROM usuarios u
                          JOIN doctores d ON u.id = d.usuario_id
                          WHERE u.email = ? AND u.rol = 'doctor'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_start();
        $_SESSION['doctor_id'] = $user['id'];
        $_SESSION['doctor_nombre'] = $user['nombre'];
        $_SESSION['especialidad'] = $user['especialidad'];
        $_SESSION['rol'] = 'doctor';
        header("Location: dashboard.php");
        exit;
    } else {
        header("Location: login.php?error=Credenciales+incorrectas");
        exit;
    }
}

header("Location: login.php");
?>