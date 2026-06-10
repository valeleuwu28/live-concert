<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

$artist_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$artist_id) {
    echo '<p class="modal-error">ID de artista no válido.</p>';
    exit;
}

// Obtener datos del artista
$sql = "SELECT a.*, u.username, u.email, u.bio, u.profile_picture, u.created_at, u.birth_date,
        (SELECT COUNT(*) FROM follows WHERE artists_id_artist = a.id_artist) as followers,
        (SELECT COUNT(*) FROM live_streams WHERE artists_id_artist = a.id_artist) as total_streams,
        (SELECT COUNT(*) FROM vod_videos WHERE artists_id_artist = a.id_artist) as total_vods
        FROM artists a
        JOIN users u ON a.users_id_user = u.id_user
        WHERE a.id_artist = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $artist_id);
$stmt->execute();
$artist = $stmt->get_result()->fetch_assoc();

if (!$artist) {
    echo '<p class="modal-error">Artista no encontrado.</p>';
    exit;
}

// Verificar si el usuario actual (fan) sigue a este artista
$is_following = false;
if (isLoggedIn() && $_SESSION['role'] == 'fan') {
    $check = $conn->prepare("SELECT id_follow FROM follows WHERE users_id_user = ? AND artists_id_artist = ?");
    $check->bind_param("ii", $_SESSION['user_id'], $artist_id);
    $check->execute();
    $is_following = $check->get_result()->num_rows > 0;
}

$banner = !empty($artist['banner_image']) ? '../' . $artist['banner_image'] : '../uploads/banners/default_banner.jpg';
$avatar = !empty($artist['profile_picture']) ? '../' . $artist['profile_picture'] : '../uploads/avatars/default_avatar.jpg';
?>
<div class="modal-artist-detail">
    <div class="modal-banner" style="background-image: url('<?php echo $banner; ?>');"></div>
    <div class="modal-avatar">
        <img src="<?php echo $avatar; ?>" alt="Avatar">
    </div>
    <h2><?php echo htmlspecialchars($artist['artist_name']); ?></h2>
    <span class="modal-genre">🎵 <?php echo htmlspecialchars($artist['genre']); ?></span>
    
    <?php if ($artist['bio']): ?>
        <p class="modal-bio"><?php echo nl2br(htmlspecialchars($artist['bio'])); ?></p>
    <?php endif; ?>
    
    <?php if ($artist['birth_date']): ?>
        <p class="modal-birth">🎂 Nacimiento: <?php echo date('d/m/Y', strtotime($artist['birth_date'])); ?></p>
    <?php endif; ?>
    
    <div class="modal-stats">
        <div><strong id="followersCount"><?php echo number_format($artist['followers']); ?></strong> seguidores</div>
        <div><strong><?php echo $artist['total_streams']; ?></strong> lives</div>
        <div><strong><?php echo $artist['total_vods']; ?></strong> VODs</div>
    </div>
    
    <?php if (isLoggedIn() && $_SESSION['role'] == 'fan'): ?>
        <button class="btn-follow-modal" data-artist="<?php echo $artist_id; ?>" data-following="<?php echo $is_following ? '1' : '0'; ?>">
            <?php echo $is_following ? '✓ Siguiendo' : '+ Seguir'; ?>
        </button>
    <?php elseif (!isLoggedIn()): ?>
        <a href="../pages/login.php" class="btn-follow-modal">Inicia sesión para seguir</a>
    <?php endif; ?>
</div>