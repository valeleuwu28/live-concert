<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LiveConcert Streaming</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/index.css">
</head>
<body>
    <header class="site-header">
        <nav class="nav-container">
            <div class="logo">
                <span class="logo-icon">🎸</span> LiveConcert
            </div>
            <ul class="nav-menu">
                <li><a href="index.php" class="nav-link active">Inicio</a></li>
                <?php if (isLoggedIn()): ?>
                    <li><a href="pages/<?php echo getUserRole(); ?>/dashboard.php" class="nav-link">Dashboard</a></li>
                    <li><a href="pages/artists.php" class="nav-link btn-nav-register">Artistas</a></li>
                    <li><a href="pages/logout.php" class="nav-link btn-logout">Cerrar sesión (<?php echo $_SESSION['username']; ?>)</a></li>
                <?php else: ?>
                    <li><a href="pages/login.php" class="nav-link">Iniciar sesión</a></li>
                    <li><a href="pages/register.php" class="nav-link btn-nav-register">Registrarse</a></li>
                    <li><a href="pages/artists.php" class="nav-link btn-nav-register">Artistas</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main class="main-content">
        <section class="hero-section">
            <div class="hero-overlay"></div>
            <div class="hero-body">
                <span class="hero-badge">DISFRUTA DESDE CASA</span>
                <h1>Vive los mejores conciertos en vivo</h1>
                <p>Streaming en alta definición y audio envolvente, directo desde el escenario hasta tu pantalla.</p>
                <?php if (!isLoggedIn()): ?>
                    <a href="pages/register.php" class="btn btn-primary btn-large">Comienza ahora gratis</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="content-section">
            <div class="section-header">
                <h2>Transmisiones en vivo</h2>
                <span class="live-indicator"><span class="pulse-dot"></span> EN DIRECTO AHORA</span>
            </div>
            
            <div class="cards-grid">
                <?php
                $sql = "SELECT ls.*, a.artist_name 
                        FROM live_streams ls 
                        JOIN artists a ON ls.artists_id_artist = a.id_artist 
                        WHERE ls.status = 'live' AND ls.end_time > NOW()
                        ORDER BY ls.start_time DESC";
                $result = $conn->query($sql);
                if ($result && $result->num_rows > 0):
                    while ($stream = $result->fetch_assoc()):
                        $canWatch = false;
                        if (isLoggedIn()) {
                            if ($_SESSION['role'] == 'artist' && isset($_SESSION['artist_id']) && $_SESSION['artist_id'] == $stream['artists_id_artist']) {
                                $canWatch = true;
                            } elseif (hasActiveSubscription($_SESSION['user_id'], $conn)) {
                                $canWatch = true;
                            }
                        }
                ?>
                  <div class="card card-live">
    <div class="card-image-wrapper">
    <?php 
    $imgPath = !empty($stream['cover_image']) ? $stream['cover_image'] : 'assets/images/default-stream.jpg';
    ?>
    <img src="<?php echo $imgPath; ?>" alt="<?php echo sanitize($stream['title']); ?>" class="card-img">
    <span class="badge badge-live">EN VIVO</span>
</div>

    <div class="card-content">
        <span class="stream-artist">🎤 <?php echo sanitize($stream['artist_name']); ?></span>
        <h3><?php echo sanitize($stream['title']); ?></h3>
        <p class="card-description"><?php echo nl2br(sanitize($stream['description'])); ?></p>
    </div>
                        
                        <div class="card-actions">
                            <?php if ($canWatch): ?>
                                <a href="pages/fan/watch.php?id=<?php echo $stream['id_stream']; ?>" class="btn btn-watch w-full">
                                    <span>▶</span> Ver en directo
                                </a>
                            <?php else: ?>
                                <div class="restriction-notice">
                                    <p class="warning">🔒 Exclusivo para suscriptores</p>
                                    <a href="pages/subscribe.php" class="btn btn-subscribe w-full">Suscribirse para ver</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php
                    endwhile;
                else:
                ?>
                    <div class="empty-state">
                        <div class="empty-icon">📅</div>
                        <p>No hay transmisiones en vivo en este momento. ¡Vuelve más tarde!</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="content-section">
            <div class="section-header">
                <h2>Grabaciones destacadas (VOD)</h2>
            </div>
            
            <div class="cards-grid">
                <?php
                $sql_vod = "SELECT v.*, a.artist_name 
                            FROM vod_videos v 
                            JOIN artists a ON v.artists_id_artist = a.id_artist 
                            ORDER BY v.created_at DESC LIMIT 6";
                $result_vod = $conn->query($sql_vod);
                if ($result_vod && $result_vod->num_rows > 0):
                    while ($vod = $result_vod->fetch_assoc()):
                ?>
                    <div class="card card-vod">
  <div class="card-image-wrapper">
    <?php 
    $imgPath = !empty($vod['cover_image']) ? $vod['cover_image'] : 'assets/images/default-vod.jpg';
    ?>
    <img src="<?php echo $imgPath; ?>" alt="<?php echo sanitize($vod['title']); ?>" class="card-img">
    <span class="badge badge-vod">REPETICIÓN</span>
</div>

    <div class="card-content">
        <span class="stream-artist">🎤 <?php echo sanitize($vod['artist_name']); ?></span>
        <h3><?php echo sanitize($vod['title']); ?></h3>
    </div>
                        <div class="card-actions">
                            <a href="pages/fan/watch_vod.php?id=<?php echo $vod['id_vod_video']; ?>" class="btn btn-secondary w-full">
                                <span>🕒</span> Ver grabación
                            </a>
                        </div>
                    </div>
                <?php
                    endwhile;
                else:
                ?>
                    <div class="empty-state">
                        <div class="empty-icon">🎬</div>
                        <p>No hay grabaciones disponibles en el archivo de conciertos.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 LiveConcert Streaming. Todos los derechos reservados.</p>
    </footer>
</body>
</html>