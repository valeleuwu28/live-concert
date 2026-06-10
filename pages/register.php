<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (isLoggedIn()) {
    header("Location: ../index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = sanitize($_POST['role']);
    $bio = sanitize($_POST['bio']);
    $birth_date = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;

    // Variables para artista
    $artist_name = isset($_POST['artist_name']) ? sanitize($_POST['artist_name']) : '';
    $genre = isset($_POST['genre']) ? sanitize($_POST['genre']) : '';

    if ($password !== $confirm_password) {
        $error = "Las contraseñas no coinciden.";
    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } else {
        // Verificar si usuario o email ya existen
        $check = $conn->prepare("SELECT id_user FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $error = "El nombre de usuario o correo ya está registrado.";
        } else {
            // --- Subir foto de perfil ---
            $profile_picture = 'uploads/avatars/default_avatar.jpg'; // valor por defecto
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/avatars/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($ext, $allowed)) {
                    if ($_FILES['profile_picture']['size'] <= 2 * 1024 * 1024) { // 2MB max
                        $new_filename = 'avatar_' . uniqid() . '_' . time() . '.' . $ext;
                        $destination = $upload_dir . $new_filename;
                        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $destination)) {
                            $profile_picture = 'uploads/avatars/' . $new_filename;
                        } else {
                            $error = "Error al mover la imagen de perfil.";
                        }
                    } else {
                        $error = "La imagen de perfil no debe superar los 2MB.";
                    }
                } else {
                    $error = "Formato de imagen no permitido. Usa JPG, PNG o WEBP.";
                }
            }

            if (!$error) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                // Insert incluyendo birth_date
                $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, role, bio, profile_picture, birth_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssss", $username, $email, $password_hash, $role, $bio, $profile_picture, $birth_date);
                if ($stmt->execute()) {
                    $user_id = $conn->insert_id;
                    if ($role == 'artist') {
                        $stmt2 = $conn->prepare("INSERT INTO artists (users_id_user, artist_name, genre) VALUES (?, ?, ?)");
                        $stmt2->bind_param("iss", $user_id, $artist_name, $genre);
                        $stmt2->execute();
                    }
                    $success = "Registro exitoso. Ahora puedes iniciar sesión.";
                    $_POST = []; // Limpiar formulario
                } else {
                    $error = "Error al registrar: " . $conn->error;
                }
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
    <title>Registro - LiveConcert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/register.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <a href="../index.php" class="back-home">← Volver al inicio</a>
        
        <div class="auth-header">
            <span class="auth-logo">LiveConcert</span>
            <h1>Crea tu cuenta</h1>
            <p>Únete a la plataforma definitiva de streaming para conciertos en vivo.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-box error">
                <span class="alert-icon">⚠️</span>
                <p><?php echo $error; ?></p>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert-box success">
                <span class="alert-icon">✨</span>
                <p><?php echo $success; ?> <a href="login.php" class="alert-link">Iniciar sesión ahora</a></p>
            </div>
        <?php else: ?>
            <form method="POST" action="" class="auth-form" enctype="multipart/form-data">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Nombre de usuario</label>
                        <input type="text" name="username" required value="<?php echo $_POST['username'] ?? ''; ?>" placeholder="username123">
                    </div>
                    
                    <div class="form-group">
                        <label>Correo electrónico</label>
                        <input type="email" name="email" required value="<?php echo $_POST['email'] ?? ''; ?>" placeholder="tu@correo.com">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Contraseña</label>
                        <input type="password" name="password" required placeholder="Mínimo 6 caracteres">
                    </div>
                    
                    <div class="form-group">
                        <label>Confirmar contraseña</label>
                        <input type="password" name="confirm_password" required placeholder="Repite tu contraseña">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Fecha de nacimiento</label>
                        <input type="date" name="birth_date" value="<?php echo $_POST['birth_date'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Tipo de cuenta</label>
                        <div class="select-wrapper">
                            <select name="role" id="role" required>
                                <option value="fan" <?php echo (isset($_POST['role']) && $_POST['role'] == 'fan') ? 'selected' : ''; ?>>Fan (Espectador)</option>
                                <option value="artist" <?php echo (isset($_POST['role']) && $_POST['role'] == 'artist') ? 'selected' : ''; ?>>Artista (Músico)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div id="artist_fields" class="artist-collapsible">
                    <div class="artist-fields-inside">
                        <h3>Información de tu Perfil Artístico</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Nombre artístico</label>
                                <input type="text" name="artist_name" value="<?php echo $_POST['artist_name'] ?? ''; ?>" placeholder="Ej. Neon Pulse">
                            </div>
                            <div class="form-group">
                                <label>Género musical</label>
                                <input type="text" name="genre" value="<?php echo $_POST['genre'] ?? ''; ?>" placeholder="Ej. Synthwave, Rock">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Biografía corta</label>
                    <textarea name="bio" rows="3" placeholder="Cuéntale a la comunidad quién eres..."><?php echo $_POST['bio'] ?? ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label>Foto de perfil</label>
                    <div class="file-drop-area">
                        <input type="file" name="profile_picture" id="profile_picture" accept="image/jpeg,image/png,image/webp">
                        <span class="file-msg">Subir archivo (JPG, PNG o WEBP. Máx 2MB)</span>
                    </div>
                </div>

                <button type="submit" class="btn-primary-submit">Crear Cuenta</button>
            </form>

            <div class="auth-footer">
                ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        const roleSelect = document.getElementById('role');
        const artistFields = document.getElementById('artist_fields');

        function toggleArtistFields() {
            if (roleSelect.value === 'artist') {
                artistFields.classList.add('expanded');
            } else {
                artistFields.classList.remove('expanded');
            }
        }

        roleSelect.addEventListener('change', toggleArtistFields);
        // Disparar en la carga por si vuelve con datos de validación POST
        document.addEventListener('DOMContentLoaded', toggleArtistFields);

        // Feedback visual simple para el input de tipo archivo
        const fileInput = document.getElementById('profile_picture');
        const fileMsg = document.querySelector('.file-msg');
        fileInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                fileMsg.textContent = `Archivo seleccionado: ${this.files[0].name}`;
                fileMsg.style.color = '#00ffcc';
            }
        });
    </script>
</body>
</html>