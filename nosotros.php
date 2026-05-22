<?php
// 1. Incluimos tu archivo de conexión
include 'conexion.php';

// 2. Verificamos la sesión por seguridad
$id_usuario_sesion = verificarSesion();

// Mensaje para dar feedback al usuario si envía el formulario de contacto
$mensaje_feedback = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_contacto'])) {
    $nombre_remitente = trim($_POST['nombre_contacto']);
    $correo_remitente = trim($_POST['correo_contacto']);
    $mensaje_remitente = trim($_POST['mensaje_contacto']);

    // Aquí simulamos la recepción del mensaje (en un sistema real se guardaría en la BD o enviaría por correo)
    if (!empty($nombre_remitente) && !empty($correo_remitente) && !empty($mensaje_remitente)) {
        $mensaje_feedback = "✅ ¡Gracias, $nombre_remitente! Tu mensaje ha sido enviado con éxito. Nos pondremos en contacto contigo pronto.";
    } else {
        $mensaje_feedback = "❌ Por favor, llena todos los campos del formulario.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduTask - Sobre Nosotros & Contacto</title>
    <link rel="stylesheet" href="/Proyecto_Final/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <header class="navbar">
        <div class="logo">
            <i class="fa-solid fa-graduation-cap"></i> EduTask
        </div>
        <nav class="nav-links">
            <a href="nosotros.php" class="nav-link active">Nosotros</a>
            <a href="index.php" class="nav-link">Inicio</a>
            <a href="tareas.php" class="nav-link">Mis Tareas</a>
            <a href="calendario.php" class="nav-link">Calendario</a>
            <a href="perfil.php" class="nav-link">Perfil</a>
            <a href="logout.php" class="nav-link logout">Cerrar Sesión</a>
        </nav>
    </header>

    <main class="dashboard" style="max-width: 1100px; margin: 2rem auto; padding: 0 1rem;">
        
        <section class="welcome-section" style="margin-bottom: 2rem;">
            <div class="welcome-content" style="text-align: left;">
                <h1>👥 ¿Quiénes Somos?</h1>
                <p>Conoce al equipo detrás del desarrollo de EduTask y ponte en contacto con nosotros.</p>
            </div>
        </section>

        <?php if (!empty($mensaje_feedback)): ?>
            <div style="padding: 1rem; margin-bottom: 1.5rem; border-radius: 6px; background-color: #E8F8F5; color: #117864; font-weight: bold; text-align: left; border-left: 5px solid #1ABC9C;">
                <?php echo $mensaje_feedback; ?>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 2rem;">
            
            <section class="card" style="text-align: left; padding: 2rem; box-sizing: border-box;">
                <h2 style="color: #2C3E50; margin-bottom: 1rem;"><i class="fa-solid fa-rocket" style="color: #E74C3C;"></i> Nuestra Misión</h2>
                <p style="color: #7F8C8D; line-height: 1.6; font-size: 0.95rem; margin-bottom: 1.5rem;">
                    En <strong>EduTask</strong>, creemos que la organización es la clave del éxito académico. Nuestro proyecto nació en el aula con el objetivo de diseñar una herramienta intuitiva, rápida y eficaz que permita a los estudiantes universitarios centralizar sus entregas, proyectos y exámenes en un solo lugar interactivo.
                </p>

                <h2 style="color: #2C3E50; margin-bottom: 1rem;"><i class="fa-solid fa-address-book" style="color: #3498DB;"></i> Datos de Contacto Directo</h2>
                <div style="display: flex; flex-direction: column; gap: 1rem; margin-top: 1rem; color: #34495E; font-size: 0.95rem;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fa-solid fa-envelope" style="color: #3498DB; font-size: 1.2rem; width: 25px;"></i>
                        <span>soporte@edutask.com</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fa-solid fa-phone" style="color: #2ECC71; font-size: 1.2rem; width: 25px;"></i>
                        <span>+52 (55) 1234-5678</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fa-solid fa-location-dot" style="color: #E74C3C; font-size: 1.2rem; width: 25px;"></i>
                        <span>Buap  #1537, México, Puebla</span>
                    </div>
                </div>

                <hr style="border: 0; border-top: 1px solid #E2E8F0; margin: 2rem 0;">
                <p style="font-size: 0.85rem; color: #BDC3C7; margin: 0; text-align: center;">Proyecto Final de Desarrollo Web © 2026</p>
            </section>

            <section class="card" style="text-align: left; padding: 2rem; box-sizing: border-box;">
                <h2 style="color: #2C3E50; margin-bottom: 0.5rem;"><i class="fa-solid fa-paper-plane" style="color: #2ECC71;"></i> Escríbenos</h2>
                <p style="color: #7F8C8D; font-size: 0.9rem; margin-bottom: 1.5rem;">¿Tienes alguna duda, sugerencia o encontraste un error en el sistema? Déjanos un mensaje.</p>
                
                <form action="nosotros.php" method="POST" style="display: flex; flex-direction: column; gap: 1.2rem;">
                    <div>
                        <label style="display: block; margin-bottom: 0.4rem; font-weight: bold; font-size: 0.9rem; color: #34495E;">Nombre Completo:</label>
                        <input type="text" name="nombre_contacto" required placeholder="Ej: Juan Pérez" style="width: 100%; padding: 10px; border: 1px solid #BDC3C7; border-radius: 4px; box-sizing: border-box;">
                    </div>

                    <div>
                        <label style="display: block; margin-bottom: 0.4rem; font-weight: bold; font-size: 0.9rem; color: #34495E;">Correo Electrónico:</label>
                        <input type="email" name="correo_contacto" required placeholder="juan.perez@example.com" style="width: 100%; padding: 10px; border: 1px solid #BDC3C7; border-radius: 4px; box-sizing: border-box;">
                    </div>

                    <div>
                        <label style="display: block; margin-bottom: 0.4rem; font-weight: bold; font-size: 0.9rem; color: #34495E;">Mensaje:</label>
                        <textarea name="mensaje_contacto" rows="4" required placeholder="Escribe aquí tus comentarios detallados..." style="width: 100%; padding: 10px; border: 1px solid #BDC3C7; border-radius: 4px; box-sizing: border-box; resize: none;"></textarea>
                    </div>

                    <button type="submit" name="btn_contacto" style="background-color: #3498DB; color: white; border: none; padding: 12px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 1rem; transition: background 0.2s;" onmouseover="this.style.backgroundColor='#2980B9';" onmouseout="this.style.backgroundColor='#3498DB';">
                        <i class="fa-solid fa-paper-plane"></i> Enviar Mensaje
                    </button>
                </form>
            </section>

        </div>

    </main>

</body>
</html>