<?php
include 'conexion.php';
$id_usuario_sesion = verificarSesion();

// --- ACCIÓN 1: BORRAR EVENTO (Vía GET) ---
if (isset($_GET['accion']) && $_GET['accion'] === 'eliminar' && isset($_GET['id'])) {
    $id_evento = intval($_GET['id']);

    try {
        // Aseguramos que el evento pertenezca al usuario de la sesión por seguridad
        $sql_delete = "DELETE FROM eventos WHERE id_evento = ? AND id_usuario = ?";
        $stmt = ejecutarConsulta($conexion, $sql_delete, [$id_evento, $id_usuario_sesion], "ii");
        $stmt->close();
        
        header("Location: index.php");
        exit();
    } catch (Exception $e) {
        die("❌ Error al eliminar el evento: " . $e->getMessage());
    }
}

// --- ACCIÓN 2: GUARDAR EVENTO (Vía POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titulo = trim($_POST['titulo']);
    $descripcion = trim($_POST['descripcion']);
    $fecha_evento = $_POST['fecha_evento'];
    $color = $_POST['color'];

    try {
        $sql_insert = "INSERT INTO eventos (id_usuario, titulo, descripcion, fecha_evento, color) VALUES (?, ?, ?, ?, ?)";
        $stmt = ejecutarConsulta($conexion, $sql_insert, [$id_usuario_sesion, $titulo, $descripcion, $fecha_evento, $color], "issss");
        $stmt->close();
        
        header("Location: index.php");
        exit();
    } catch (Exception $e) {
        die("❌ Error al guardar el evento: " . $e->getMessage());
    }
}

// Si entran al archivo sin ninguna acción válida, regresamos al inicio
header("Location: index.php");
exit();
?>