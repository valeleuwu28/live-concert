<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireRole('artist');

$artist_id = $_SESSION['artist_id'];

// Obtener todas las transmisiones del artista
$sql = "SELECT ls.*, 
        CASE 
            WHEN ls.status = 'ended' AND ls.end_time IS NOT NULL THEN 
                TIMEDIFF(ls.end_time, ls.start_time)
            ELSE NULL
        END AS duration,
        DATE_FORMAT(ls.start_time, '%d/%m/%Y %H:%i') AS start_formatted,
        CASE 
            WHEN ls.status = 'live' THEN '🟢 EN VIVO'
            WHEN ls.status = 'ended' THEN '🔴 FINALIZADO'
            WHEN ls.status = 'upcoming' THEN '⏳ PRÓXIMO'
        END AS status_text
        FROM live_streams ls
        WHERE ls.artists_id_artist = ?
        ORDER BY ls.start_time DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $artist_id);
$stmt->execute();
$streams = $stmt->get_result();

// Estadísticas generales (solo streams finalizados)
$stats_sql = "SELECT COUNT(*) AS total_streams, 
                     SUM(views) AS total_views,
                     COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time))), 0) / 3600 AS total_hours
              FROM live_streams 
              WHERE artists_id_artist = ? AND status = 'ended' AND end_time > start_time";
$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->bind_param("i", $artist_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

$total_streams = (int)($stats['total_streams'] ?? 0);
$total_views = (int)($stats['total_views'] ?? 0);
$total_hours = round((float)($stats['total_hours'] ?? 0), 1);
$avg_views = $total_streams > 0 ? round($total_views / $total_streams, 1) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis transmisiones - LiveConcert</title>
    <link rel="stylesheet" href="../../assets/css/my_streams.css">
</head>
<body class="dashboard-page">
    <div class="panel-container">
        
        <header class="panel-header">
            <div class="header-title-wrapper">
                <h1>📡 Mis Transmisiones</h1>
                <p>Monitorea el rendimiento, estadísticas e historial de tus shows en vivo.</p>
            </div>
            <a href="dashboard.php" class="btn btn-secondary">← Volver al panel</a>
        </header>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon-box">🎤</div>
                <div class="stat-info">
                    <span class="stat-number"><?php echo $total_streams; ?></span>
                    <span class="stat-label">Transmisiones</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-box">⏱️</div>
                <div class="stat-info">
                    <span class="stat-number"><?php echo $total_hours; ?><small>h</small></span>
                    <span class="stat-label">Horas al aire</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-box">🔥</div>
                <div class="stat-info">
                    <span class="stat-number"><?php echo number_format($total_views); ?></span>
                    <span class="stat-label">Vistas totales</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-box">📈</div>
                <div class="stat-info">
                    <span class="stat-number"><?php echo $total_streams > 0 ? round($total_views / $total_streams, 1) : 0; ?></span>
                    <span class="stat-label">Promedio de vistas</span>
                </div>
            </div>
        </section>

        <section class="table-section">
            <h2>Historial de conciertos</h2>
            
            <?php if ($streams->num_rows > 0): ?>
                <div class="table-responsive-wrapper">
                    <table class="stream-table">
                        <thead>
                            <tr>
                                <th>Portada</th>
                                <th>Título</th>
                                <th>Fecha de inicio</th>
                                <th>Duración</th>
                                <th>Estado</th>
                                <th>Vistas</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($s = $streams->fetch_assoc()): 
                                $cover = !empty($s['cover_image']) ? '../../' . $s['cover_image'] : '../../assets/images/default-stream.jpg';
                                $duration = $s['duration'] ?: '00:00:00';
                                $status_class = 'badge-' . $s['status'];
                            ?>
                                <tr>
                                    <td>
                                        <div class="thumbnail-container">
                                            <img src="<?php echo $cover; ?>" class="thumbnail" alt="Cover">
                                        </div>
                                    </td>
                                    <td>
                                        <span class="stream-title-text"><?php echo sanitize($s['title']); ?></span>
                                    </td>
                                    <td class="text-muted"><?php echo $s['start_formatted']; ?></td>
                                    <td class="font-mono"><?php echo $duration; ?></td>
                                    <td>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <?php if($s['status'] == 'live') echo '<span class="live-dot"></span>'; ?>
                                            <?php echo $s['status_text']; ?>
                                        </span>
                                    </td>
                                    <td class="font-mono views-count">👁️ <?php echo number_format($s['views']); ?></td>
                                    <td>
                                        <?php if ($s['status'] == 'live'): ?>
                                            <a href="../fan/watch.php?id=<?php echo $s['id_stream']; ?>" class="btn-action-live" target="_blank">Ver En Vivo</a>
                                        <?php else: ?>
                                            <span class="btn-action-disabled">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state-card">
                    <div class="empty-icon">🎸</div>
                    <h3>Aún no has creado transmisiones</h3>
                    <p>¡Prepárate para conectar con tus fans! Configura tu primer concierto virtual ahora mismo.</p>
                    <a href="create_stream.php" class="btn btn-primary">Crear mi primer stream</a>
                </div>
            <?php endif; ?>
        </section>

    </div>
</body>
</html>