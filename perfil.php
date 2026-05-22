<?php
// Incluimos tu archivo de conexión
include 'conexion.php';

// Verificamos la sesión activa
$id_usuario_sesion = verificarSesion();

// Variable para controlar si el usuario intentó actualizar sus datos
$mensaje_alerta = "";

// PROCESAR FORMULARIO DE ACTUALIZACIÓN (Si el usuario presiona "Guardar Cambios")
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevo_nombre = trim($_POST['nombre']);
    $nuevo_correo = trim($_POST['correo']);
    
    if (!empty($nuevo_nombre) && !empty($nuevo_correo)) {
        try {
            $sql_update = "UPDATE usuarios SET nombre = ?, correo = ? WHERE id_usuario = ?";
            $stmt = ejecutarConsulta($conexion, $sql_update, [$nuevo_nombre, $nuevo_correo, $id_usuario_sesion], "ssi");
            $stmt->close();
            $mensaje_alerta = "<div style='background-color: #D4EDDA; color: #155724; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-weight: bold;'><i class='fa-solid fa-circle-check'></i> ¡Perfil actualizado correctamente!</div>";
        } catch (Exception $e) {
            $mensaje_alerta = "<div style='background-color: #F8D7DA; color: #721C24; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-weight: bold;'>❌ Error al actualizar: " . $e->getMessage() . "</div>";
        }
    } else {
        $mensaje_alerta = "<div style='background-color: #FFF3CD; color: #856404; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-weight: bold;'>⚠️ Todos los campos son obligatorios.</div>";
    }
}

