<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireLogin();

if (getUserRole() !== 'fan') {
    header("Location: ../artist/dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$hasSubscription = hasActiveSubscription($user_id, $conn);

// Obtener suscripción activa
$sub = null;
if ($hasSubscription) {
    $sub_sql = "SELECT plan_type, end_date FROM subscriptions WHERE users_id_user = ? AND status = 'active'";
    $sub_stmt = $conn->prepare($sub_sql);
    $sub_stmt->bind_param("i", $user_id);
    $sub_stmt->execute();
    $sub = $sub_stmt->get_result()->fetch_assoc();
}

// Artistas seguidos
$followed = [];
$follow_sql = "SELECT a.id_artist, a.artist_name, a.genre, u.profile_picture 
               FROM follows f 
               JOIN artists a ON f.artists_id_artist = a.id_artist 
               JOIN users u ON a.users_id_user = u.id_user 
               WHERE f.users_id_user = ?";
$follow_stmt = $conn->prepare($follow_sql);
$follow_stmt->bind_param("i", $user_id);
$follow_stmt->execute();
$followed = $follow_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Panel - FanTracks</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/fan_dashboard.css">
</head>
<body class="dashboard-page">

    <header class="main-header">
        <div class="header-container">
            <div class="brand">
                <span class="brand-logo">🎵</span> FanTracks
            </div>
            <nav class="main-nav">
                <ul>
                    <li><a href="../../index.php">🏠 Inicio</a></li>
                    <li class="active"><a href="dashboard.php">📊 Mi panel</a></li>
                    <li><a href="../porfile.php">👤 Mi Perfil</a></li>
                    <li><a href="payment_methods.php">💳 Métodos de pago</a></li>
                    <li class="logout"><a href="../logout.php">🚪 Cerrar sesión</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="dashboard-content">
        <div class="welcome-banner">
            <h1 class="welcome-title">Bienvenido de nuevo, <?php echo htmlspecialchars($_SESSION['username']); ?> <span>🎧</span></h1>
            <p class="welcome-subtitle">Gestiona tu experiencia VIP, pagos y tus artistas favoritos desde un solo lugar.</p>
        </div>
<br>
<br>
        <div class="dashboard-grid-top">
            <section class="dashboard-section card-management">
                <h2>💳 Gestión de Pago</h2>
                <div class="info-card">
                    <p class="card-desc">Administra de manera segura tus tarjetas bancarias guardadas, historial de facturación y preferencias de pago recurrentes.</p>
                    <div class="card-action">
                        <a href="payment_methods.php" class="btn btn-secondary">Gestionar Métodos</a>
                    </div>
                </div>
            </section>

            <section class="dashboard-section subscription-management">
                <h2>⭐ Estado de Membresía</h2>
                <div class="info-card">
                    <?php if ($hasSubscription && $sub): ?>
                        <div class="sub-status-wrapper">
                            <span class="sub-status status-active">Premium Activo</span>
                        </div>
                        <div class="sub-details">
                            <p class="plan-name">Plan: <strong><?php echo htmlspecialchars(ucfirst($sub['plan_type'])); ?></strong></p>
                            <p class="plan-date">Válido hasta el <?php echo date('d/m/Y', strtotime($sub['end_date'])); ?></p>
                        </div>
                    <?php else: ?>
                        <div class="sub-status-wrapper">
                            <span class="sub-status status-inactive">Cuenta Gratuita</span>
                        </div>
                        <div class="sub-details">
                            <p class="plan-name">No tienes una suscripción activa para transmisiones exclusivas.</p>
                        </div>
                        <div class="card-action">
                            <a href="subscribe.php" class="btn btn-primary">Adquirir Pase VIP</a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <section class="dashboard-section artists-section">
            <h2>❤️ Artistas que sigo</h2>
            <?php if (count($followed) > 0): ?>
                <div class="followed-artists-grid">
                    <?php foreach ($followed as $artist): 
                        $avatar = !empty($artist['profile_picture']) ? '../../' . $artist['profile_picture'] : '../../uploads/avatars/default_avatar.jpg';
                    ?>
                        <div class="artist-card">
                            <div class="avatar-container">
                                <img src="<?php echo $avatar; ?>" alt="<?php echo htmlspecialchars($artist['artist_name']); ?>" class="artist-avatar">
                            </div>
                            <div class="artist-meta">
                                <h3><?php echo htmlspecialchars($artist['artist_name']); ?></h3>
                                <span class="genre-tag"><?php echo htmlspecialchars($artist['genre']); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📻</div>
                    <h3>Aún no sigues a ningún artista</h3>
                    <p>Comienza a explorar los directos en vivo de la plataforma para armar tu comunidad personalizada.</p>
                    <a href="../../index.php" class="btn btn-secondary-outline">Explorar Cartelera</a>
                </div>
            <?php endif; ?>
        </section>
    </main>

</body>
</html>