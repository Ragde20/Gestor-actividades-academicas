<?php
include 'conexion.php';
$id_usuario_sesion = verificarSesion();

$mes = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('m');
$anio = isset($_GET['anio']) ? (int)$_GET['anio'] : (int)date('Y');

if ($mes < 1) { $mes = 12; $anio--; }
if ($mes > 12) { $mes = 1; $anio++; }

$primer_dia_mes = "$anio-$mes-01";
$ultimo_dia_mes = date("Y-m-t", strtotime($primer_dia_mes));

try {
    // 1. OBTENER EVENTOS (Rojo)
    $sql_eventos = "SELECT id_evento AS id, titulo, descripcion, fecha_evento AS fecha, 'evento' AS tipo 
                    FROM eventos 
                    WHERE id_usuario = ? AND fecha_evento BETWEEN ? AND ?";
    $stmt = ejecutarConsulta($conexion, $sql_eventos, [$id_usuario_sesion, $primer_dia_mes, $ultimo_dia_mes], "iss");
    $eventos = obtenerResultado($stmt);
    $stmt->close();

    // 2. OBTENER TAREAS (Azul)
    $sql_tareas = "SELECT id_tarea AS id, titulo, 'Entregar tarea' AS descripcion, fecha_entrega AS fecha, 'tarea' AS tipo 
                   FROM tareas 
                   WHERE id_usuario = ? AND fecha_entrega BETWEEN ? AND ? AND estado != 'Completada'";
    $stmt = ejecutarConsulta($conexion, $sql_tareas, [$id_usuario_sesion, $primer_dia_mes, $ultimo_dia_mes], "iss");
    $tareas = obtenerResultado($stmt);
    $stmt->close();

    $actividades_mes = array_merge($eventos, $tareas);

    $actividades_por_dia = [];
    foreach ($actividades_mes as $actividad) {
        $dia_actividad = (int)date('j', strtotime($actividad['fecha']));
        $actividades_por_dia[$dia_actividad][] = $actividad;
    }

} catch (Exception $e) {
    die("❌ Error al cargar el calendario: " . $e->getMessage());
}

$meses_es = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
    7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];

$total_dias_mes = date('t', strtotime($primer_dia_mes));
$dia_semana_inicio = date('w', strtotime($primer_dia_mes));
if (isset($_GET['accion']) && $_GET['accion'] === 'eliminar' && isset($_GET['id'])) {
    $id_evento = intval($_GET['id']);
    try {
        // Validación de seguridad: el evento debe pertenecer al usuario activo
        $sql_delete = "DELETE FROM eventos WHERE id_evento = ? AND id_usuario = ?";
        $stmt = ejecutarConsulta($conexion, $sql_delete, [$id_evento, $id_usuario_sesion], "ii");
        $stmt->close();
        
        // Redireccionamos para limpiar los parámetros de la URL y refrescar la tabla
        header("Location: calendario.php?mes=" . (isset($_GET['mes']) ? $_GET['mes'] : date('m')) . "&anio=" . (isset($_GET['anio']) ? $_GET['anio'] : date('Y')));
        exit();
    } catch (Exception $e) {
        die("❌ Error al eliminar el evento: " . $e->getMessage());
    }
}

// --- ACCIÓN 2: GUARDAR NUEVO EVENTO (Vía POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_guardar_evento'])) {
    $titulo = trim($_POST['titulo']);
    $descripcion = trim($_POST['descripcion']);
    $fecha_evento = $_POST['fecha_evento'];
    $color = $_POST['color'];

    // Extraemos mes y año del evento insertado para redirigir al usuario al mes correcto en la tabla
    $timestamp_envio = strtotime($fecha_evento);
    $mes_envio = date('m', $timestamp_envio);
    $anio_envio = date('Y', $timestamp_envio);

    try {
        $sql_insert = "INSERT INTO eventos (id_usuario, titulo, descripcion, fecha_evento, color) VALUES (?, ?, ?, ?, ?)";
        $stmt = ejecutarConsulta($conexion, $sql_insert, [$id_usuario_sesion, $titulo, $descripcion, $fecha_evento, $color], "issss");
        $stmt->close();
        
        header("Location: calendario.php?mes=$mes_envio&anio=$anio_envio");
        exit();
    } catch (Exception $e) {
        die("❌ Error al guardar el evento: " . $e->getMessage());
    }
}

// ==========================================
// CONFIGURACIÓN DE FECHAS PARA LA TABLA
// ==========================================
$mes = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('m');
$anio = isset($_GET['anio']) ? (int)$_GET['anio'] : (int)date('Y');

if ($mes < 1) { $mes = 12; $anio--; }
if ($mes > 12) { $mes = 1; $anio++; }

