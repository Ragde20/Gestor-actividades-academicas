<?php
// Incluimos tu archivo de conexión
include 'conexion.php';

// Verificamos la sesión activa
$id_usuario_sesion = verificarSesion();

try {
    // CONSULTA: Traer ABSOLUTAMENTE TODAS las tareas del usuario (sin importar el estado)
    // Incluimos el nombre de la materia haciendo un INNER JOIN
    $sql_todas_tareas = "SELECT t.*, m.nombre AS nombre_materia 
                         FROM tareas t 
                         INNER JOIN materias m ON t.id_materia = m.id_materia 
                         WHERE t.id_usuario = ? 
                         ORDER BY t.fecha_entrega ASC";
                         
    $stmt = ejecutarConsulta($conexion, $sql_todas_tareas, [$id_usuario_sesion], "i");
    $todas_las_tareas = obtenerResultado($stmt);
    $stmt->close();

} catch (Exception $e) {
    die("❌ Ocurrió un error al cargar tus tareas: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduTask - Mis Tareas</title>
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
            <a href="tareas.php" class="nav-link active">Mis Tareas</a>
            <a href="calendario.php" class="nav-link">Calendario</a>
            <a href="perfil.php" class="nav-link">Perfil</a>
            <a href="logout.php" class="nav-link logout">Cerrar Sesión</a>
        </nav>
    </header>

    <main class="dashboard">
        
        <section class="welcome-section">
            <div class="welcome-content" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1>📝 Listado Completo de Tareas</h1>
                    <p>Organiza, edita y revisa el estado de todas tus actividades académicas.</p>
                </div>
                <button class="btn-agregar" onclick="location.href='nueva_tarea.php'" style="background-color: #3498DB; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-plus"></i> Agregar Tarea
                </button>
            </div>
        </section>

        <section class="card" style="width: 100%; overflow-x: auto;">
            <h2><i class="fa-solid fa-book" style="color: #3498db;"></i> Tus Actividades Registradas</h2>
            
            <?php if (count($todas_las_tareas) > 0): ?>
                <table class="tabla-tareas" style="width: 100%; border-collapse: collapse; margin-top: 1rem; text-align: left;">
                    <thead>
                        <tr style="background-color: #2C3E50; color: white;">
                            <th style="padding: 1rem;">Tarea / Proyecto</th>
                            <th style="padding: 1rem;">Materia</th>
                            <th style="padding: 1rem;">Fecha de Entrega</th>
                            <th style="padding: 1rem;">Estado</th>
                            <th style="padding: 1rem; text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
    <?php foreach ($todas_las_tareas as $tarea):
        $fecha_formateada = date("d M, Y", strtotime($tarea['fecha_entrega']));
        $hoy = date('Y-m-d');
        $es_vencida = ($tarea['fecha_entrega'] < $hoy && $tarea['estado'] != 'Completada');
        
        // Definimos la clase del badge según el estado
        $badge_class = 'status-pending';
        if ($tarea['estado'] == 'Iniciar') $badge_class = 'status-init';    
        if ($tarea['estado'] == 'En progreso') $badge_class = 'status-progress';
        if ($tarea['estado'] == 'Completada') $badge_class = 'status-success';
    ?>
        <tr style="border-bottom: 1px solid #E2E8F0; transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#F8F9FA'" onmouseout="this.style.backgroundColor='transparent'">
            <td style="padding: 1rem; font-weight: 600;">
                <?php echo htmlspecialchars($tarea['titulo']); ?>
                <?php if ($es_vencida): ?>
                    <span style="color: #E74C3C; font-size: 0.8rem; margin-left: 5px; font-weight: bold;">(¡Vencida!)</span>
                <?php endif; ?>
            </td>
            <td style="padding: 1rem; color: #7F8C8D;"><?php echo htmlspecialchars($tarea['nombre_materia']); ?></td>
            <td style="padding: 1rem;"><?php echo $fecha_formateada; ?></td>
            <td style="padding: 1rem;">
                <span class="status-badge <?php echo $badge_class; ?>">
                    <?php echo htmlspecialchars($tarea['estado']); ?>
                </span>
            </td>
            <td style="padding: 1rem; text-align: center;">
                <div style="display: inline-flex; justify-content: center; gap: 0.8rem; width: 100%;">
                    <a href="editar_tarea.php?id=<?php echo $tarea['id_tarea']; ?>" title="Editar Tarea" style="color: #3498DB; font-size: 1.1rem; text-decoration: none;">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </a>
                    <a href="eliminar_tarea.php?id=<?php echo $tarea['id_tarea']; ?>" title="Eliminar Tarea" style="color: #E74C3C; font-size: 1.1rem; text-decoration: none;" onclick="return confirm('¿Estás seguro de que deseas eliminar esta tarea?');">
                        <i class="fa-solid fa-trash"></i>
                    </a>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
</tbody>
                </table>
            <?php else: ?>
                <div class="empty-state" style="text-align: center; padding: 3rem 1rem; color: #7F8C8D;">
                    <i class="fa-solid fa-folder-open" style="font-size: 3rem; margin-bottom: 1rem; color: #BDC3C7;"></i>
                    <p>Aún no has registrado ninguna tarea en el sistema.</p>
                </div>
            <?php endif; ?>
        </section>

    </main>

    <script src="/Proyecto_Final/script.js"></script>
</body>
</html>