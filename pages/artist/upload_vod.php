<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireRole('artist');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $artist_id = $_SESSION['artist_id'];
    $source_type = $_POST['source_type'] ?? 'file';

    $cover_image = NULL;
    
    // --- Procesar imagen de portada ---
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $img_dir = '../../uploads/streams/';
        if (!is_dir($img_dir)) mkdir($img_dir, 0755, true);
        
        $img_ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        $allowed_img = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($img_ext, $allowed_img)) {
            $new_img_name = 'vod_cover_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $img_ext;
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $img_dir . $new_img_name)) {
                $cover_image = 'uploads/streams/' . $new_img_name;
            } else {
                $error = "Error al mover la imagen de portada.";
            }
        } else {
            $error = "Formato de imagen no permitido (Usa JPG, PNG o WEBP).";
        }
    }

    // --- Procesamiento según tipo de fuente ---
    if (!$error) {
        if ($source_type === 'file') {
            // Subida de archivo local
            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                $upload_dir_raw = '../../uploads/videos_raw/';
                if (!is_dir($upload_dir_raw)) mkdir($upload_dir_raw, 0755, true);
                
                $video_ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
                $original_name = $_FILES['video_file']['name'];
                $temp_file = $upload_dir_raw . uniqid() . '_raw.' . $video_ext;
                
                if (move_uploaded_file($_FILES['video_file']['tmp_name'], $temp_file)) {
                    
                    // Determinar el modo de procesamiento elegido por el artista
                    $process_mode = $_POST['process_mode'] ?? 'hls'; // 'hls' o 'direct'
                    
                    if ($process_mode === 'direct' && in_array($video_ext, ['mp4', 'webm', 'mov'])) {
                        // --- MODO DIRECTO: guardar MP4 sin conversión ---
                        $direct_upload_dir = '../../uploads/videos_direct/';
                        if (!is_dir($direct_upload_dir)) mkdir($direct_upload_dir, 0755, true);
                        
                        // Generar un nombre seguro (sin espacios, caracteres especiales)
                        $safe_filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '', $original_name);
                        $destination = $direct_upload_dir . $safe_filename;
                        
                        if (rename($temp_file, $destination)) {
                            $video_url = 'uploads/videos_direct/' . $safe_filename;
                            $stmt = $conn->prepare("INSERT INTO vod_videos (title, description, video_url, cover_image, artists_id_artist) VALUES (?, ?, ?, ?, ?)");
                            $stmt->bind_param("ssssi", $title, $description, $video_url, $cover_image, $artist_id);
                            if ($stmt->execute()) {
                                $success = "🎉 Video MP4 subido directamente (sin conversión). ¡Listo para reproducir!";
                            } else {
                                $error = "Error al guardar en la base de datos.";
                            }
                        } else {
                            $error = "Error al mover el archivo a la carpeta definitiva.";
                        }
                    } else {
                        // --- MODO HLS: transcodificar a HLS (requiere FFmpeg) ---
                        $output_id = uniqid();
                        $output_dir = '../../uploads/vods_hls/' . $output_id . '/';
                        mkdir($output_dir, 0755, true);
                        $playlist = $output_dir . 'playlist.m3u8';
                        
                        $ffmpeg_cmd = "ffmpeg -i \"$temp_file\" -c:v libx264 -c:a aac -hls_time 10 -hls_list_size 0 -f hls \"$playlist\" 2>&1";
                        exec($ffmpeg_cmd, $output, $return_code);
                        
                        if ($return_code === 0) {
                            $video_url = 'uploads/vods_hls/' . $output_id . '/playlist.m3u8';
                            $stmt = $conn->prepare("INSERT INTO vod_videos (title, description, video_url, cover_image, artists_id_artist) VALUES (?, ?, ?, ?, ?)");
                            $stmt->bind_param("ssssi", $title, $description, $video_url, $cover_image, $artist_id);
                            if ($stmt->execute()) {
                                $success = "🎉 Video transcodificado a HLS y publicado con éxito.";
                                // Eliminar archivo temporal
                                if (file_exists($temp_file)) unlink($temp_file);
                            } else {
                                $error = "Error al registrar el video en la base de datos.";
                            }
                        } else {
                            $error = "Error en la transcodificación FFmpeg. Asegúrate de que el formato sea compatible (MP4 recomendado).";
                        }
                    }
                } else {
                    $error = "No se pudo mover el archivo de video al directorio temporal.";
                }
            } else {
                $error = "Debes seleccionar un archivo de video o asegurar que no supera el límite de subida.";
            }
        } else { // source_type === 'url'
            $external_url = sanitize($_POST['external_url']);
            if (filter_var($external_url, FILTER_VALIDATE_URL)) {
                $stmt = $conn->prepare("INSERT INTO vod_videos (title, description, video_url, cover_image, artists_id_artist) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssi", $title, $description, $external_url, $cover_image, $artist_id);
                if ($stmt->execute()) {
                    $success = "✨ Enlace externo guardado como VOD correctamente.";
                } else {
                    $error = "Error al guardar el enlace en la base de datos.";
                }
            } else {
                $error = "La URL proporcionada no es válida.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir VOD - LiveConcert</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/upload_vod.css">
    <style>
        .process-mode-option {
            background: #1e1e2a;
            padding: 1rem;
            border-radius: 12px;
            margin: 0.5rem 0 1rem;
        }
        .process-mode-option label {
            display: block;
            margin-bottom: 0.5rem;
            cursor: pointer;
        }
        .process-mode-option small {
            display: block;
            margin-left: 1.5rem;
            color: var(--periwinkle);
            font-size: 0.8rem;
        }
    </style>
</head>
<body class="auth-page">

    <div id="processingOverlay" class="processing-overlay" style="display: none;">
        <div class="loader-content">
            <div class="spinner"></div>
            <h3>🎬 Procesando y convirtiendo tu video...</h3>
            <p>Estamos adaptando tu video al protocolo streaming HLS. Esto puede demorar unos minutos dependiendo del tamaño del archivo.</p>
            <div class="progress-bar-container">
                <div class="progress-bar-fill"></div>
            </div>
            <small>⚠️ No cierres ni recargues esta pestaña.</small>
        </div>
    </div>

    <div class="vod-container">
        <a href="dashboard.php" class="back-link">← Volver al panel</a>

        <div class="vod-header">
            <h1>📀 Subir Grabación (VOD)</h1>
            <p>Sube tus conciertos pasados o videos exclusivos para que tus fans los disfruten bajo demanda.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert-success">✨ <?php echo $success; ?></div>
            <div style="text-align: center; margin-top: 2rem;">
                <a href="dashboard.php" class="btn btn-secondary">Ir al panel principal</a>
            </div>
        <?php else: ?>
            <form method="POST" enctype="multipart/form-data" class="vod-form" id="vodForm">
                
                <div class="form-group">
                    <label>Título de la grabación:</label>
                    <input type="text" name="title" placeholder="Ej. Live Session - Grandes Éxitos 2026" required>
                </div>

                <div class="form-group">
                    <label>Descripción / Setlist:</label>
                    <textarea name="description" rows="4" placeholder="Escribe los detalles del video o la lista de canciones interpretadas..."></textarea>
                </div>

                <!-- Selector de tipo de fuente -->
                <div class="form-group">
                    <label>Fuente del video:</label>
                    <div class="source-toggle">
                        <label><input type="radio" name="source_type" value="file" checked> Subir archivo local</label>
                        <label><input type="radio" name="source_type" value="url"> Enlace externo (YouTube, Vimeo, etc.)</label>
                    </div>
                </div>

                <!-- Campos para archivo local -->
                <div id="fileSection" class="source-section">
                    <div class="form-group">
                        <label>Archivo de Video:</label>
                        <div class="file-box-custom video-spec">
                            <input type="file" name="video_file" id="video_file" accept="video/mp4,video/mkv,video/avi,video/webm,video/mov">
                            <div class="file-box-placeholder" id="videoPlaceholder">
                                <span>🎥</span>
                                <p>Seleccionar Video</p>
                            </div>
                        </div>
                    </div>

                    <!-- Modo de procesamiento (solo para archivos) -->
                    <div class="process-mode-option">
                        <label><input type="radio" name="process_mode" value="hls" checked> <strong>🎬 Modo HLS (recomendado)</strong></label>
                        <small>Convierte tu video a HLS (segmentos .ts + .m3u8). Mejor rendimiento, adaptive bitrate y compatibilidad universal. Requiere FFmpeg en el servidor.</small>
                        
                        <label style="margin-top: 0.5rem;"><input type="radio" name="process_mode" value="direct"> <strong>📹 Modo directo (MP4/WebM)</strong></label>
                        <small>Sube el archivo sin conversión. Reproducción inmediata pero sin adaptive bitrate. Solo compatible con MP4, WebM y MOV.</small>
                    </div>
                </div>

                <!-- Campos para URL externa -->
                <div id="urlSection" class="source-section" style="display: none;">
                    <div class="form-group">
                        <label>URL del video (YouTube, Vimeo, etc.):</label>
                        <input type="url" name="external_url" id="external_url" placeholder="https://www.youtube.com/watch?v=... o https://vimeo.com/...">
                        <small class="field-hint">Se reproducirá directamente en la plataforma (iframe o reproductor nativo).</small>
                    </div>
                </div>

                <div class="form-group">
                    <label>Imagen de portada (opcional):</label>
                    <div class="file-box-custom">
                        <input type="file" name="cover_image" id="cover_image" accept="image/jpeg,image/png,image/webp">
                        <div class="file-box-placeholder" id="coverPlaceholder">
                            <span>📸</span>
                            <p>Elegir Imagen</p>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-submit-vod">🚀 Publicar VOD</button>
            </form>
        <?php endif; ?>
    </div>

    <script>
        // Toggle entre secciones de fuente
        const radioFile = document.querySelector('input[value="file"]');
        const radioUrl = document.querySelector('input[value="url"]');
        const fileSection = document.getElementById('fileSection');
        const urlSection = document.getElementById('urlSection');
        const videoFileInput = document.getElementById('video_file');
        const externalUrlInput = document.getElementById('external_url');

        function toggleSource() {
            if (radioFile.checked) {
                fileSection.style.display = 'block';
                urlSection.style.display = 'none';
                videoFileInput.required = true;
                externalUrlInput.required = false;
            } else {
                fileSection.style.display = 'none';
                urlSection.style.display = 'block';
                videoFileInput.required = false;
                externalUrlInput.required = true;
            }
        }

        if (radioFile && radioUrl) {
            radioFile.addEventListener('change', toggleSource);
            radioUrl.addEventListener('change', toggleSource);
            toggleSource();
        }

        // Mostrar overlay solo para modo HLS (que demora)
        const form = document.getElementById('vodForm');
        const processModeRadios = document.querySelectorAll('input[name="process_mode"]');
        if (form) {
            form.addEventListener('submit', function(e) {
                if (radioFile.checked && videoFileInput.files.length > 0) {
                    const isHlsMode = document.querySelector('input[name="process_mode"]:checked')?.value === 'hls';
                    if (isHlsMode) {
                        document.getElementById('processingOverlay').style.display = 'flex';
                    }
                }
            });
        }

        // Feedback visual para archivos
        function setupFileFeedback(inputId, placeholderId, defaultText) {
            const input = document.getElementById(inputId);
            const placeholder = document.getElementById(placeholderId);
            if(input && placeholder) {
                input.addEventListener('change', function() {
                    if(this.files && this.files.length > 0) {
                        placeholder.querySelector('p').textContent = this.files[0].name;
                        placeholder.querySelector('p').style.color = '#00ffcc';
                        placeholder.style.borderColor = 'var(--medium-slate)';
                    } else {
                        placeholder.querySelector('p').textContent = defaultText;
                    }
                });
            }
        }

        setupFileFeedback('cover_image', 'coverPlaceholder', 'Elegir Imagen');
        setupFileFeedback('video_file', 'videoPlaceholder', 'Seleccionar Video');
    </script>
</body>
</html>