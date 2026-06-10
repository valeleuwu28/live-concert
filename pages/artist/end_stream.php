<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireRole('artist');

$artist_id = $_SESSION['artist_id'];

// Buscar stream activo
$stream_sql = "SELECT id_stream FROM live_streams 
               WHERE artists_id_artist = ? AND status = 'live'";
$stmt = $conn->prepare($stream_sql);
$stmt->bind_param("i", $artist_id);
$stmt->execute();
$stream = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($stream)) {
    $update = $conn->prepare("UPDATE live_streams SET status = 'ended', end_time = NOW() WHERE id_stream = ?");
    $update->bind_param("i", $stream['id_stream']);
    if ($update->execute()) {
        header("Location: dashboard.php?msg=stream_ended");
        exit();
    } else {
        $error = "Error al finalizar transmisión.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detener transmisión</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="container">
        <h1>🔴 Detener transmisión en vivo</h1>
        <?php if (isset($stream)): ?>
            <p>¿Estás seguro de que quieres finalizar el stream <strong>ID <?php echo $stream['id_stream']; ?></strong>?</p>
            <form method="POST">
                <button type="submit" class="btn btn-danger">Sí, finalizar transmisión</button>
                <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
            </form>
        <?php else: ?>
            <p>No tienes ninguna transmisión activa en este momento.</p>
            <a href="dashboard.php" class="btn btn-primary">Volver al panel</a>
        <?php endif; ?>
    </div>
</body>
</html>