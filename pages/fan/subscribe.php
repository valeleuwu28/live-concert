<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireLogin();
if (getUserRole() !== 'fan') die("Acceso restringido");

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Obtener métodos de pago del usuario
$methods = [];
$stmt = $conn->prepare("SELECT * FROM payment_methods WHERE users_id_user = ? ORDER BY is_default DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$methods = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (count($methods) == 0) {
    $error = "Debes agregar un método de pago antes de suscribirte.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['plan_type']) && isset($_POST['payment_method'])) {
    $plan = $_POST['plan_type'];
    $payment_method_id = (int)$_POST['payment_method'];
    $start_date = date('Y-m-d');
    $end_date = ($plan == 'monthly') ? date('Y-m-d', strtotime('+1 month')) : date('Y-m-d', strtotime('+1 year'));
    
    // Verificar método de pago pertenece al usuario
    $check_pm = $conn->prepare("SELECT id_payment_method FROM payment_methods WHERE id_payment_method = ? AND users_id_user = ?");
    $check_pm->bind_param("ii", $payment_method_id, $user_id);
    $check_pm->execute();
    if ($check_pm->get_result()->num_rows == 0) {
        $error = "Método de pago inválido.";
    } elseif (!hasActiveSubscription($user_id, $conn)) {
        $stmt = $conn->prepare("INSERT INTO subscriptions (plan_type, start_date, end_date, status, users_id_user, payment_method_id) VALUES (?, ?, ?, 'active', ?, ?)");
        $stmt->bind_param("sssii", $plan, $start_date, $end_date, $user_id, $payment_method_id);
        if ($stmt->execute()) {
            $success = "Suscripción activada correctamente.";
        } else {
            $error = "Error al activar la suscripción.";
        }
    } else {
        $error = "Ya tienes una suscripción activa.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Suscripción - LiveConcert</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .container { max-width: 500px; margin: 2rem auto; background: #1e1e2a; padding: 2rem; border-radius: 16px; }
        .payment-method { background: #0c0c16; border-radius: 8px; padding: 0.5rem; margin-bottom: 0.5rem; }
        .alert { padding: 0.5rem; border-radius: 8px; margin: 1rem 0; }
    </style>
</head>
<body>
<div class="container">
    <h1>📦 Suscripción a LiveConcert</h1>
    <?php if ($error): ?>
        <div class="alert error"><?php echo $error; ?></div>
    <?php elseif ($success): ?>
        <div class="alert success"><?php echo $success; ?> <a href="dashboard.php">Ir a mi panel</a></div>
    <?php else: ?>
        <?php if (empty($methods)): ?>
            <p>No tienes tarjetas guardadas. <a href="add_payment_method.php">Agrega una tarjeta</a> antes de suscribirte.</p>
        <?php elseif (!hasActiveSubscription($user_id, $conn)): ?>
            <form method="POST">
                <div class="form-group">
                    <label>Plan:</label>
                    <label><input type="radio" name="plan_type" value="monthly" required> Mensual - $9.99</label>
                    <label><input type="radio" name="plan_type" value="yearly"> Anual - $99.99</label>
                </div>
                <div class="form-group">
                    <label>Método de pago:</label>
                    <?php foreach ($methods as $m): ?>
                        <div class="payment-method">
                            <label>
                                <input type="radio" name="payment_method" value="<?php echo $m['id_payment_method']; ?>" <?php echo $m['is_default'] ? 'checked' : ''; ?> required>
                                <?php echo $m['card_brand']; ?> **** <?php echo $m['card_last4']; ?> - Expira <?php echo str_pad($m['expiry_month'],2,'0',STR_PAD_LEFT) . '/' . $m['expiry_year']; ?>
                                <?php if ($m['is_default']): ?> <span>(Predeterminada)</span> <?php endif; ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                    <a href="add_payment_method.php" style="font-size:0.8rem;">+ Agregar nueva tarjeta</a>
                </div>
                <button type="submit" class="btn btn-primary">Confirmar suscripción</button>
            </form>
        <?php else: ?>
            <p>Ya tienes una suscripción activa. <a href="dashboard.php">Volver al panel</a></p>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>