<?php
include 'conexion.php';
$id_usuario_sesion = verificarSesion();

$mensaje_alerta = "";

// =========================================================================
// INTERCEPTAR SI EL USUARIO AGREGA UNA NUEVA MATERIA VÍA AJAX / POST RÁPIDO
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_materia'])) {
    $nueva_materia_nombre = trim($_POST['nombre_nueva_materia']);
    if (!empty($nueva_materia_nombre)) {
        try {
            $sql_ins_mat = "INSERT INTO materias (nombre) VALUES (?)";
            $stmt_ins_mat = ejecutarConsulta($conexion, $sql_ins_mat, [$nueva_materia_nombre], "s");
            $stmt_ins_mat->close();
            $mensaje_alerta = "<div style='background-color: #D4EDDA; color: #155724; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-weight: bold;'><i class='fa-solid fa-circle-check'></i> Materia '$nueva_materia_nombre' agregada con éxito. ¡Ya puedes seleccionarla!</div>";
        } catch (Exception $e) {
            $mensaje_alerta = "<div style='background-color: #F8D7DA; color: #721C24; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-weight: bold;'>❌ La materia ya existe o hubo un error.</div>";
        }
    }
}

// =========================================================================
// PROCESAR EL GUARDADO DE LA TAREA (CÓDIGO ORIGINAL)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_tarea'])) {
    $titulo = trim($_POST['titulo']);
    $id_materia = (int)$_POST['id_materia'];
    $fecha_entrega = $_POST['fecha_entrega'];
    $estado = $_POST['estado'];

    if (!empty($titulo) && !empty($id_materia) && !empty($fecha_entrega)) {
        try {
            $sql_insert = "INSERT INTO tareas (id_usuario, id_materia, titulo, fecha_entrega, estado) VALUES (?, ?, ?, ?, ?)";
            $stmt_ins = ejecutarConsulta($conexion, $sql_insert, [$id_usuario_sesion, $id_materia, $titulo, $fecha_entrega, $estado], "iisss");
            $stmt_ins->close();
            header("Location: tareas.php");
            exit;
        } catch (Exception $e) {
            $mensaje_alerta = "<div style='background-color: #F8D7DA; color: #721C24; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-weight: bold;'>❌ Error al guardar la tarea.</div>";
        }
    } else {
        $mensaje_alerta = "<div style='background-color: #FFF3CD; color: #856404; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-weight: bold;'>⚠️ Rellena todos los campos de la tarea.</div>";
    }
}

// OBTENER LAS MATERIAS ACTUALIZADAS PARA EL SELECT
try {
    $sql_materias = "SELECT id_materia, nombre FROM materias ORDER BY nombre ASC";
    $stmt_mat = ejecutarConsulta($conexion, $sql_materias);
    $lista_materias = obtenerResultado($stmt_mat);
    $stmt_mat->close();
} catch (Exception $e) {
    die("❌ Error al cargar las materias: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduTask - Nueva Tarea</title>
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
                <h1>➕ Añadir Nueva Tarea</h1>
                <p>Registra tus deberes o añade nuevas materias a tu plan escolar.</p>
            </div>
        </section>

        <?php echo $mensaje_alerta; ?>

        <section class="card" id="seccion-materia" style="display: none; padding: 1.5rem; border: 2px dashed #3498DB; margin-bottom: 1.5rem; background-color: #F4F9FD;">
            <h3 style="margin-top: 0; color: #2980B9;"><i class="fa-solid fa-book-medical"></i> Registrar Nueva Materia</h3>
            <form action="nueva_tarea.php" method="POST" style="display: flex; gap: 0.5rem; align-items: flex-end;">
                <input type="hidden" name="accion_materia" value="1">
                <div style="flex: 1;">
                    <label style="display: block; font-size: 0.85rem; font-weight: bold; margin-bottom: 0.3rem;">Nombre de la Asignatura:</label>
                    <input type="text" name="nombre_nueva_materia" placeholder="Ej: Inteligencia Artificial" required
                           style="width: 100%; padding: 0.6rem; border: 1px solid #CCCCCC; border-radius: 6px; box-sizing: border-box;">
                </div>
                <button type="submit" style="background-color: #2ECC71; color: white; border: none; padding: 0.65rem 1.2rem; border-radius: 6px; font-weight: bold; cursor: pointer;">
                    Guardar
                </button>
                <button type="button" onclick="conmutarMateriaForm(false)" style="background-color: #95A5A6; color: white; border: none; padding: 0.65rem 1rem; border-radius: 6px; cursor: pointer;">
                    Cancelar
                </button>
            </form>
        </section>

        <section class="card" style="padding: 2rem;">
            <form action="nueva_tarea.php" method="POST" style="display: flex; flex-direction: column; gap: 1.2rem;">
                <input type="hidden" name="accion_tarea" value="1">
                
                <div>
                    <label for="titulo" style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E;">Título de la Tarea:</label>
                    <input type="text" id="titulo" name="titulo" placeholder="Ej: Proyecto final de PHP" required 
                           style="width: 100%; padding: 0.75rem; border: 1px solid #CCCCCC; border-radius: 6px; box-sizing: border-box;">
                </div>

                <div>
                    <label for="id_materia" style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E;">Materia Asociada:</label>
                    <div style="display: flex; gap: 0.5rem;">
                        <select id="id_materia" name="id_materia" required 
                                style="flex: 1; padding: 0.75rem; border: 1px solid #CCCCCC; border-radius: 6px; background-color: white; box-sizing: border-box;">
                            <option value="">-- Selecciona una Materia --</option>
                            <?php foreach ($lista_materias as $materia): ?>
                                <option value="<?php echo $materia['id_materia']; ?>">
                                    <?php echo htmlspecialchars($materia['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" onclick="conmutarMateriaForm(true)" title="Agregar nueva materia"
                                style="background-color: #3498DB; color: white; border: none; width: 45px; border-radius: 6px; font-size: 1.2rem; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="fecha_entrega" style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E;">Fecha de Entrega:</label>
                    <input type="date" id="fecha_entrega" name="fecha_entrega" required 
                           style="width: 100%; padding: 0.75rem; border: 1px solid #CCCCCC; border-radius: 6px; box-sizing: border-box;">
                </div>

                <div>
                    <label for="estado" style="display: block; font-weight: bold; margin-bottom: 0.4rem; color: #34495E;">Estado:</label>
                    <select id="estado" name="estado" required 
                            style="width: 100%; padding: 0.75rem; border: 1px solid #CCCCCC; border-radius: 6px; background-color: white; box-sizing: border-box;">
                        <option value="Pendiente">Pendiente</option>
                        <option value="En progreso">En progreso</option>
                    </select>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" style="background-color: #2C3E50; color: white; border: none; padding: 0.8rem 1.5rem; border-radius: 6px; font-size: 1rem; font-weight: bold; cursor: pointer; flex: 1;">
                        <i class="fa-solid fa-floppy-disk"></i> Guardar Tarea
                    </button>
                    <button type="button" onclick="location.href='tareas.php'" style="background-color: #95A5A6; color: white; border: none; padding: 0.8rem 1.5rem; border-radius: 6px; font-size: 1rem; cursor: pointer; flex: 1;">
                        Cancelar
                    </button>
                </div>
            </form>
        </section>
    </main>

    <script>
    function conmutarMateriaForm(mostrar) {
        const seccion = document.getElementById('seccion-materia');
        seccion.style.display = mostrar ? 'block' : 'none';
        if(mostrar) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }
    </script>
    <script src="/Proyecto_Final/script.js"></script>
</body>
</html>