<?php
// 1. Inicializamos o unimos la sesión existente para poder manipularla
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Vaciamos absolutamente todas las variables de la sesión
$_SESSION = array();

// 3. Si se desea destruir la sesión completamente, también borramos la cookie de sesión
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Destruimos la sesión en el servidor
session_destroy();

// 5. Redirigimos al usuario al Login para que no pueda volver atrás
header("Location: login.php");
exit;
?>