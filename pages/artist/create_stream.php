<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireRole('artist');

$error = '';
$success = '';
$rtmp_url = '';
$stream_key = '';
$hls_url = '';
$embed = isset($_GET['embed']) && $_GET['embed'] === '1';

$artist_id = $_SESSION['artist_id'];
$check_sql = "SELECT id_stream, status FROM live_streams 
              WHERE artists_id_artist = ? AND status IN ('live', 'upcoming')";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("i", $artist_id);
$check_stmt->execute();
$active_stream = $check_stmt->get_result()->fetch_assoc();

if ($active_stream) {
    $error = "Ya tienes una transmisión activa (ID: {$active_stream['id_stream']}). Finalízala antes de crear una nueva.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$error) {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $status = 'live';
    $start_time = date('Y-m-d H:i:s');
    $end_time = date('Y-m-d H:i:s', strtotime('+2 hours'));

    // Generar Stream Key única
    $stream_key = bin2hex(random_bytes(8));
    // Obtener IP o dominio del servidor (puedes fijarlo si conoces la IP pública)
    $server_addr = $_SERVER['SERVER_ADDR'] ?? $_SERVER['HTTP_HOST'] ?? 'tu-servidor-ip';
    // Para pruebas locales o si tienes dominio, ajusta según tu caso
    // Si usas IP fija, puedes ponerla directamente, ej: '192.168.70.154'
    $rtmp_url = "rtmp://{$server_addr}:1935/live";
    $hls_url = "http://{$server_addr}/hls/{$stream_key}.m3u8";

    // Procesar imagen de portada
    $cover_image = NULL;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/streams/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        
        $extension = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($extension, $allowed)) {
            $new_filename = 'stream_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
            $destination = $upload_dir . $new_filename;
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $destination)) {
                $cover_image = 'uploads/streams/' . $new_filename;
            } else {
                $error = "Error al mover la imagen subida.";
            }
        } else {
            $error = "Formato de imagen no permitido. Usa JPG, PNG o WEBP.";
        }
    }

    if (!$error) {
        $stmt = $conn->prepare("INSERT INTO live_streams (title, description, start_time, end_time, stream_url, cover_image, status, artists_id_artist, stream_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssis", $title, $description, $start_time, $end_time, $hls_url, $cover_image, $status, $artist_id, $stream_key);
        if ($stmt->execute()) {
            $success = "¡Transmisión creada correctamente! ID: " . $conn->insert_id;
        } else {
            $error = "Error en BD: " . $conn->error;
        }
    }
}

function renderCreateStreamFragment($active_stream, $error, $success, $rtmp_url, $stream_key, $hls_url) {
    ob_start();
    ?>
    <div class="stream-panel">
        <div class="stream-header">
            <h1><span class="live-badge">LIVE</span> Iniciar nueva transmisión</h1>
            <p>Configura tu evento en vivo para interactuar con tus fans en tiempo real.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-error">
                <span class="alert-icon">⚠️</span>
                <div><?php echo $error; ?></div>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert-success">
                <span class="alert-icon">✨</span>
                <div><?php echo $success; ?></div>
            </div>

            <?php if ($rtmp_url && $stream_key): ?>
                <div class="obs-setup-box">
                    <h3>🎬 Configuración para OBS Studio</h3>
                    <p class="obs-instruction">Copia y pega estos datos en los ajustes de emisión de tu codificador:</p>
                    
                    <div class="credential-group">
                        <label>URL del Servidor (RTMP)</label>
                        <div class="copy-wrapper">
                            <input type="text" readonly value="<?php echo $rtmp_url; ?>" onclick="this.select();">
                        </div>
                    </div>
                    
                    <div class="credential-group">
                        <label>Clave de Transmisión (Stream Key)</label>
                        <div class="copy-wrapper">
                            <input type="password" readonly value="<?php echo $stream_key; ?>" id="streamKeyInput">
                            <button type="button" class="btn-toggle-key">👁️</button>
                        </div>
                    </div>
                    
                    <p class="hls-info">🔗 <strong>Enlace de reproducción HLS:</strong><br>
                    <code><?php echo $hls_url; ?></code></p>
                    
                    <small class="obs-note">💡 <strong>Nota:</strong> Asegúrate de que el servidor NGINX con RTMP esté funcionando. El stream se verá en tu plataforma automáticamente.</small>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!$active_stream && !$success): ?>
            <form method="POST" enctype="multipart/form-data" class="panel-stream-form">
                <div class="form-group">
                    <label>Título del concierto:</label>
                    <input type="text" name="title" placeholder="Ej. Acústico íntimo desde el estudio" required>
                </div>

                <div class="form-group">
                    <label>Descripción del evento:</label>
                    <textarea name="description" rows="4" placeholder="¿Qué pueden esperar tus fans de este show? Canciones nuevas, invitados especiales..." required></textarea>
                </div>

                <div class="form-group">
                    <label>Imagen de portada del show:</label>
                    <div class="file-dropzone">
                        <input type="file" name="cover_image" id="cover_image" accept="image/jpeg,image/png,image/webp">
                        <div class="dropzone-text">
                            <span class="upload-icon">📸</span>
                            <p>Selecciona una imagen de portada</p>
                            <small>Soporta JPG, PNG o WEBP (Recomendado: 1280x720px)</small>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-submit-stream">🎙️ Publicar y Empezar Concierto</button>
            </form>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

if ($embed) {
    echo renderCreateStreamFragment($active_stream, $error, $success, $rtmp_url, $stream_key, $hls_url);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar transmisión - LiveConcert</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/create_stream.css">
</head>
<body class="auth-page">
    
    <div class="stream-container">
        <a href="dashboard.php" class="back-link">← Volver al panel de control</a>

        <?php echo renderCreateStreamFragment($active_stream, $error, $success, $rtmp_url, $stream_key, $hls_url); ?>
    </div>

    <script>
        function toggleKeyVisibility(input) {
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
            } else {
                input.type = 'password';
            }
        }

        document.querySelectorAll('.btn-toggle-key').forEach((button) => {
            button.addEventListener('click', () => {
                const wrapper = button.closest('.copy-wrapper');
                const keyInput = wrapper ? wrapper.querySelector('input') : null;
                toggleKeyVisibility(keyInput);
            });
        });

        // Feedback visual para archivo
        const fileInput = document.getElementById('cover_image');
        if (fileInput) {
            fileInput.addEventListener('change', function() {
                const textContainer = document.querySelector('.dropzone-text p');
                if (this.files && this.files.length > 0) {
                    textContainer.textContent = "✓ Archivo listo: " + this.files[0].name;
                    textContainer.style.color = "#b8baff";
                }
            });
        }
    </script>
</body>
</html>