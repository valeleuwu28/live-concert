<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

$vod_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$vod_id) die("ID de VOD inválido.");

$stmt = $conn->prepare("SELECT v.*, a.artist_name FROM vod_videos v JOIN artists a ON v.artists_id_artist = a.id_artist WHERE v.id_vod_video = ?");
$stmt->bind_param("i", $vod_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) die("VOD no encontrado.");
$vod = $result->fetch_assoc();

function getYouTubeEmbedUrl($url) {
    if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) {
        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
        if (isset($match[1])) {
            return "https://www.youtube.com/embed/" . $match[1] . "?autoplay=1&rel=0";
        }
    }
    return null;
}

function isDirectVideoFile($url) {
    $ext = strtolower(pathinfo($url, PATHINFO_EXTENSION));
    return in_array($ext, ['mp4', 'mkv', 'webm', 'avi', 'mov']);
}

$youtube_embed = getYouTubeEmbedUrl($vod['video_url']);
$isDirect = isDirectVideoFile($vod['video_url']);
$isHls = preg_match('/\.m3u8(\?|$)/', $vod['video_url']);

// Para modo directo, verificar si el archivo realmente existe (opcional, pero ayuda a depurar)
$direct_file_exists = true;
$direct_file_path = null;
if ($isDirect) {
    // Construir ruta absoluta dentro del servidor
    $direct_file_path = $_SERVER['DOCUMENT_ROOT'] . '/live_concert/' . $vod['video_url'];
    $direct_file_exists = file_exists($direct_file_path);
}
// Incrementar vistas del VOD (una vez por sesión)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$viewed_key = 'vod_viewed_' . $vod_id;
if (!isset($_SESSION[$viewed_key])) {
    $update = $conn->prepare("UPDATE vod_videos SET views = views + 1 WHERE id_vod_video = ?");
    $update->bind_param("i", $vod_id);
    $update->execute();
    $_SESSION[$viewed_key] = true;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($vod['title']); ?> - FanTracks</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/fan_dashboard.css">
    <link rel="stylesheet" href="../../assets/css/vod_player.css">
    <?php if ($isHls && !$youtube_embed): ?>
        <script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>
    <?php endif; ?>
    <style>
        .debug-error {
            background: #ff000020;
            border-left: 4px solid red;
            padding: 1rem;
            margin-top: 1rem;
            text-align: center;
        }
    </style>
</head>
<body class="cinema-mode">

    <div class="theater-layout">
        
        <header class="theater-header">
            <a href="../../index.php" class="close-theater-btn">
                <span class="back-arrow">←</span> Salir de la Sala
            </a>
            <div class="playing-info">
                <span class="badge-live-vod">VOD PREMIUM</span>
                <h1 class="vod-main-title"><?php echo htmlspecialchars($vod['title']); ?></h1>
                <p class="vod-artist-name">por <strong><?php echo htmlspecialchars($vod['artist_name']); ?></strong></p>
            </div>
        </header>

        <main class="stage-container">
            <div class="video-wrapper-16-9">
                <?php if ($youtube_embed): ?>
                    <iframe src="<?php echo $youtube_embed; ?>" 
                            title="FanTracks YouTube Player" 
                            frameborder="0" 
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen>
                    </iframe>
<?php elseif ($isDirect): ?>
    <?php if (!$direct_file_exists): ?>
        <div class="player-error-fallback">
            <div class="error-graphics">⚠️</div>
            <h3>Archivo no encontrado</h3>
            <p>El video MP4 subido no existe en el servidor.<br>Ruta esperada: <code><?php echo htmlspecialchars($vod['video_url']); ?></code></p>
        </div>
    <?php else: ?>
        <?php 
        $video_absolute_url = '/live_concert/' . ltrim($vod['video_url'], '/');
        ?>
        <video class="native-player" 
               src="<?php echo $video_absolute_url; ?>" 
               controls 
               autoplay 
               muted 
               playsinline 
               controlsList="nodownload"
               poster="<?php echo !empty($vod['cover_image']) ? '/live_concert/' . $vod['cover_image'] : ''; ?>">
            Tu navegador no soporta video HTML5.
        </video>
        <script>
            var video = document.querySelector('.native-player');
            if (video) {
                video.play().catch(e => console.log("Autoplay bloqueado:", e));
                video.addEventListener('error', function() {
                    console.error('Error de carga:', video.error);
                    alert('No se pudo cargar el video. Revisa la consola.');
                });
            }
        </script>
    <?php endif; ?>

                <?php elseif ($isHls): ?>
                    <video id="videoPlayer" class="native-player" controls autoplay muted playsinline controlsList="nodownload"></video>
                    <script>
                        const video = document.getElementById('videoPlayer');
                        const streamUrl = "<?php echo $vod['video_url']; ?>";
                        if (Hls.isSupported()) {
                            const hls = new Hls();
                            hls.loadSource(streamUrl);
                            hls.attachMedia(video);
                            hls.on(Hls.Events.MANIFEST_PARSED, () => video.play());
                        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                            video.src = streamUrl;
                            video.addEventListener('loadedmetadata', () => video.play());
                        }
                    </script>

                <?php else: ?>
                    <div class="player-error-fallback">
                        <div class="error-graphics">🚫</div>
                        <h3>Formato no decodificable</h3>
                        <p>El codec o enlace suministrado por el artista no puede reproducirse en este navegador.</p>
                        <code class="error-url-log"><?php echo htmlspecialchars($vod['video_url']); ?></code>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <footer class="theater-footer">
            <div class="meta-footer-details">
                <h3>Acerca de esta retransmisión</h3>
                <p>Estás visualizando un diferido optimizado en alta fidelidad de audio para sistemas estéreo y auriculares. Prohibida la redistribución digital de este contenido.</p>
            </div>
        </footer>
    </div>

</body>
</html>