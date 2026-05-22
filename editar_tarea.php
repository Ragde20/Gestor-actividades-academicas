<?php
include 'conexion.php';
$id_usuario_sesion = verificarSesion();

$mensaje_alerta = "";
$tarea = null;

// 1. VERIFICAR QUE VENGA UN ID VÁLIDO Y CARGAR LOS DATOS DE LA TAREA
if (isset($_GET['id'])) {
    $id_tarea = (int)$_GET['id'];
    
    try {
        $sql_tarea = "SELECT * FROM tareas WHERE id_tarea = ? AND id_usuario = ?";
        $stmt = ejecutarConsulta($conexion, $sql_tarea, [$id_tarea, $id_usuario_sesion], "ii");
        $tarea = obtenerFila($stmt);
        $stmt->close();
        
        // Si la tarea no existe o no es del usuario, rebotarlo
        if (!$tarea) {
            header("Location: tareas.php");
            exit;
        }
    } catch (Exception $e) {
        die("❌ Error al recuperar los datos de la tarea: " . $e->getMessage());
    }
} else {
    header("Location: tareas.php");
    exit;
}

// 2. OBTENER LA LISTA DE MATERIAS PARA EL DESPLEGABLE
try {
    $sql_materias = "SELECT id_materia, nombre FROM materias ORDER BY nombre ASC";
    $stmt_mat = ejecutarConsulta($conexion, $sql_materias);
    $lista_materias = obtenerResultado($stmt_mat);
    $stmt_mat->close();
} catch (Exception $e) {
    die("❌ Error al cargar las materias: " . $e->getMessage());
}

// 3. PROCESAR LA ACTUALIZACIÓN CUANDO SE ENVÍE EL FORMULARIO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo']);
    $id_materia = (int)$_POST['id_materia'];
    $fecha_entrega = $_POST['fecha_entrega'];
    $estado = $_POST['estado'];

    if (!empty($titulo) && !empty($id_materia) && !empty($fecha_entrega)) {
        try {
            $sql_update = "UPDATE tareas SET id_materia = ?, titulo = ?, fecha_entrega = ?, estado = ? 
                           WHERE id_tarea = ? AND id_usuario = ?";
            $stmt_up = ejecutarConsulta($conexion, $sql_update, [$id_materia, $titulo, $fecha_entrega, $estado, $id_tarea, $id_usuario_sesion], "isssii");
            $stmt_up->close();
            
            // Redirigir al listado tras actualizar con éxito
            header("Location: tareas.php");
            exit;
        } catch (Exception $e) {
            $mensaje_alerta = "<div style='background-color: #F8D7DA; color: #721C24; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-weight: bold;'>❌ Error al actualizar la tarea.</div>";
        }
    } else {
        $mensaje_alerta = "<div style='background-color: #FFF3CD; color: #856404; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-weight: bold;'>⚠️ Rellena todos los campos obligatorios.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduTask - Editar Tarea</title>
    <link rel="stylesheet" href="/Proyecto_Final/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <header class="navbar">
        <div class="logo"><i class="fa-solid fa-graduation-cap"></i> EduTask</div>
        <nav class="nav-links">
            <a href="nosotros.php" class="nav-link">Nosotros</a>
            <a href="index.php" class="nav-link">Inicio</a>
            <a href="tareas.php" class="nav-link active">Mis Tareas</a>
            <a href="calendario.php" class="nav-link">Calendario</a>
            <a href="perfil.php" class="nav-link">Perfil</a>
            <a href="logout.php" class="nav-link logout">Cerrar Sesión</a>
        </nav>
    </header>

    <main class="dashboard" style="max-width: 600px; margin: 0 auto;">
        
        <section class="welcome-section" style="margin-bottom: 1.5rem;">
            <div class="welcome-content">
                <h1>📝 Editar Tarea</h1>
                <p>Modifica los detalles o cambia el estado de tu actividad seleccionada.</p>
            </div>
        </section>

        <?php echo $mensaje_alerta; ?>

        <section class="card" style="padding: 2rem;">
            <form action="editar_tarea.php?id=<?php echo $id_tarea; ?>" method="POST" style="display: flex; flex-direction: column; gap: 1.2rem;">
                
                <div>
                    <label for="titulo" style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E;">Título de la Tarea:</label>
                    <input type="text" id="titulo" name="titulo" value="<?php echo htmlspecialchars($tarea['titulo']); ?>" required 
                           style="width: 100%; padding: 0.75rem; border: 1px solid #CCCCCC; border-radius: 6px; box-sizing: border-box;">
                </div>

                <div>
                    <label for="id_materia" style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E;">Materia:</label>
                    <select id="id_materia" name="id_materia" required 
                            style="width: 100%; padding: 0.75rem; border: 1px solid #CCCCCC; border-radius: 6px; background-color: white; box-sizing: border-box;">
                        <?php foreach ($lista_materias as $materia): ?>
                            <option value="<?php echo $materia['id_materia']; ?>" <?php echo ($materia['id_materia'] == $tarea['id_materia']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($materia['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="fecha_entrega" style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E;">Fecha de Entrega:</label>
                    <input type="date" id="fecha_entrega" name="fecha_entrega" value="<?php echo $tarea['fecha_entrega']; ?>" required 
                           style="width: 100%; padding: 0.75rem; border: 1px solid #CCCCCC; border-radius: 6px; box-sizing: border-box;">
                </div>

                <div>
                    <label for="estado" style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E;">Estado de la Tarea:</label>
                    <select id="estado" name="estado" required 
                            style="width: 100%; padding: 0.75rem; border: 1px solid #CCCCCC; border-radius: 6px; background-color: white; box-sizing: border-box;">
                        <option value="Pendiente" <?php echo ($tarea['estado'] == 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="Iniciar" <?php echo ($tarea['estado'] == 'Iniciar') ? 'selected' : ''; ?>>Iniciar</option>
                        <option value="En progreso" <?php echo ($tarea['estado'] == 'En progreso') ? 'selected' : ''; ?>>En progreso</option>
                        <option value="Completada" <?php echo ($tarea['estado'] == 'Completada') ? 'selected' : ''; ?>>Completada</option>
                    </select>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" style="background-color: #3498DB; color: white; border: none; padding: 0.8rem 1.5rem; border-radius: 6px; font-size: 1rem; font-weight: bold; cursor: pointer; flex: 1;">
                        <i class="fa-solid fa-floppy-disk"></i> Actualizar Cambios
                    </button>
                    <button type="button" onclick="location.href='tareas.php'" style="background-color: #95A5A6; color: white; border: none; padding: 0.8rem 1.5rem; border-radius: 6px; font-size: 1rem; cursor: pointer; flex: 1;">
                        Cancelar
                    </button>
                </div>
            </form>
        </section>
    </main>

    <script src="/Proyecto_Final/script.js"></script>
</body>
</html>