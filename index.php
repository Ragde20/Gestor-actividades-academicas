<?php
// 1. Incluimos tu archivo de conexión super completo
include 'conexion.php';

// 3. Verificamos la sesión usando tu función dedicada
$id_usuario_sesion = verificarSesion();

try {
    // CONSULTA 1: TAREAS PENDIENTES (Usando tus funciones personalizadas)
    $sql_tareas = "SELECT t.*, m.nombre AS nombre_materia 
                   FROM tareas t 
                   INNER JOIN materias m ON t.id_materia = m.id_materia 
                   WHERE t.id_usuario = ? AND t.estado != 'Completada'
                   ORDER BY t.fecha_entrega ASC
                   LIMIT 5";
    $stmt1 = ejecutarConsulta($conexion, $sql_tareas, [$id_usuario_sesion], "i");
    $listado_tareas = obtenerResultado($stmt1);
    $stmt1->close();

    // CONSULTA 2: PROGRESO GENERAL - TOTALES
    $sql_total = "SELECT COUNT(*) FROM tareas WHERE id_usuario = ?";
    $stmt2 = ejecutarConsulta($conexion, $sql_total, [$id_usuario_sesion], "i");
    $total_tareas = obtenerValor($stmt2);
    $stmt2->close();

    // CONSULTA 2: PROGRESO GENERAL - COMPLETADAS
    $sql_completas = "SELECT COUNT(*) FROM tareas WHERE id_usuario = ? AND estado = 'Completada'";
    $stmt3 = ejecutarConsulta($conexion, $sql_completas, [$id_usuario_sesion], "i");
    $completas_tareas = obtenerValor($stmt3);
    $stmt3->close();

    // Calculamos el porcentaje de avance
    $porcentaje = $total_tareas > 0 ? round(($completas_tareas / $total_tareas) * 100) : 0;

    // CONSULTA 3: PRÓXIMOS EVENTOS (Consolidada y asegurando todos los campos necesarios)
    $sql_eventos = "SELECT id_evento, titulo, descripcion, fecha_evento, color 
                    FROM eventos 
                    WHERE id_usuario = ? AND fecha_evento >= CURDATE()
                    ORDER BY fecha_evento ASC 
                    LIMIT 3";
    $stmt4 = ejecutarConsulta($conexion, $sql_eventos, [$id_usuario_sesion], "i");
    $listado_eventos = obtenerResultado($stmt4);
    $stmt4->close();

    // CONSULTA 4: OBTENER NOMBRE DEL USUARIO
    $sql_usuario = "SELECT nombre FROM usuarios WHERE id_usuario = ?";
    $stmt5 = ejecutarConsulta($conexion, $sql_usuario, [$id_usuario_sesion], "i");
    $nombre_usuario = obtenerValor($stmt5) ?: 'Usuario';
    $stmt5->close();

} catch (Exception $e) {
    die("❌ Ocurrió un error en el servidor: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduTask - Gestión Académica</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <header class="navbar">
        <div class="logo">
            <i class="fa-solid fa-graduation-cap"></i> EduTask
        </div>
        <nav class="nav-links">
            <a href="nosotros.php" class="nav-link">Nosotros</a>
            <a href="index.php" class="nav-link active">Inicio</a>
            <a href="tareas.php" class="nav-link">Mis Tareas</a>
            <a href="calendario.php" class="nav-link">Calendario</a>
            <a href="perfil.php" class="nav-link">Perfil</a>
            <a href="logout.php" class="nav-link logout">Cerrar Sesión</a>
        </nav>
    </header>

    <main class="dashboard">
        
        <section class="welcome-section">
            <div class="welcome-content">
                <div>
                    <h1>👋 ¡Bienvenido, <?php echo htmlspecialchars($nombre_usuario); ?>!</h1>
                    <p>Monitorea tus actividades escolares y mantén tus entregas al día.</p>
                </div>
                <button class="btn-agregar" onclick="location.href='nueva_tarea.php'">
                    <i class="fa-solid fa-plus"></i> Nueva Tarea
                </button>
            </div>
        </section>

        <div class="grid-container">
            
            <section class="card card-tareas">
                <div class="card-header">
                    <h2><i class="fa-solid fa-list-check"></i> Tareas Pendientes</h2>
                    <a href="tareas.php" class="ver-mas">Ver más →</a>
                </div>
                <ul class="task-list" style="padding: 0; margin: 0;">
                    <?php if (count($listado_tareas) > 0): ?>
                        <?php foreach ($listado_eventos as $evento): 
                            $timestamp = strtotime($evento['fecha_evento']);
                            $dia = date("d", $timestamp);
                            $mes = strtoupper(date("M", $timestamp));
                            $hora = date("H:i", $timestamp);
                            
                            $color_evento = !empty($evento['color']) ? $evento['color'] : '#3498DB';
                        ?>
                            <div class="event-item" style="border-left: 5px solid <?php echo htmlspecialchars($color_evento); ?>; display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem; background: #FFF; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); margin-bottom: 0.8rem;">
                                
                                <div style="display: flex; align-items: center; gap: 1rem; flex: 1; text-align: left;">
                                    <div class="event-date-box" style="background-color: <?php echo htmlspecialchars($color_evento); ?>; color: white; padding: 8px; border-radius: 6px; text-align: center; min-width: 55px;">
                                        <span class="month" style="display: block; font-size: 0.75rem; text-transform: uppercase; opacity: 0.9; font-weight: bold;"><?php echo $mes; ?></span>
                                        <span class="day" style="display: block; font-size: 1.3rem; font-weight: bold; line-height: 1.1;"><?php echo $dia; ?></span>
                                    </div>
                                    
                                    <div class="event-details">
                                        <h3 style="margin: 0 0 0.2rem 0; color: #2C3E50; font-size: 1.05rem;">
                                            <?php echo htmlspecialchars($evento['titulo']); ?>
                                        </h3>
                                        <?php if (!empty($evento['descripcion'])): ?>
                                            <p style="margin: 0 0 0.4rem 0; color: #7F8C8D; font-size: 0.85rem;">
                                                <?php echo htmlspecialchars($evento['descripcion']); ?>
                                            </p>
                                        <?php endif; ?>
                                        <span class="event-time" style="font-size: 0.8rem; color: #95A5A6; font-weight: bold;">
                                            <i class="fa-solid fa-clock"></i> 
                                            <?php echo ($hora != '00:00') ? $hora : 'Todo el día'; ?>
                                        </span>
                                    </div>
                                </div>

                                <div>
                                    <a href="guardar_evento_rapido.php?accion=eliminar&id=<?php echo $evento['id_evento']; ?>" 
                                       style="color: #E74C3C; background-color: #FDEDEC; padding: 8px 11px; border-radius: 4px; font-size: 0.9rem; text-decoration: none; display: inline-block; transition: all 0.2s;"
                                       onclick="return confirm('¿Estás seguro de que deseas eliminar este evento del calendario?');"
                                       onmouseover="this.style.backgroundColor='#E74C3C'; this.style.color='white';" 
                                       onmouseout="this.style.backgroundColor='#FDEDEC'; this.style.color='#E74C3C';">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </div>

                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li style="list-style: none; text-align: center; padding: 1.5rem; color: #7F8C8D;">
                            <i class="fa-solid fa-circle-check" style="font-size: 2rem; color: #2ECC71; margin-bottom: 0.5rem; display: block;"></i>
                            No tienes tareas pendientes.
                        </li>
                    <?php endif; ?>
                </ul>
            </section>

            <section class="card card-progreso">
                <h2><i class="fa-solid fa-chart-pie"></i> Progreso General</h2>
                <div class="progress-container">
                    <div class="progress-stats">
                        <div class="stat">
                            <span class="stat-label">Completadas</span>
                            <span class="stat-value"><?php echo $completas_tareas; ?></span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Totales</span>
                            <span class="stat-value"><?php echo $total_tareas; ?></span>
                        </div>
                    </div>
                    <div class="progress-bar-wrapper">
                        <div class="progress-bar" style="width: <?php echo $porcentaje; ?>%">
                            <span class="progress-text"><?php echo $porcentaje; ?>%</span>
                        </div>
                    </div>
                </div>
            </section>
<section class="card card-eventos full-width">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h2><i class="fa-solid fa-calendar-days"></i> Próximos Eventos</h2>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <button class="btn-agregar" onclick="abrirModalEvento()" style="padding: 6px 12px; font-size: 0.85rem; background-color: #3498DB;">
                            <i class="fa-solid fa-plus"></i> Agendar Evento
                        </button>
                        <a href="calendario.php" class="ver-mas">Ver calendario →</a>
                    </div>
                </div>
                
                <div id="modalEventoRapido" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
                    <div style="background-color: #fff; padding: 20px; border-radius: 8px; width: 90%; max-width: 450px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); position: relative;">
                        
                        <h3 style="margin-top: 0; color: #2C3E50; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-calendar-plus" style="color: #3498DB;"></i> Nuevo Evento Rápido
                        </h3>
                        
                        <form action="guardar_evento_rapido.php" method="POST" style="display: flex; flex-direction: column; gap: 1rem; margin-top: 1rem; text-align: left;">
                            <div>
                                <label style="display: block; margin-bottom: 0.3rem; font-weight: bold; font-size: 0.9rem; color: #34495E;">Título del Evento:</label>
                                <input type="text" name="titulo" required placeholder="Ej: Examen de Redes" style="width: 100%; padding: 8px; border: 1px solid #BDC3C7; border-radius: 4px; box-sizing: border-box;">
                            </div>
                            
                            <div>
                                <label style="display: block; margin-bottom: 0.3rem; font-weight: bold; font-size: 0.9rem; color: #34495E;">Descripción (Opcional):</label>
                                <textarea name="descripcion" rows="2" placeholder="Detalles o temas a estudiar..." style="width: 100%; padding: 8px; border: 1px solid #BDC3C7; border-radius: 4px; box-sizing: border-box; resize: none;"></textarea>
                            </div>
                            
                            <div style="display: flex; gap: 10px;">
                                <div style="flex: 1;">
                                    <label style="display: block; margin-bottom: 0.3rem; font-weight: bold; font-size: 0.9rem; color: #34495E;">Fecha y Hora:</label>
                                    <input type="datetime-local" name="fecha_evento" required style="width: 100%; padding: 8px; border: 1px solid #BDC3C7; border-radius: 4px; box-sizing: border-box;">
                                </div>
                                <div style="width: 90px;">
                                    <label style="display: block; margin-bottom: 0.3rem; font-weight: bold; font-size: 0.9rem; color: #34495E;">Color:</label>
                                    <input type="color" name="color" value="#3498DB" style="width: 100%; height: 38px; padding: 2px; border: 1px solid #BDC3C7; border-radius: 4px; background: #fff; cursor: pointer; box-sizing: border-box;">
                                </div>
                            </div>
                            
                            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 0.5rem;">
                                <button type="button" onclick="cerrarModalEvento()" style="background-color: #95A5A6; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; font-weight: bold;">Cancelar</button>
                                <button type="submit" style="background-color: #2ECC71; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; font-weight: bold;">Guardar Evento</button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (count($listado_eventos) > 0): ?>
                    <div class="events-grid">
                        <?php foreach ($listado_eventos as $evento): 
                            $dia = date("d", strtotime($evento['fecha_evento']));
                            $mes = strtoupper(date("M", strtotime($evento['fecha_evento'])));
                            $hora = date("H:i", strtotime($evento['fecha_evento']));
                            
                            // Color dinámico de borde según la categoría del evento
                            $color_evento = !empty($evento['color']) ? $evento['color'] : '#E74C3C';
                        ?>
                            <div class="event-item" style="border-left: 5px solid <?php echo $color_evento; ?>; display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #FFF; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); margin-bottom: 0.8rem;">
                                <div class="event-date-box" style="background-color: <?php echo $color_evento; ?>; color: white; padding: 8px; border-radius: 6px; text-align: center; min-width: 55px;">
                                    <span class="month" style="display: block; font-size: 0.75rem; text-transform: uppercase; opacity: 0.9; font-weight: bold;"><?php echo $mes; ?></span>
                                    <span class="day" style="display: block; font-size: 1.3rem; font-weight: bold; line-height: 1.1;"><?php echo $dia; ?></span>
                                </div>
                                <div class="event-details" style="text-align: left; flex: 1;">
                                    <h3 style="margin: 0 0 0.2rem 0; color: #2C3E50; font-size: 1.05rem;"><?php echo htmlspecialchars($evento['titulo']); ?></h3>
                                    <?php if (!empty($evento['descripcion'])): ?>
                                        <p style="margin: 0 0 0.4rem 0; color: #7F8C8D; font-size: 0.85rem;"><?php echo htmlspecialchars($evento['descripcion']); ?></p>
                                    <?php endif; ?>
                                    <span class="event-time" style="font-size: 0.8rem; color: #95A5A6; font-weight: bold;"><i class="fa-solid fa-clock"></i> <?php echo $hora; ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="text-align: center; padding: 2rem; color: #7F8C8D;">
                        <i class="fa-solid fa-calendar" style="font-size: 2.5rem; color: #BDC3C7; margin-bottom: 0.8rem;"></i>
                        <p style="margin: 0;">No hay eventos programados próximamente.</p>
                    </div>
                <?php endif; ?>
            </section>

        </div>
    </main>

    <script src="script.js"></script>
    <script>
        function abrirModalEvento() {
            const modal = document.getElementById('modalEventoRapido');
            modal.style.display = 'flex';
        }

        function cerrarModalEvento() {
            const modal = document.getElementById('modalEventoRapido');
            modal.style.display = 'none';
        }

        // Cierra el formulario si el usuario da un clic afuera del cuadro blanco
        window.onclick = function(event) {
            const modal = document.getElementById('modalEventoRapido');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>