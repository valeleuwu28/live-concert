<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireLogin();

// Iniciar sesión de forma segura si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$stream_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$stream_id) die("ID de stream inválido.");

$stmt = $conn->prepare("SELECT ls.*, a.artist_name, a.id_artist 
                        FROM live_streams ls 
                        JOIN artists a ON ls.artists_id_artist = a.id_artist 
                        WHERE ls.id_stream = ?");
$stmt->bind_param("i", $stream_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) die("Stream no encontrado.");
$stream = $result->fetch_assoc();

// Verificar permisos
$canWatch = false;
if ($_SESSION['role'] == 'artist' && isset($_SESSION['artist_id']) && $_SESSION['artist_id'] == $stream['id_artist']) {
    $canWatch = true;
} elseif (hasActiveSubscription($_SESSION['user_id'], $conn)) {
    $canWatch = true;
}

if (!$canWatch) {
    die("No tienes permiso para ver este stream. Debes tener una suscripción activa.");
}

// Registrar visualización única
if ($canWatch) {
    $conn->query("UPDATE live_streams SET views = views + 1 WHERE id_stream = $stream_id");
}

// Contador de espectadores concurrentes en vivo (si la columna existe)
if ($_SESSION['role'] === 'fan' && hasColumn($conn, 'live_streams', 'viewer_count')) {
    $update = $conn->prepare("UPDATE live_streams SET viewer_count = viewer_count + 1 WHERE id_stream = ?");
    $update->bind_param("i", $stream_id);
    $update->execute();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔴 EN VIVO: <?php echo htmlspecialchars($stream['title']); ?> - FanTracks</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/fan_dashboard.css">
    <link rel="stylesheet" href="../../assets/css/live_stream.css">
    <script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>
</head>
<body class="live-theater-mode">

    <div class="live-container">
        <header class="live-header">
            <a href="dashboard.php" class="btn-exit-live">← Salir del show</a>
            <div class="stream-status">
                <span class="live-badge">🔴 EN VIVO</span>
                <?php if (isset($stream['viewer_count'])): ?>
                    <span class="viewers-count">👁️ <?php echo number_format($stream['viewer_count']); ?> viendo ahora</span>
                <?php endif; ?>
            </div>
        </header>

        <main class="live-stage">
            <div class="video-ratio-wrapper">
                <video id="videoPlayer" class="main-live-player" autoplay controls playsinline></video>
                
                <div id="playerLoader" class="player-overlay-loader">
                    <div class="spinner"></div>
                    <p>Sintonizando señal de alta fidelidad...</p>
                </div>
            </div>
        </main>

        <footer class="live-footer">
            <div class="show-meta">
                <h1><?php echo htmlspecialchars($stream['title']); ?></h1>
                <p class="artist-credit">Transmisión oficial de: <strong><?php echo htmlspecialchars($stream['artist_name']); ?></strong></p>
            </div>
            <div class="audio-notice">
                <p>🔊 Para una experiencia inmersiva, te recomendamos usar auriculares o un sistema de sonido externo.</p>
            </div>
        </footer>
    </div>

    <script>
        const video = document.getElementById('videoPlayer');
        const loader = document.getElementById('playerLoader');
        const streamUrl = "<?php echo $stream['stream_url']; ?>";
        
        function initStream() {
            if (Hls.isSupported()) {
                const hls = new Hls({
                    maxBufferLength: 10,
                    liveSyncDurationCount: 3
                });
                hls.loadSource(streamUrl);
                hls.attachMedia(video);
                hls.on(Hls.Events.MANIFEST_PARSED, () => {
                    loader.style.display = 'none';
                    video.play().catch(err => console.log("Autoplay bloqueado por el navegador"));
                });
                
                // Manejo de errores de red en la transmisión
                hls.on(Hls.Events.ERROR, function (event, data) {
                    if (data.fatal) {
                        switch (data.type) {
                            case Hls.ErrorTypes.NETWORK_ERROR:
                                hls.startLoad();
                                break;
                            case Hls.ErrorTypes.MEDIA_ERROR:
                                hls.recoverMediaError();
                                break;
                            default:
                                console.error("Error crítico en el stream HLS");
                                break;
                        }
                    }
                });
            } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                // Soporte nativo de HLS (Safari / iOS)
                video.src = streamUrl;
                video.addEventListener('loadedmetadata', () => {
                    loader.style.display = 'none';
                    video.play();
                });
            }
        }

        // Ejecutar al cargar la página
        document.addEventListener('DOMContentLoaded', initStream);
    </script>
</body>
</html>