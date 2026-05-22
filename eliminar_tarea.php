<?php
include 'conexion.php';
$id_usuario_sesion = verificarSesion();

// Verificar que venga el ID de la tarea por la URL
if (isset($_GET['id'])) {
    $id_tarea = (int)$_GET['id'];

    try {
        // Aseguramos que la tarea pertenezca al usuario activo por seguridad
        $sql_delete = "DELETE FROM tareas WHERE id_tarea = ? AND id_usuario = ?";
        $stmt = ejecutarConsulta($conexion, $sql_delete, [$id_tarea, $id_usuario_sesion], "ii");
        $stmt->close();
    } catch (Exception $e) {
        // Si hay un error, puedes manejarlo aquí, pero lo ideal es redirigir
    }
}

// Redireccionar de vuelta a la lista de tareas inmediatamente
header("Location: tareas.php");
exit;
?>