$primer_dia_mes = "$anio-$mes-01";
$ultimo_dia_mes = date("Y-m-t", strtotime($primer_dia_mes));

try {
    // 1. OBTENER EVENTOS (Usamos el color guardado dinámicamente)
    $sql_eventos = "SELECT id_evento AS id, titulo, descripcion, fecha_evento AS fecha, 'evento' AS tipo, color 
                    FROM eventos 
                    WHERE id_usuario = ? AND fecha_evento BETWEEN ? AND ?";
    $stmt = ejecutarConsulta($conexion, $sql_eventos, [$id_usuario_sesion, $primer_dia_mes, $ultimo_dia_mes], "iss");
    $eventos = obtenerResultado($stmt);
    $stmt->close();

    // 2. OBTENER TAREAS (Azul institucional)
    $sql_tareas = "SELECT id_tarea AS id, titulo, 'Entregar tarea' AS descripcion, fecha_entrega AS fecha, 'tarea' AS tipo, '#3498DB' AS color 
                   FROM tareas 
                   WHERE id_usuario = ? AND fecha_entrega BETWEEN ? AND ? AND estado != 'Completada'";
    $stmt = ejecutarConsulta($conexion, $sql_tareas, [$id_usuario_sesion, $primer_dia_mes, $ultimo_dia_mes], "iss");
    $tareas = obtenerResultado($stmt);
    $stmt->close();

    $actividades_mes = array_merge($eventos, $tareas);

    $actividades_por_dia = [];
    foreach ($actividades_mes as $actividad) {
        $dia_actividad = (int)date('j', strtotime($actividad['fecha']));
        $actividades_por_dia[$dia_actividad][] = $actividad;
    }

    // EXTRA: CONSULTA PARA EL PANEL DE GESTIÓN (Lista lateral en el modal)
    $sql_todos_eventos = "SELECT id_evento, titulo, descripcion, fecha_evento, color 
                          FROM eventos 
                          WHERE id_usuario = ? AND fecha_evento >= CURDATE()
                          ORDER BY fecha_evento ASC";
    $stmt_todos = ejecutarConsulta($conexion, $sql_todos_eventos, [$id_usuario_sesion], "i");
    $listado_gestion_eventos = obtenerResultado($stmt_todos);
    $stmt_todos->close();

} catch (Exception $e) {
    die("❌ Error al cargar el calendario: " . $e->getMessage());
}

$meses_es = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
    7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];

