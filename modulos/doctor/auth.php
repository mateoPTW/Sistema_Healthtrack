<?php
function iniciarSesionSegura() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_lifetime' => 86400,
            'cookie_secure'   => true,
            'cookie_httponly' => true,
            'use_strict_mode' => true
        ]);
        session_regenerate_id(true);
    }
}

function verificarSesionDoctor() {
    iniciarSesionSegura();
    if (empty($_SESSION['doctor_id']) || $_SESSION['rol'] !== 'doctor') {
        header("Location: login.php");
        exit;
    }
}

function logoutDoctor() {
    iniciarSesionSegura();
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header("Location: login.php");
    exit;
}
?>