<?php
// ========== CONFIGURACIÓN DE LA BASE DE DATOS ==========
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'gestion_tareas');
define('DB_PORT', 3307);  // 👈 PUERTO CORRECTO

// ========== OPCIÓN 1: Usando MySQLi (como lo hacías antes) ==========
$conexion = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

// Verificar conexión
if ($conexion->connect_error) {
    die("❌ Error de conexión MySQLi: " . $conexion->connect_error);
}

// Establecer charset UTF-8
$conexion->set_charset("utf8mb4");

// ========== OPCIÓN 2: Usando PDO (si prefieres) ==========
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("❌ Error de conexión PDO: " . $e->getMessage());
}

// ========== GESTIÓN DE SESIONES ==========
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========== FUNCIÓN DE VERIFICACIÓN DE SESIÓN ==========
function verificarSesion() {
    if (!isset($_SESSION['id_usuario'])) {
        header('Location: login.php');
        exit;
    }
    return $_SESSION['id_usuario'];
}

// ========== FUNCIÓN PARA EJECUTAR CONSULTAS CON MySQLi ==========
function ejecutarConsulta($conexion, $sql, $params = [], $tipos = '') {
    $stmt = $conexion->prepare($sql);
    
    if ($stmt === false) {
        die("Error en la preparación: " . $conexion->error);
    }
    
    if (!empty($params)) {
        $stmt->bind_param($tipos, ...$params);
    }
    
    if (!$stmt->execute()) {
        die("Error en la ejecución: " . $stmt->error);
    }
    
    return $stmt;
}

// ========== FUNCIÓN PARA OBTENER RESULTADO COMO ARRAY ==========
function obtenerResultado($stmt) {
    $resultado = $stmt->get_result();
    return $resultado->fetch_all(MYSQLI_ASSOC);
}

// ========== FUNCIÓN PARA OBTENER UNA FILA ==========
function obtenerFila($stmt) {
    $resultado = $stmt->get_result();
    return $resultado->fetch_assoc();
}

// ========== FUNCIÓN PARA OBTENER UN VALOR ==========
function obtenerValor($stmt) {
    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();
    return reset($fila);
}
?>