$total_dias_mes = date('t', strtotime($primer_dia_mes));
$dia_semana_inicio = date('w', strtotime($primer_dia_mes));
$dia_semana_inicio = ($dia_semana_inicio == 0) ? 7 : $dia_semana_inicio; 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduTask - Calendario en Tabla</title>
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
            <a href="calendario.php" class="nav-link active">Calendario</a>
            <a href="perfil.php" class="nav-link">Perfil</a>
            <a href="logout.php" class="nav-link logout">Cerrar Sesión</a>
        </nav>
    </header>

    <main class="dashboard">
        
        <section class="welcome-section">
            <div class="welcome-content" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1>📅 Agenda en Tabla</h1>
                    <p>Tus actividades escolares organizadas en una cuadrícula tradicional.</p>
                </div>
                <button class="btn-agregar" onclick="abrirModalGestion()" style="background-color: #2C3E50; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 6px; font-weight: bold; cursor: pointer;">
                    <i class="fa-solid fa-calendar-days"></i> Gestionar Eventos
                </button>
            </div>
        </section>

        <div class="calendar-navigation-bar" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; background: #FFF; padding: 1rem; border-radius: 8px; border: 1px solid #E2E8F0;">
            <a href="calendario.php?mes=<?php echo $mes - 1; ?>&anio=<?php echo $anio; ?>" style="text-decoration: none; color: #3498DB; font-weight: bold;"><i class="fa-solid fa-arrow-left"></i> Anterior</a>
            <h2 style="color: #2C3E50; margin: 0; font-size: 1.4rem;"><?php echo $meses_es[$mes] . " " . $anio; ?></h2>
            <a href="calendario.php?mes=<?php echo $mes + 1; ?>&anio=<?php echo $anio; ?>" style="text-decoration: none; color: #3498DB; font-weight: bold;">Siguiente <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <section class="card" style="padding: 1rem; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; table-layout: fixed;">
                <thead>
                    <tr style="background-color: #2C3E50; color: white;">
                        <th style="padding: 0.75rem; border: 1px solid #BDC3C7; width: 14.28%;">Lun</th>
                        <th style="padding: 0.75rem; border: 1px solid #BDC3C7; width: 14.28%;">Mar</th>
                        <th style="padding: 0.75rem; border: 1px solid #BDC3C7; width: 14.28%;">Mié</th>
                        <th style="padding: 0.75rem; border: 1px solid #BDC3C7; width: 14.28%;">Jue</th>
                        <th style="padding: 0.75rem; border: 1px solid #BDC3C7; width: 14.28%;">Vie</th>
                        <th style="padding: 0.75rem; border: 1px solid #BDC3C7; width: 14.28%;">Sáb</th>
                        <th style="padding: 0.75rem; border: 1px solid #BDC3C7; width: 14.28%;">Dom</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                    <?php
                    $columnas_dibujadas = 0;
                    for ($i = 1; $i < $dia_semana_inicio; $i++) {
                        echo '<td style="background-color: #F8F9FA; border: 1px solid #E2E8F0; vertical-align: top; height: 110px;"></td>';
                        $columnas_dibujadas++;
                    }

                    for ($dia = 1; $dia <= $total_dias_mes; $dia++) {
                        if ($columnas_dibujadas == 7) {
                            echo '</tr><tr>';
                            $columnas_dibujadas = 0;
                        }

                        $es_hoy = ($dia == (int)date('j') && $mes == (int)date('m') && $anio == (int)date('Y'));
                        $estilo_celda = $es_hoy ? 'background-color: #F4F9FD; border: 2px solid #3498DB;' : 'background-color: #FFFFFF; border: 1px solid #E2E8F0;';

                        echo '<td style="' . $estilo_celda . ' vertical-align: top; height: 110px; padding: 6px;">';
                        
                        if ($es_hoy) {
                            echo '<span style="font-weight: bold; background-color: #3498DB; color: white; padding: 2px 6px; border-radius: 4px; font-size: 0.9rem;">' . sprintf("%02d", $dia) . '</span>';
                        } else {
                            echo '<span style="font-weight: bold; color: #2C3E50; font-size: 0.9rem;">' . sprintf("%02d", $dia) . '</span>';
                        }

                        if (isset($actividades_por_dia[$dia])) {
                            echo '<div style="margin-top: 6px; display: flex; flex-direction: column; gap: 4px; max-height: 75px; overflow-y: auto;">';
                            foreach ($actividades_por_dia[$dia] as $act) {
                                if ($act['tipo'] == 'tarea') {
                                    $bg_color = '#EBF5FB'; $text_color = '#2471A3'; $border = '3px solid #3498DB'; $ico = 'fa-file-signature';
                                } else {
                                    // Dinámico: Usa el color personalizado guardado de la BD para el fondo ligero
                                    $color_base = !empty($act['color']) ? $act['color'] : '#E74C3C';
                                    $bg_color = $color_base . '15'; // Agrega opacidad hexadecimal
                                    $text_color = $color_base;
                                    $border = '3px solid ' . $color_base;
                                    $ico = 'fa-thumbtack';
                                }

                                echo '<div title="' . htmlspecialchars($act['descripcion']) . '" style="background-color: '.$bg_color.'; color: '.$text_color.'; border-left: '.$border.'; font-size: 0.7rem; padding: 3px 5px; border-radius: 3px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; align-items: center; gap: 3px;">';
                                echo '<i class="fa-solid ' . $ico . '"></i> ' . htmlspecialchars($act['titulo']);
                                echo '</div>';
                            }
                            echo '</div>';
                        }

                        echo '</td>';
                        $columnas_dibujadas++;
                    }

                    while ($columnas_dibujadas < 7) {
                        echo '<td style="background-color: #F8F9FA; border: 1px solid #E2E8F0; vertical-align: top; height: 110px;"></td>';
                        $columnas_dibujadas++;
                    }
                    ?>
                    </tr>
                </tbody>
            </table>
        </section>
    </main>

    <div id="modalGestion" style="display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
        <div style="background-color: #fff; padding: 25px; border-radius: 8px; width: 95%; max-width: 900px; max-height: 85vh; box-shadow: 0 4px 25px rgba(0,0,0,0.3); position: relative; display: flex; flex-direction: column; gap: 1rem; overflow: hidden;">
            
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #E2E8F0; padding-bottom: 0.5rem;">
                <h2 style="margin: 0; color: #2C3E50; font-size: 1.4rem;"><i class="fa-solid fa-sliders"></i> Panel de Control de Eventos</h2>
                <button onclick="cerrarModalGestion()" style="background: none; border: none; font-size: 1.5rem; color: #95A5A6; cursor: pointer;"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; overflow: hidden; height: 100%;">
                
                <div style="text-align: left; border-right: 1px solid #E2E8F0; padding-right: 1.5rem;">
                    <h3 style="margin-top: 0; color: #3498DB; font-size: 1.1rem;"><i class="fa-solid fa-plus"></i> Crear Nuevo Evento</h3>
                    
                    <form action="calendario.php" method="POST" style="display: flex; flex-direction: column; gap: 1rem; margin-top: 0.8rem;">
                        <div>
                            <label style="display: block; margin-bottom: 0.3rem; font-weight: bold; font-size: 0.85rem; color: #34495E;">Título del Evento:</label>
                            <input type="text" name="titulo" required placeholder="Ej: Proyecto de Sistemas" style="width: 100%; padding: 8px; border: 1px solid #BDC3C7; border-radius: 4px; box-sizing: border-box;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 0.3rem; font-weight: bold; font-size: 0.85rem; color: #34495E;">Descripción:</label>
                            <textarea name="descripcion" rows="2" placeholder="Detalles extra..." style="width: 100%; padding: 8px; border: 1px solid #BDC3C7; border-radius: 4px; box-sizing: border-box; resize: none;"></textarea>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <div style="flex: 1;">
                                <label style="display: block; margin-bottom: 0.3rem; font-weight: bold; font-size: 0.85rem; color: #34495E;">Fecha y Hora:</label>
                                <input type="datetime-local" name="fecha_evento" required style="width: 100%; padding: 8px; border: 1px solid #BDC3C7; border-radius: 4px; box-sizing: border-box;">
                            </div>
                            <div style="width: 80px;">
                                <label style="display: block; margin-bottom: 0.3rem; font-weight: bold; font-size: 0.85rem; color: #34495E;">Color/Tag:</label>
                                <input type="color" name="color" value="#E74C3C" style="width: 100%; height: 36px; padding: 2px; border: 1px solid #BDC3C7; border-radius: 4px; background: #fff; cursor: pointer; box-sizing: border-box;">
                            </div>
                        </div>
                        <button type="submit" name="btn_guardar_evento" style="background-color: #2ECC71; color: white; border: none; padding: 10px; border-radius: 4px; font-weight: bold; cursor: pointer; margin-top: 0.5rem;"><i class="fa-solid fa-floppy-disk"></i> Registrar en Agenda</button>
                    </form>
                </div>

                <div style="text-align: left; display: flex; flex-direction: column; overflow: hidden;">
                    <h3 style="margin-top: 0; color: #2C3E50; font-size: 1.1rem;"><i class="fa-solid fa-list-check"></i> Próximos Eventos Activos</h3>
                    
                    <div style="overflow-y: auto; flex: 1; margin-top: 0.8rem; padding-right: 5px; display: flex; flex-direction: column; gap: 0.8rem;">
                        <?php if (count($listado_gestion_eventos) > 0): ?>
                            <?php foreach ($listado_gestion_eventos as $ev_g): 
                                $ts_g = strtotime($ev_g['fecha_evento']);
                                $color_tag = !empty($ev_g['color']) ? $ev_g['color'] : '#3498DB';
                            ?>
                                <div style="border-left: 5px solid <?php echo $color_tag; ?>; background-color: #F8F9FA; padding: 8px 12px; border-radius: 4px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                                    <div style="flex: 1; padding-right: 10px;">
                                        <h4 style="margin: 0; font-size: 0.95rem; color: #2C3E50;"><?php echo htmlspecialchars($ev_g['titulo']); ?></h4>
                                        <small style="color: #7F8C8D; font-weight: 600; display: block; margin-top: 2px;">
                                            <i class="fa-solid fa-clock"></i> <?php echo date("d M, H:i", $ts_g); ?>
                                        </small>
                                    </div>
                                    <a href="calendario.php?accion=eliminar&id=<?php echo $ev_g['id_evento']; ?>&mes=<?php echo $mes; ?>&anio=<?php echo $anio; ?>" 
                                       onclick="return confirm('¿Seguro que deseas eliminar este evento permanentemente?');"
                                       style="color: #E74C3C; background: #FDEDEC; padding: 6px 9px; border-radius: 4px; text-decoration: none; font-size: 0.85rem;"
                                       title="Eliminar Evento">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; color: #95A5A6; padding-top: 2rem; font-size: 0.9rem;">
                                <i class="fa-solid fa-calendar-xmark" style="font-size: 2rem; display: block; margin-bottom: 0.5rem; color: #BDC3C7;"></i>
                                No hay eventos futuros registrados.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        function abrirModalGestion() {
            document.getElementById('modalGestion').style.display = 'flex';
        }

        function cerrarModalGestion() {
            document.getElementById('modalGestion').style.display = 'none';
        }

        // Cierra el panel si se da clic fuera del recuadro blanco
        window.onclick = function(event) {
            const modal = document.getElementById('modalGestion');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
    <script src="/Proyecto_Final/script.js"></script>
</body>
</html>