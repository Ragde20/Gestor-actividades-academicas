<?php
session_start();

// Si ya está logueado, redirige al dashboard
if (isset($_SESSION['id_usuario'])) {
    header('Location: index.php');
    exit;
}

include 'conexion.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $contraseña = isset($_POST['contraseña']) ? $_POST['contraseña'] : '';
    $confirmar = isset($_POST['confirmar']) ? $_POST['confirmar'] : '';
    
    // Validación de campos vacíos
    if (empty($nombre) || empty($email) || empty($contraseña) || empty($confirmar)) {
        $error = '❌ Por favor completa todos los campos';
    } 
    // Validación de email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = '❌ El email no es válido';
    }
    // Validación de longitud de contraseña
    elseif (strlen($contraseña) < 6) {
        $error = '❌ La contraseña debe tener al menos 6 caracteres';
    } 
    // Validación de coincidencia de contraseñas
    elseif ($contraseña !== $confirmar) {
        $error = '❌ Las contraseñas no coinciden';
    } 
    else {
        // Verificar si el email ya existe
        $stmt = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE correo = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = '❌ El email ya está registrado en el sistema';
            $stmt->close();
        } else {
            $stmt->close();
            
            // Crear usuario nuevo
            $contraseña_hash = password_hash($contraseña, PASSWORD_BCRYPT);
            $stmt = $conexion->prepare("INSERT INTO usuarios (nombre, correo, contrasenia) VALUES (?, ?, ?)");
            
            if ($stmt) {
                $stmt->bind_param("sss", $nombre, $email, $contraseña_hash);
                
                if ($stmt->execute()) {
                    $id_nuevo = $stmt->insert_id;
                    $stmt->close();
                    
                    // Iniciar sesión con el nuevo usuario
                    $_SESSION['id_usuario'] = $id_nuevo;
                    $_SESSION['nombre'] = $nombre;
                    
                    $success = '✅ ¡Cuenta creada exitosamente! Redirigiendo...';
                    
                    // Redirigir después de 2 segundos
                    header('Refresh: 2; url=index.php');
                } else {
                    $error = '❌ Error al registrar la cuenta: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $error = '❌ Error en la consulta: ' . $conexion->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - EduTask</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-green: #2ECC71;
            --primary-blue: #3498DB;
            --bg-dark: #2C3E50;
            --soft-red: #E74C3C;
            --bg-light: #F8F9FA;
            --text-dark: #333333;
            --text-muted: #7F8C8D;
            --border-color: #E2E8F0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 50%, var(--bg-dark) 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 1rem;
        }

        .registro-container {
            background: white;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.25);
            width: 100%;
            max-width: 450px;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .registro-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .registro-header h1 {
            font-size: 2rem;
            color: var(--bg-dark);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            font-weight: 700;
        }

        .registro-header h1 i {
            color: var(--primary-green);
            font-size: 2.2rem;
        }

        .registro-header p {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        /* MENSAJES */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: slideDown 0.4s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-error {
            background-color: #FADBD8;
            color: #C0392B;
            border-left: 4px solid var(--soft-red);
        }

        .alert-success {
            background-color: #D5F4E6;
            color: #27AE60;
            border-left: 4px solid var(--primary-green);
        }

        .alert i {
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        /* FORMULARIO */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.6rem;
            color: var(--bg-dark);
            font-weight: 600;
            font-size: 0.95rem;
        }

        .form-group input {
            width: 100%;
            padding: 0.9rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: var(--bg-light);
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary-green);
            background-color: white;
            box-shadow: 0 0 0 4px rgba(46, 204, 113, 0.1);
        }

        .form-group input:hover {
            border-color: var(--primary-green);
        }

        .password-info {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 0.4rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .password-info i {
            color: var(--primary-blue);
        }

        /* BOTÓN */
        .btn-registro {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, var(--primary-green) 0%, #27AE60 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1.05rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 4px 12px rgba(46, 204, 113, 0.3);
        }

        .btn-registro:hover {
            background: linear-gradient(135deg, #27AE60 0%, #1E8449 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 204, 113, 0.4);
        }

        .btn-registro:active {
            transform: translateY(0);
            box-shadow: 0 2px 8px rgba(46, 204, 113, 0.3);
        }

        /* FOOTER */
        .registro-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-color);
        }

        .registro-footer p {
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }

        .registro-footer a {
            color: var(--primary-green);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .registro-footer a:hover {
            color: #27AE60;
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .registro-container {
                padding: 2rem 1.5rem;
            }

            .registro-header h1 {
                font-size: 1.6rem;
            }

            .form-group input {
                padding: 0.8rem;
                font-size: 0.95rem;
            }

            .btn-registro {
                padding: 0.9rem;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>

    <div class="registro-container">
        <div class="registro-header">
            <h1>
                <i class="fa-solid fa-user-plus"></i> 
                Crear Cuenta
            </h1>
            <p>Únete a EduTask y organiza tus tareas académicas</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-check-circle"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="registro.php">
            
            <div class="form-group">
                <label for="nombre">
                    <i class="fa-solid fa-user" style="color: var(--primary-blue); margin-right: 0.5rem;"></i>
                    Nombre Completo
                </label>
                <input 
                    type="text" 
                    id="nombre" 
                    name="nombre" 
                    placeholder="Juan Pérez"
                    required
                    minlength="3"
                    maxlength="100"
                >
            </div>

            <div class="form-group">
                <label for="email">
                    <i class="fa-solid fa-envelope" style="color: var(--primary-blue); margin-right: 0.5rem;"></i>
                    Email
                </label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    placeholder="tu.email@example.com"
                    required
                    maxlength="100"
                >
            </div>

            <div class="form-group">
                <label for="contraseña">
                    <i class="fa-solid fa-lock" style="color: var(--primary-blue); margin-right: 0.5rem;"></i>
                    Contraseña
                </label>
                <input 
                    type="password" 
                    id="contraseña" 
                    name="contraseña" 
                    placeholder="Mínimo 6 caracteres"
                    required
                    minlength="6"
                >
                <div class="password-info">
                    <i class="fa-solid fa-info-circle"></i>
                    Mínimo 6 caracteres
                </div>
            </div>

            <div class="form-group">
                <label for="confirmar">
                    <i class="fa-solid fa-lock" style="color: var(--primary-blue); margin-right: 0.5rem;"></i>
                    Confirmar Contraseña
                </label>
                <input 
                    type="password" 
                    id="confirmar" 
                    name="confirmar" 
                    placeholder="Repite tu contraseña"
                    required
                    minlength="6"
                >
            </div>

            <button type="submit" class="btn-registro">
                <i class="fa-solid fa-user-check"></i>
                Crear Cuenta
            </button>
        </form>

        <div class="registro-footer">
            <p>¿Ya tienes cuenta?</p>
            <a href="login.php">
                <i class="fa-solid fa-arrow-right"></i>
                Inicia sesión aquí
            </a>
        </div>
    </div>

    <script>
        const contraseña = document.getElementById('contraseña');
        const confirmar = document.getElementById('confirmar');

        confirmar.addEventListener('input', function() {
            if (contraseña.value !== confirmar.value) {
                confirmar.style.borderColor = '#E74C3C';
            } else if (contraseña.value.length >= 6) {
                confirmar.style.borderColor = '#2ECC71';
            }
        });
    </script>

</body>
</html>