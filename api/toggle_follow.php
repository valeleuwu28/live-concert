<?php
// Activar reporte de errores (solo para depuración)
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once '../includes/config.php';
require_once '../includes/functions.php';

// Verificar autenticación y rol
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit;
}
if ($_SESSION['role'] != 'fan') {
    echo json_encode(['success' => false, 'error' => 'Debes ser fan para seguir artistas']);
    exit;
}

$artist_id = isset($_POST['artist_id']) ? (int)$_POST['artist_id'] : 0;
$follow = isset($_POST['follow']) ? (int)$_POST['follow'] : 0;

if (!$artist_id) {
    echo json_encode(['success' => false, 'error' => 'ID de artista inválido']);
    exit;
}

$fan_id = $_SESSION['user_id'];

// Verificar si ya existe un follow
$check = $conn->prepare("SELECT id_follow FROM follows WHERE users_id_user = ? AND artists_id_artist = ?");
$check->bind_param("ii", $fan_id, $artist_id);
$check->execute();
$result = $check->get_result();
$exists = $result->num_rows > 0;

if ($follow == 1 && !$exists) {
    $stmt = $conn->prepare("INSERT INTO follows (users_id_user, artists_id_artist, followed_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("ii", $fan_id, $artist_id);
    $success = $stmt->execute();
    $new_state = true;
} elseif ($follow == 0 && $exists) {
    $stmt = $conn->prepare("DELETE FROM follows WHERE users_id_user = ? AND artists_id_artist = ?");
    $stmt->bind_param("ii", $fan_id, $artist_id);
    $success = $stmt->execute();
    $new_state = false;
} else {
    $success = true;
    $new_state = $exists;
}

if ($success) {
    echo json_encode(['success' => true, 'following' => $new_state]);
} else {
    echo json_encode(['success' => false, 'error' => 'Error en BD: ' . $conn->error]);
}
?>