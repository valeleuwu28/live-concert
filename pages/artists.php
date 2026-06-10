<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Obtener todos los artistas con estadísticas agregadas
$sql = "SELECT a.id_artist, a.artist_name, a.genre, a.verified, 
               u.username, u.profile_picture, u.bio, u.birth_date,
               (SELECT COUNT(*) FROM follows f WHERE f.artists_id_artist = a.id_artist) as followers_count,
               (SELECT COUNT(*) FROM live_streams ls WHERE ls.artists_id_artist = a.id_artist) as total_streams,
               (SELECT COUNT(*) FROM vod_videos vv WHERE vv.artists_id_artist = a.id_artist) as total_vods,
               (SELECT COALESCE(SUM(views),0) FROM live_streams WHERE artists_id_artist = a.id_artist) as total_views
        FROM artists a
        JOIN users u ON a.users_id_user = u.id_user
        ORDER BY a.artist_name";
$result = $conn->query($sql);
$artists = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artistas - LiveConcert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/artist.css">
    <link rel="stylesheet" href="../assets/css/index.css">
</head>
<body class="discover-page">
 <header class="site-header">
    <nav class="nav-container">
        <div class="logo">
            <span class="logo-icon">🎸</span> LiveConcert
        </div>
        <ul class="nav-menu">
            <li><a href="../index.php" class="nav-link">Inicio</a></li>
            <?php if (isLoggedIn()): ?>
                <li><a href="../pages/<?php echo getUserRole(); ?>/dashboard.php" class="nav-link">Dashboard</a></li>
                <li><a href="../pages/artists.php" class="nav-link active">Artistas</a></li>
                <li><a href="../pages/logout.php" class="nav-link btn-logout">Cerrar sesión (<?php echo $_SESSION['username']; ?>)</a></li>
            <?php else: ?>
                <li><a href="../pages/login.php" class="nav-link">Iniciar sesión</a></li>
                <li><a href="../pages/register.php" class="nav-link btn-nav-register">Registrarse</a></li>
                <li><a href="../pages/artists.php" class="nav-link active">Artistas</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>
    <div class="discover-container">
       

        <section class="artists-grid">
            <?php foreach ($artists as $artist): 
                $avatar = !empty($artist['profile_picture']) ? '../' . $artist['profile_picture'] : '../uploads/avatars/default_avatar.jpg';
            ?>
                <div class="artist-card" data-id="<?php echo $artist['id_artist']; ?>">
                    <div class="card-avatar-wrapper">
                        <img src="<?php echo $avatar; ?>" class="artist-avatar-img" alt="<?php echo htmlspecialchars($artist['artist_name']); ?>">
                        <?php if ($artist['verified']): ?>
                            <span class="verified-badge" title="Artista Verificado">
                                <svg viewBox="0 0 24 24" class="verified-icon"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card-info">
                        <h3><?php echo htmlspecialchars($artist['artist_name']); ?></h3>
                        <span class="genre-tag"><?php echo htmlspecialchars($artist['genre']); ?></span>
                        
                        <div class="mini-stats-row">
                            <div class="mini-stat">
                                <span class="stat-num"><?php echo number_format($artist['followers_count']); ?></span>
                                <span class="stat-lbl">Fans</span>
                            </div>
                            <div class="mini-stat">
                                <span class="stat-num"><?php echo $artist['total_streams']; ?></span>
                                <span class="stat-lbl">Lives</span>
                            </div>
                            <div class="mini-stat">
                                <span class="stat-num"><?php echo $artist['total_vods']; ?></span>
                                <span class="stat-lbl">VODs</span>
                            </div>
                        </div>
                    </div>
                    
                    <button class="btn-view-details">Ver Perfil Completo</button>
                </div>
            <?php endforeach; ?>
        </section>
    </div>

    <div id="artistModal" class="modal-overlay">
        <div class="modal-wrapper">
            <button class="modal-close-btn" aria-label="Cerrar modal">&times;</button>
            <div id="modalLoading" class="modal-loader" style="display: none;">
                <div class="spinner"></div>
            </div>
            <div id="modalContent" class="modal-body-content"></div>
        </div>
    </div>

    <script>
        const modal = document.getElementById('artistModal');
        const modalContent = document.getElementById('modalContent');
        const modalLoading = document.getElementById('modalLoading');
        const closeBtn = document.querySelector('.modal-close-btn');

        // Escuchar clics en los botones de detalles o en la tarjeta completa para mejorar UX
        document.querySelectorAll('.artist-card').forEach(card => {
            card.addEventListener('click', function() {
                const artistId = this.getAttribute('data-id');
                
                modalContent.innerHTML = '';
                modalLoading.style.display = 'block';
                modal.classList.add('active');
                
                fetch(`../api/artist_details.php?id=${artistId}`)
                    .then(response => {
                        if (!response.ok) throw new Error('Error al cargar detalles');
                        return response.text();
                    })
                    .then(html => {
                        modalLoading.style.display = 'none';
                        modalContent.innerHTML = html;
                    })
                    .catch(err => {
                        modalLoading.style.display = 'none';
                        modalContent.innerHTML = `<p class="modal-error">⚠️ No se pudieron cargar los detalles del artista.</p>`;
                    });
            });
        });

        // Eventos de cierre del modal
        closeBtn.onclick = function(e) {
            e.stopPropagation();
            modal.classList.remove('active');
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.classList.remove('active');
            }
        }
        // Delegación de eventos para el botón "Seguir" dentro del modal
document.body.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-follow-modal');
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();
    
    // Solo si no es un enlace (por si es el <a> para login)
    if (btn.tagName === 'A') return;
    
    const artistId = btn.dataset.artist;
    const isFollowing = btn.dataset.following === '1';
    
    fetch('../api/toggle_follow.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `artist_id=${artistId}&follow=${isFollowing ? '0' : '1'}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            btn.dataset.following = data.following ? '1' : '0';
            btn.textContent = data.following ? '✓ Siguiendo' : '+ Seguir';
            
            // Actualizar contador de seguidores dentro del modal
            const followersSpan = document.getElementById('followersCount');
            if (followersSpan) {
                let current = parseInt(followersSpan.innerText.replace(/,/g, ''));
                if (data.following) current++;
                else current--;
                followersSpan.innerText = current.toLocaleString();
            }
            
            // Actualizar contador de seguidores en la tarjeta correspondiente (fuera del modal)
            const card = document.querySelector(`.artist-card[data-id="${artistId}"] .stat-num:first-child`);
            if (card) {
                let currentCard = parseInt(card.innerText.replace(/,/g, ''));
                if (data.following) currentCard++;
                else currentCard--;
                card.innerText = currentCard.toLocaleString();
            }
        } else {
            alert('Error: ' + (data.error || 'No se pudo actualizar'));
        }
    })
    .catch(err => {
        console.error('Fetch error:', err);
        alert('Error de conexión con el servidor');
    });
});
    </script>
</body>
</html>