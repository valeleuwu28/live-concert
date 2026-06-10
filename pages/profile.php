<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin(); // Solo usuarios logueados

$user_id = $_SESSION['user_id'];
$is_artist = ($_SESSION['role'] == 'artist');

// Obtener datos del usuario
$stmt = $conn->prepare("SELECT id_user, username, email, bio, profile_picture, birth_date, created_at FROM users WHERE id_user = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) die("Usuario no encontrado.");

// Si es artista, obtener datos adicionales
$artist_data = null;
if ($is_artist) {
    $artist_stmt = $conn->prepare("SELECT id_artist, artist_name, genre, banner_image FROM artists WHERE users_id_user = ?");
    $artist_stmt->bind_param("i", $user_id);
    $artist_stmt->execute();
    $artist_data = $artist_stmt->get_result()->fetch_assoc();
    if (!$artist_data) die("Datos de artista no encontrados.");
}

$message = '';
$message_type = ''; // 'success' o 'error'

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $new_username = sanitize($_POST['username']);
    $new_bio = sanitize($_POST['bio']);
    
    // Validar que el username no esté en uso por otro usuario
    $check = $conn->prepare("SELECT id_user FROM users WHERE username = ? AND id_user != ?");
    $check->bind_param("si", $new_username, $user_id);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        $message = "El nombre de usuario ya está en uso por otra cuenta.";
        $message_type = 'error';
    } else {
        // Actualizar username y bio
        $update_user = $conn->prepare("UPDATE users SET username = ?, bio = ? WHERE id_user = ?");
        $update_user->bind_param("ssi", $new_username, $new_bio, $user_id);
        if ($update_user->execute()) {
            $_SESSION['username'] = $new_username;
            $user['username'] = $new_username;
            $user['bio'] = $new_bio;
            $message = "Perfil actualizado correctamente.";
            $message_type = 'success';
        } else {
            $message = "Error crítico al actualizar los datos en la base de datos.";
            $message_type = 'error';
        }
    }
    
    // Procesar foto de perfil
    if ($message_type !== 'error' && isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/avatars/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($ext, $allowed) && $_FILES['profile_picture']['size'] <= 2 * 1024 * 1024) {
            $filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_dir . $filename)) {
                $avatar_path = 'uploads/avatars/' . $filename;
                $update_avatar = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id_user = ?");
                $update_avatar->bind_param("si", $avatar_path, $user_id);
                if ($update_avatar->execute()) {
                    $user['profile_picture'] = $avatar_path;
                    $message = "Perfil y avatar actualizados con éxito.";
                }
            }
        } else {
            $message = "La imagen de perfil debe ser JPG, PNG o WEBP y menor a 2MB.";
            $message_type = 'error';
        }
    }
    
    // Si es artista, procesar campos adicionales y banner
    if ($is_artist && $message_type !== 'error' && isset($_POST['artist_name'])) {
        $artist_name = sanitize($_POST['artist_name']);
        $genre = sanitize($_POST['genre']);
        $update_artist = $conn->prepare("UPDATE artists SET artist_name = ?, genre = ? WHERE id_artist = ?");
        $update_artist->bind_param("ssi", $artist_name, $genre, $artist_data['id_artist']);
        $update_artist->execute();
        $artist_data['artist_name'] = $artist_name;
        $artist_data['genre'] = $genre;
        
        // Banner corporativo/artístico
        if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/banners/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $ext = strtolower(pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                $filename = 'banner_' . $artist_data['id_artist'] . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $upload_dir . $filename)) {
                    $banner_path = 'uploads/banners/' . $filename;
                    $update_banner = $conn->prepare("UPDATE artists SET banner_image = ? WHERE id_artist = ?");
                    $update_banner->bind_param("si", $banner_path, $artist_data['id_artist']);
                    $update_banner->execute();
                    $artist_data['banner_image'] = $banner_path;
                }
            }
        }
    }
}
$back_to_dashboard = ($is_artist) ? 'artist/dashboard.php' : 'fan/dashboard.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - LiveConcert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/porfile.css">
</head>
<body class="profile-page">
<div class="profile-wrapper">

   <div class="navigation-box">
        <a href="<?php echo $back_to_dashboard; ?>" class="back-link">← Volver al panel de control</a>
    </div>

    <div class="profile-card">
        <div class="profile-cover" style="background-image: url('../<?php echo ($is_artist && !empty($artist_data['banner_image'])) ? $artist_data['banner_image'] : 'assets/images/default_banner.jpg'; ?>');"></div>
        
        <div class="profile-avatar-row">
            <div class="avatar-holder">
                <img src="../<?php echo $user['profile_picture'] ?: 'uploads/avatars/default_avatar.jpg'; ?>" alt="Avatar">
                <span class="role-badge <?php echo $is_artist ? 'artist' : 'fan'; ?>">
                    <?php echo $is_artist ? '🎤 Artista' : '⚡ Fan'; ?>
                </span>
            </div>
        </div>
        
        <div class="profile-info-block">
            <div class="meta-main">
                <h1><?php echo htmlspecialchars($user['username']); ?></h1>
                <?php if ($is_artist): ?>
                    <p class="artist-brand">🎨 <strong><?php echo htmlspecialchars($artist_data['artist_name']); ?></strong> · <span class="genre-tag"><?php echo htmlspecialchars($artist_data['genre']); ?></span></p>
                <?php endif; ?>
            </div>
            
            <div class="meta-details">
                <p class="bio-text"><?php echo !empty($user['bio']) ? nl2br(htmlspecialchars($user['bio'])) : '<i>Sin descripción en la biografía.</i>'; ?></p>
                
                <div class="timeline-badges">
                    <span class="timeline-item">📅 Miembro desde: <?php echo date('d/m/Y', strtotime($user['created_at'])); ?></span>
                    <?php if ($user['birth_date']): ?>
                        <span class="timeline-item">🎂 Nacimiento: <?php echo date('d/m/Y', strtotime($user['birth_date'])); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($is_artist): ?>
                <?php
                $total_streams = $conn->query("SELECT COUNT(*) as total FROM live_streams WHERE artists_id_artist = " . $artist_data['id_artist'])->fetch_assoc()['total'];
                $total_vods = $conn->query("SELECT COUNT(*) as total FROM vod_videos WHERE artists_id_artist = " . $artist_data['id_artist'])->fetch_assoc()['total'];
                $total_views = $conn->query("SELECT SUM(views) as total FROM live_streams WHERE artists_id_artist = " . $artist_data['id_artist'])->fetch_assoc()['total'] ?? 0;
                ?>
                <div class="artist-counters">
                    <div class="counter-box">
                        <span class="count-num"><?php echo $total_streams; ?></span>
                        <span class="count-tag">Streams</span>
                    </div>
                    <div class="counter-box">
                        <span class="count-num"><?php echo $total_vods; ?></span>
                        <span class="count-tag">VODs</span>
                    </div>
                    <div class="counter-box">
                        <span class="count-num"><?php echo number_format($total_views); ?></span>
                        <span class="count-tag">Vistas</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <hr class="divider">
        
        <div class="edit-section">
            <h2>✏️ Configuración del Perfil</h2>
            
            <?php if (!empty($message)): ?>
                <div class="alert-box <?php echo $message_type; ?>">
                    <span><?php echo ($message_type === 'success') ? '✨' : '⚠️'; ?></span>
                    <p><?php echo $message; ?></p>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" class="profile-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nombre de Usuario</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                    </div>
                    <div class="form-group file-field">
                        <label>Foto de Perfil</label>
                        <div class="custom-file-input">
                            <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp">
                            <span class="file-dummy">Seleccionar imagen nueva</span>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Biografía</label>
                    <textarea name="bio" rows="4" placeholder="Escribe algo sobre ti..."><?php echo htmlspecialchars($user['bio']); ?></textarea>
                </div>
                
                <?php if ($is_artist): ?>
                    <div class="artist-fields-box">
                        <h3>Información de Artista</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Nombre Artístico</label>
                                <input type="text" name="artist_name" value="<?php echo htmlspecialchars($artist_data['artist_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Género Musical</label>
                                <input type="text" name="genre" value="<?php echo htmlspecialchars($artist_data['genre']); ?>" required>
                            </div>
                        </div>
                        <div class="form-group file-field" style="margin-top: 1rem;">
                            <label>Imagen de Banner Público</label>
                            <div class="custom-file-input">
                                <input type="file" name="banner_image" accept="image/jpeg,image/png,image/webp">
                                <span class="file-dummy">Subir nuevo banner de fondo</span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="form-row readonly-section">
                    <div class="form-group readonly-info">
                        <label>Correo Electrónico (No editable)</label>
                        <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                    </div>
                    
                    <div class="form-group readonly-info">
                        <label>Fecha de Nacimiento (No editable)</label>
                        <input type="text" value="<?php echo $user['birth_date'] ? date('d/m/Y', strtotime($user['birth_date'])) : 'No especificada'; ?>" disabled>
                    </div>
                </div>
                
                <div class="action-footer">
                    <button type="submit" name="update_profile" class="btn-save-profile">💾 Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>