<?php
include 'conexion.php';
$id_usuario_sesion = verificarSesion();

if (isset($_GET['id'])) {
    $id_tarea = (int)$_GET['id'];

    try {
        // Actualizamos el estado a Completada asegurando que pertenezca al usuario activo
        $sql_completar = "UPDATE tareas SET estado = 'Completada' WHERE id_tarea = ? AND id_usuario = ?";
        $stmt = ejecutarConsulta($conexion, $sql_completar, [$id_tarea, $id_usuario_sesion], "ii");
        $stmt->close();
    } catch (Exception $e) {
        // Manejo de error silencioso o redirección limpia
    }
}

// Regresar siempre a la pantalla principal
header("Location: index.php");
exit;
?>