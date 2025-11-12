<?php
function adminIniciarSesion() {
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

function adminVerificarSesion() {
    adminIniciarSesion();
    if (empty($_SESSION['admin_id']) || $_SESSION['rol'] !== 'admin') {
        header("Location: login.php");
        exit;
    }
}

// En auth.php
function adminLogout() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $_SESSION = array();
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), 
            '', 
            time() - 42000,
            $params["path"], 
            $params["domain"],
            $params["secure"], 
            $params["httponly"]
        );
    }
    
    session_destroy();
}
?>