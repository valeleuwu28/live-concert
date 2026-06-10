<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireRole('artist');

$artist_id = $_SESSION['artist_id'];
// Contar streams activos
$streams_active = $conn->query("SELECT COUNT(*) as total FROM live_streams WHERE artists_id_artist = $artist_id AND status = 'live'")->fetch_assoc()['total'];
$total_vods = $conn->query("SELECT COUNT(*) as total FROM vod_videos WHERE artists_id_artist = $artist_id")->fetch_assoc()['total'];
$active_stream_id = null;
$active_check = $conn->query("SELECT id_stream FROM live_streams WHERE artists_id_artist = $artist_id AND status = 'live'");
if ($active_check && $active_check->num_rows > 0) {
    $active_stream_id = $active_check->fetch_assoc()['id_stream'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Artista - FanTracks</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/artist_dashboard.css">
</head>
<body>

    <header>
        <div class="brand">
            <span>🚀</span> StudioTracks
        </div>
        
        <nav>
            <p class="menu-group-title">Navegación</p>
            <ul>
                <li><a href="../../index.php">🏠 Inicio Geral</a></li>
                <li class="active"><a href="dashboard.php">📊 Mi Panel</a></li>
            </ul>

            <p class="menu-group-title">Contenido</p>
            <ul>
                <li><a href="create_stream.php">🔴 Iniciar Stream</a></li>
                <li><a href="my_streams.php">📁 Mis Streams</a></li>
                <li><a href="my_vods.php">📁 Mis VODs</a></li>
                <li><a href="upload_vod.php">📤 Subir VOD</a></li>
                <li><a href="../profile.php">👤 Mi Perfil</a></li>

            </ul>

            

            <ul>
                <li class="logout"><a href="../logout.php">🚪 Cerrar Sesión</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="welcome-header">
            <h1>Bienvenido, <?php echo htmlspecialchars($_SESSION['username']); ?> 🎤</h1>
            <p>Gestiona tus transmisiones en vivo, videos bajo demanda y revisa tu rendimiento.</p>
        </div>
        
        <div class="stats-grid">
            
            <div class="stat-card">
                <span class="label">Transmisiones en Vivo</span>
                <span class="value"><?php echo $streams_active; ?></span>
                
                <?php if ($streams_active > 0): ?>
                    <div class="live-pulse">
                        <div class="pulse-dot"></div> LIVE
                    </div>
                <?php endif; ?>
            </div>

            <div class="stat-card">
                <span class="label">VODs Guardados</span>
                <span class="value"><?php echo $total_vods; ?></span>
            </div>
            
        </div>

        <div class="quick-actions">
            <h2>Acciones Rápidas</h2>
            <div class="action-buttons">
                <a href="create_stream.php" class="btn-action">🔴 Transmitir Ahora</a>
                <a href="upload_vod.php" class="btn-action">📤 Publicar Video</a>
            </div>
        </div>
    </main>

</body>
</html>
<?php if ($active_stream_id): ?>
    <div class="alert alert-warning">
        🔴 Tienes una transmisión en vivo activa (ID <?php echo $active_stream_id; ?>).
        <a href="end_stream.php" class="btn btn-danger">Detener transmisión</a>
    </div>
<?php endif; ?>