try {
    // 1. CONSULTA: OBTENER DATOS COMPLETOS DEL USUARIO
    $sql_usuario = "SELECT nombre, correo, fecha_registro FROM usuarios WHERE id_usuario = ?";
    $stmt = ejecutarConsulta($conexion, $sql_usuario, [$id_usuario_sesion], "i");
    $datos_usuario = obtenerFila($stmt);
    $stmt->close();

    // Si por alguna razón no encuentra datos, ponemos unos por defecto
    $nombre = $datos_usuario['nombre'] ?? 'Estudiante';
    $correo = $datos_usuario['correo'] ?? 'correo@ejemplo.com';
    $registro = isset($datos_usuario['fecha_registro']) ? date("d M, Y", strtotime($datos_usuario['fecha_registro'])) : date("d M, Y");

    // 2. CONSULTA ESTADÍSTICAS: TAREAS TOTALES, PENDIENTES Y COMPLETADAS
    $sql_total = "SELECT COUNT(*) FROM tareas WHERE id_usuario = ?";
    $stmt = ejecutarConsulta($conexion, $sql_total, [$id_usuario_sesion], "i");
    $total_tareas = obtenerValor($stmt);
    $stmt->close();

    $sql_completas = "SELECT COUNT(*) FROM tareas WHERE id_usuario = ? AND estado = 'Completada'";
    $stmt = ejecutarConsulta($conexion, $sql_completas, [$id_usuario_sesion], "i");
    $completas_tareas = obtenerValor($stmt);
    $stmt->close();

    $pendientes_tareas = $total_tareas - $completas_tareas;

} catch (Exception $e) {
    die("❌ Error al cargar el perfil: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduTask - Mi Perfil</title>
    <link rel="stylesheet" href="/Proyecto_Final/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <header class="navbar">
        <div class="logo">
            <i class="fa-solid fa-graduation-cap"></i> EduTask
        </div>
        <nav class="nav-links">
            <a href="nosotros.php" class="nav-link">Nosotros</a>
            <a href="index.php" class="nav-link">Inicio</a>
            <a href="tareas.php" class="nav-link">Mis Tareas</a>
            <a href="calendario.php" class="nav-link">Calendario</a>
            <a href="perfil.php" class="nav-link active">Perfil</a>
            <a href="logout.php" class="nav-link logout">Cerrar Sesión</a>
        </nav>
    </header>

    <main class="dashboard">
        
        <section class="welcome-section">
            <div class="welcome-content">
                <div>
                    <h1>⚙️ Configuración de Perfil</h1>
                    <p>Administra tu información personal y revisa tus estadísticas generales en EduTask.</p>
                </div>
            </div>
        </section>

        <?php echo $mensaje_alerta; ?>

        <div style="display: flex; gap: 1.5rem; flex-wrap: wrap;">
            
            <section class="card" style="flex: 1; min-width: 300px; text-align: center; padding: 2rem; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                <div style="width: 100px; height: 100px; background-color: #3498DB; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 3rem; margin-bottom: 1rem; box-shadow: 0 4px 10px rgba(52, 152, 219, 0.3);">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <h2 style="margin: 0; color: #2C3E50;"><?php echo htmlspecialchars($nombre); ?></h2>
                <p style="color: #7F8C8D; margin: 0.5rem 0 1.5rem 0;"><?php echo htmlspecialchars($correo); ?></p>
                
                <hr style="width: 100%; border: 0; border-top: 1px solid #E2E8F0; margin-bottom: 1.5rem;">
                
                <div style="display: flex; justify-content: space-around; width: 100%;">
                    <div>
                        <span style="display: block; font-size: 1.5rem; font-weight: bold; color: #2C3E50;"><?php echo $total_tareas; ?></span>
                        <span style="font-size: 0.85rem; color: #7F8C8D;">Asignadas</span>
                    </div>
                    <div style="border-left: 1px solid #E2E8F0; padding-left: 1.5rem;">
                        <span style="display: block; font-size: 1.5rem; font-weight: bold; color: #2ECC71;"><?php echo $completas_tareas; ?></span>
                        <span style="font-size: 0.85rem; color: #7F8C8D;">Completadas</span>
                    </div>
                    <div style="border-left: 1px solid #E2E8F0; padding-left: 1.5rem;">
                        <span style="display: block; font-size: 1.5rem; font-weight: bold; color: #E74C3C;"><?php echo $pendientes_tareas; ?></span>
                        <span style="font-size: 0.85rem; color: #7F8C8D;">Pendientes</span>
                    </div>
                </div>

                <p style="font-size: 0.8rem; color: #BDC3C7; margin-top: 2rem; width: 100%; text-align: center;">
                    Miembro desde el: <?php echo $registro; ?>
                </p>
            </section>

            <section class="card" style="flex: 1.5; min-width: 320px; padding: 2rem;">
                <h2 style="margin-top: 0; color: #2C3E50; border-bottom: 2px solid #3498DB; padding-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-user-pen" style="color: #3498db;"></i> Editar Datos Personales
                </h2>
                
                <form action="perfil.php" method="POST" style="margin-top: 1.5rem; display: flex; flex-direction: column; gap: 1.2rem;">
                    
                    <div>
                        <label for="nombre" style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E; font-size: 0.9rem;">Nombre Completo:</label>
                        <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($nombre); ?>" required 
                               style="width: 100%; padding: 0.75rem; border: 1px solid #CCCCCC; border-radius: 6px; font-size: 1rem; box-sizing: border-box;">
                    </div>

                    <div>
                        <label for="correo" style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E; font-size: 0.9rem;">Correo Electrónico:</label>
                        <input type="email" id="correo" name="correo" value="<?php echo htmlspecialchars($correo); ?>" required 
                               style="width: 100%; padding: 0.75rem; border: 1px solid #CCCCCC; border-radius: 6px; font-size: 1rem; box-sizing: border-box;">
                    </div>

                    <div>
                        <label style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E; font-size: 0.9rem;">Rol de Usuario:</label>
                        <input type="text" value="Estudiante Académico" disabled 
                               style="width: 100%; padding: 0.75rem; border: 1px solid #E2E8F0; border-radius: 6px; font-size: 1rem; background-color: #F8F9FA; color: #7F8C8D; cursor: not-allowed; box-sizing: border-box;">
                    </div>

                    <div style="margin-top: 1rem;">
                        <button type="submit" style="background-color: #3498DB; color: white; border: none; padding: 0.8rem 2rem; border-radius: 6px; font-size: 1rem; font-weight: bold; cursor: pointer; display: flex; align-items: center; gap: 0.5rem; transition: background 0.2s;">
                            <i class="fa-solid fa-floppy-disk"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </section>

        </div>
    </main>

    <script src="/Proyecto_Final/script.js"></script>
</body>
</html>