<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (isLoggedIn()) {
    header("Location: ../index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id_user, username, email, password_hash, role FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] == 'artist') {
                $artist_stmt = $conn->prepare("SELECT id_artist FROM artists WHERE users_id_user = ?");
                $artist_stmt->bind_param("i", $user['id_user']);
                $artist_stmt->execute();
                $artist_result = $artist_stmt->get_result();
                if ($artist_row = $artist_result->fetch_assoc()) {
                    $_SESSION['artist_id'] = $artist_row['id_artist'];
                }
            }
            header("Location: ../index.php");
            exit();
        } else {
            $error = "Contraseña incorrecta.";
        }
    } else {
        $error = "Usuario no encontrado.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - LiveConcert</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <a href="../index.php" class="back-home">← Volver al inicio</a>
        
        <div class="auth-header">
            <span class="auth-logo">🎸 LiveConcert</span>
            <h1>¡Qué bueno verte de nuevo!</h1>
            <p>Ingresa tus datos para acceder a los mejores conciertos.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-error">
                <span>⚠️</span> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label for="username">Usuario o correo electrónico</label>
                <input type="text" id="username" name="username" placeholder="ejemplo@correo.com" required autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primary w-full">Ingresar a la plataforma</button>
        </form>

        <p class="auth-footer">¿No tienes cuenta? <a href="register.php">Regístrate aquí</a></p>
    </div>
</body>
</html>