<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireRole('artist');

$artist_id = $_SESSION['artist_id'];
$message = '';
$error = '';

// Procesar eliminación
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $vod_id = (int)$_GET['delete'];
    
    // Verificar que el VOD pertenezca al artista
    $check = $conn->prepare("SELECT video_url FROM vod_videos WHERE id_vod_video = ? AND artists_id_artist = ?");
    $check->bind_param("ii", $vod_id, $artist_id);
    $check->execute();
    $vod = $check->get_result()->fetch_assoc();
    
    if ($vod) {
        // Eliminar archivos físicos
        $file_path = $_SERVER['DOCUMENT_ROOT'] . '/live_concert/' . $vod['video_url'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        // Si es HLS, eliminar la carpeta completa
        if (strpos($vod['video_url'], 'vods_hls/') !== false) {
            $dir_path = dirname($file_path);
            if (is_dir($dir_path)) {
                array_map('unlink', glob("$dir_path/*.*"));
                rmdir($dir_path);
            }
        }
        
        // Eliminar de la base de datos
        $delete = $conn->prepare("DELETE FROM vod_videos WHERE id_vod_video = ? AND artists_id_artist = ?");
        $delete->bind_param("ii", $vod_id, $artist_id);
        if ($delete->execute()) {
            $message = "VOD eliminado correctamente.";
        } else {
            $error = "Error al eliminar el VOD de la base de datos.";
        }
    } else {
        $error = "No tienes permiso para eliminar este VOD o no existe.";
    }
    
    // Guardar mensajes en sesión temporal para el redireccionamiento limpio
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_error'] = $error;
    header("Location: my_vods.php");
    exit();
}

// Recuperar mensajes flash si existen
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Obtener todos los VODs del artista
$sql = "SELECT * FROM vod_videos WHERE artists_id_artist = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $artist_id);
$stmt->execute();
$vods = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis VODs - Panel de Artista</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/fan_dashboard.css">
    <link rel="stylesheet" href="../../assets/css/my_vods.css">
</head>
<body class="artist-panel-page">

    <header class="main-header">
        <div class="header-container">
            <div class="brand">
                <span class="brand-logo">🎵</span> FanTracks <span class="badge-role">ARTISTA</span>
            </div>
            <nav class="main-nav">
                <ul>
                    <li><a href="dashboard.php">📊 Panel Central</a></li>
                    <li class="active"><a href="my_vods.php">📀 Mis VODs</a></li>
                    <li><a href="upload_vod.php">🚀 Subir Contenido</a></li>
                    <li class="logout"><a href="../logout.php">🚪 Salir</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="vods-manager-container">
        
        <div class="manager-header">
            <div class="header-titles">
                <h1>📀 Biblioteca de VODs</h1>
                <p>Administra, visualiza y depura tus transmisiones guardadas y conciertos pre-grabados en diferido.</p>
            </div>
            <a href="upload_vod.php" class="btn btn-primary">+ Subir nuevo VOD</a>
        </div>

        <?php if ($message): ?>
            <div class="alert-box success">
                <span class="alert-icon">✨</span>
                <p><?php echo $message; ?></p>
            </div>
        <?php $_SESSION['flash_message'] = null; endif; ?>

        <?php if ($error): ?>
            <div class="alert-box error">
                <span class="alert-icon">⚠️</span>
                <p><?php echo $error; ?></p>
            </div>
        <?php $_SESSION['flash_error'] = null; endif; ?>

        <?php if ($vods->num_rows > 0): ?>
            <div class="vods-management-grid">
                <?php while ($vod = $vods->fetch_assoc()): 
                    $cover = !empty($vod['cover_image']) ? '../../' . $vod['cover_image'] : '../../assets/images/default-vod.jpg';
                ?>
                    <div class="vod-management-card">
                        <div class="cover-wrapper">
                            <img src="<?php echo $cover; ?>" class="vod-card-cover" alt="<?php echo htmlspecialchars($vod['title']); ?>">
                            <span class="duration-tag">HD</span>
                        </div>
                        
                        <div class="vod-card-body">
                            <h3 class="vod-card-title" title="<?php echo htmlspecialchars($vod['title']); ?>">
                                <?php echo htmlspecialchars($vod['title']); ?>
                            </h3>
                            
                            <div class="vod-card-analytics">
                                <div class="analytic-item">
                                    <span class="icon">📅</span>
                                    <span class="value"><?php echo date('d/m/Y', strtotime($vod['created_at'])); ?></span>
                                </div>
                                <div class="analytic-item">
                                    <span class="icon">👁️</span>
                                    <span class="value"><?php echo number_format($vod['views'] ?? 0); ?> reproducciones</span>
                                </div>
                            </div>
                            
                            <div class="vod-card-actions">
                                <a href="../fan/watch_vod.php?id=<?php echo $vod['id_vod_video']; ?>" class="btn-action-sm btn-action-preview" target="_blank">
                                    👁️ Previsualizar
                                </a>
                                <a href="?delete=<?php echo $vod['id_vod_video']; ?>" class="btn-action-sm btn-action-delete" onclick="return confirm('¿Eliminar este VOD permanentemente? Esta operación borrará el archivo de video físico del servidor y no se puede deshacer.');">
                                    🗑️ Eliminar
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-vods-state">
                <div class="empty-graphic">🎥</div>
                <h3>Tu biblioteca está vacía</h3>
                <p>Aún no has cargado ningún concierto en diferido para tus fanáticos con suscripción VIP.</p>
                <a href="upload_vod.php" class="btn btn-secondary">+ Cargar mi primer video</a>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>