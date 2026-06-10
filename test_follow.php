<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
if (!isLoggedIn() || $_SESSION['role'] != 'fan') die('No autorizado');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $artist_id = (int)$_POST['artist_id'];
    $fan_id = $_SESSION['user_id'];
    $check = $conn->query("SELECT id_follow FROM follows WHERE users_id_user = $fan_id AND artists_id_artist = $artist_id");
    if ($check->num_rows == 0) {
        $conn->query("INSERT INTO follows (users_id_user, artists_id_artist, followed_at) VALUES ($fan_id, $artist_id, NOW())");
        echo "Seguido!";
    } else {
        $conn->query("DELETE FROM follows WHERE users_id_user = $fan_id AND artists_id_artist = $artist_id");
        echo "Dejado de seguir";
    }
    exit;
}
?>
<form method="POST">
    <input type="number" name="artist_id" placeholder="ID del artista">
    <button type="submit">Seguir/Dejar</button>
</form>
