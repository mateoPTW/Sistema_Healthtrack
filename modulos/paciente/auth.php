<?php
function iniciarSesionSegura() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_lifetime' => 86400,
            'cookie_secure' => true,
            'cookie_httponly' => true,
            'use_strict_mode' => true
        ]);
        session_regenerate_id(true);
    }
}

function verificarSesionPaciente() {
    iniciarSesionSegura();
    // Solo redirige si NO está logueado
    if (empty($_SESSION['paciente_id']) || $_SESSION['rol'] !== 'paciente') {
        header("Location: login.php");
        exit;
    }
}
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}
?>