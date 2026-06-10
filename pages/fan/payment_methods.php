<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireLogin();
if (getUserRole() !== 'fan') die("Acceso restringido");

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Obtener métodos de pago actuales
$methods = [];
$stmt = $conn->prepare("SELECT * FROM payment_methods WHERE users_id_user = ? ORDER BY is_default DESC, created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$methods = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Procesar eliminación
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $del_stmt = $conn->prepare("DELETE FROM payment_methods WHERE id_payment_method = ? AND users_id_user = ?");
    $del_stmt->bind_param("ii", $delete_id, $user_id);
    if ($del_stmt->execute()) {
        $message = "Método de pago eliminado correctamente.";
        header("Refresh:1; url=payment_methods.php");
    } else {
        $error = "No se pudo eliminar el método de pago.";
    }
}

// Procesar marcar como predeterminado
if (isset($_GET['default']) && is_numeric($_GET['default'])) {
    $default_id = (int)$_GET['default'];
    $conn->begin_transaction();
    $conn->query("UPDATE payment_methods SET is_default = FALSE WHERE users_id_user = $user_id");
    $def_stmt = $conn->prepare("UPDATE payment_methods SET is_default = TRUE WHERE id_payment_method = ? AND users_id_user = ?");
    $def_stmt->bind_param("ii", $default_id, $user_id);
    if ($def_stmt->execute()) {
        $message = "Método de pago predeterminado actualizado.";
    } else {
        $error = "Error al actualizar el método predeterminado.";
    }
    $conn->commit();
    header("Refresh:1; url=payment_methods.php");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Métodos de Pago - FanTracks</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/fan_dashboard.css">
    <link rel="stylesheet" href="../../assets/css/payment_methods.css">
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
                    <li><a href="../profile.php">👤 Mi Perfil</a></li>
                    <li><a href="payment_methods.php">💳 Métodos de pago</a></li>
                    <li class="logout"><a href="../logout.php">🚪 Cerrar sesión</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="payments-content">
        <div class="payments-header">
            <a href="dashboard.php" class="back-link">← Volver al panel</a>
            <div class="title-row">
                <div>
                    <h1>💳 Métodos de pago</h1>
                    <p class="subtitle">Administra tus tarjetas vinculadas para pases virtuales y renovación de suscripciones.</p>
                </div>
                <a href="add_payment_method.php" class="btn btn-primary">+ Agregar nueva tarjeta</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert-box success">
                <span class="alert-icon">✨</span>
                <p><?php echo $message; ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert-box error">
                <span class="alert-icon">⚠️</span>
                <p><?php echo $error; ?></p>
            </div>
        <?php endif; ?>

        <div class="cards-grid">
            <?php if (count($methods) == 0): ?>
                <div class="empty-cards-state">
                    <div class="empty-icon">💳</div>
                    <h3>No hay tarjetas vinculadas</h3>
                    <p>Aún no tienes tarjetas de crédito o débito guardadas. Vincula una para empezar a adquirir contenido premium.</p>
                    <a href="add_payment_method.php" class="btn btn-secondary">+ Vincular mi primera tarjeta</a>
                </div>
            <?php else: ?>
                <?php foreach ($methods as $m): 
                    $brand_class = strtolower(str_replace(' ', '-', $m['card_brand']));
                ?>
                    <div class="digital-card <?php echo $brand_class; ?>">
                        <div class="card-inner-top">
                            <div class="brand-info">
                                <span class="chip-icon"></span>
                                <span class="card-brand-name"><?php echo htmlspecialchars($m['card_brand']); ?></span>
                            </div>
                            <?php if ($m['is_default']): ?>
                                <span class="default-badge">Predeterminada</span>
                            <?php endif; ?>
                        </div>

                        <div class="card-number-display">
                            •••• •••• •••• <?php echo $m['card_last4']; ?>
                        </div>

                        <div class="card-inner-bottom">
                            <div class="meta-holder">
                                <span class="label">Titular</span>
                                <span class="value"><?php echo htmlspecialchars($m['card_holder_name']); ?></span>
                            </div>
                            <div class="meta-expiry">
                                <span class="label">Expira</span>
                                <span class="value"><?php echo str_pad($m['expiry_month'], 2, '0', STR_PAD_LEFT) . '/' . substr($m['expiry_year'], -2); ?></span>
                            </div>
                        </div>

                        <div class="card-overlay-actions">
                            <?php if (!$m['is_default']): ?>
                                <a href="?default=<?php echo $m['id_payment_method']; ?>" class="btn-card-action action-default">Hacer Principal</a>
                            <?php endif; ?>
                            <a href="?delete=<?php echo $m['id_payment_method']; ?>" class="btn-card-action action-delete" onclick="return confirm('¿Estás seguro de que deseas eliminar permanentemente esta tarjeta?')">Eliminar</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>