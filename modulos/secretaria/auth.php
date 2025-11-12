<?php
// auth.php - Sistema de autenticación para secretarías

/**
 * Verifica la sesión de la secretaría
 */
function verificarSesionSecretaria() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['secretaria_id'])) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Cierra la sesión de forma segura
 */
function logoutSecretaria() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Destruir todas las variables de sesión
    $_SESSION = array();

    // Eliminar la cookie de sesión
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

    // Destruir la sesión
    session_destroy();

    // Redirigir al login
    header("Location: login.php");
    exit;
}
?>