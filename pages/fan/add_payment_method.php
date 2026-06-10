<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
requireLogin();
if (getUserRole() !== 'fan') die("Acceso restringido");

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $card_number = preg_replace('/\s+/', '', $_POST['card_number']);
    $card_holder = sanitize($_POST['card_holder']);
    $expiry_month = (int)$_POST['expiry_month'];
    $expiry_year = (int)$_POST['expiry_year'];
    $cvv = $_POST['cvv']; 
    $card_brand = sanitize($_POST['card_brand']);

    // Validación básica del backend
    if (strlen($card_number) != 16 || !ctype_digit($card_number)) {
        $error = "Número de tarjeta inválido (debe tener 16 dígitos).";
    } elseif ($expiry_month < 1 || $expiry_month > 12) {
        $error = "Mes de expiración inválido.";
    } elseif ($expiry_year < date('Y') || $expiry_year > date('Y')+10) {
        $error = "Año de expiración inválido.";
    } elseif (strlen($cvv) < 3 || strlen($cvv) > 4 || !ctype_digit($cvv)) {
        $error = "CVV inválido.";
    } else {
        $last4 = substr($card_number, -4);
        
        // Verificar si es la primera tarjeta para hacerla predeterminada
        $check = $conn->prepare("SELECT COUNT(*) as total FROM payment_methods WHERE users_id_user = ?");
        $check->bind_param("i", $user_id);
        $check->execute();
        $is_first = $check->get_result()->fetch_assoc()['total'] == 0;
        $is_default = $is_first ? 1 : 0;
        
        $stmt = $conn->prepare("INSERT INTO payment_methods (users_id_user, card_last4, card_brand, card_holder_name, expiry_month, expiry_year, is_default) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssii", $user_id, $last4, $card_brand, $card_holder, $expiry_month, $expiry_year, $is_default);
        if ($stmt->execute()) {
            $success = "Tarjeta agregada correctamente.";
            $_POST = [];
        } else {
            $error = "Error al guardar: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Tarjeta - FanTracks</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/fan_dashboard.css">
    <link rel="stylesheet" href="../../assets/css/payment_forms.css">
</head>
<body class="checkout-page">

    <div class="checkout-container">
        <a href="payment_methods.php" class="back-link">← Volver a métodos de pago</a>
        
        <div class="checkout-header">
            <h1>💳 Agregar método de pago</h1>
            <p>Vincula una nueva tarjeta para tus suscripciones VIP y pases de conciertos.</p>
        </div>

        <?php if ($success): ?>
            <div class="alert-box success">
                <span class="alert-icon">✨</span>
                <p><?php echo $success; ?> Redirigiendo...</p>
            </div>
            <meta http-equiv="refresh" content="2;url=payment_methods.php">
        <?php else: ?>
            
            <?php if ($error): ?>
                <div class="alert-box error">
                    <span class="alert-icon">⚠️</span>
                    <p><?php echo $error; ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" class="payment-form">
                <div class="form-group">
                    <label for="card_number">Número de tarjeta</label>
                    <input type="text" id="card_number" name="card_number" maxlength="19" placeholder="1234 5678 9012 3456" required autocomplete="cc-number">
                </div>

                <div class="form-group">
                    <label for="card_holder">Nombre del titular</label>
                    <input type="text" id="card_holder" name="card_holder" placeholder="Como figura en el plástico" required autocomplete="cc-name">
                </div>

                <div class="form-group">
                    <label for="card_brand">Franquicia / Marca</label>
                    <div class="select-wrapper">
                        <select id="card_brand" name="card_brand" required>
                            <option value="" disabled selected>Selecciona una opción</option>
                            <option value="Visa">Visa</option>
                            <option value="Mastercard">Mastercard</option>
                            <option value="American Express">American Express</option>
                            <option value="Otro">Otro / Tarjeta Local</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="expiry_month">Mes de expiración</label>
                        <input type="number" id="expiry_month" name="expiry_month" min="1" max="12" placeholder="MM" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="expiry_year">Año de expiración</label>
                        <input type="number" id="expiry_year" name="expiry_year" min="<?php echo date('Y'); ?>" max="<?php echo date('Y')+10; ?>" placeholder="AAAA" required>
                    </div>

                    <div class="form-group">
                        <label for="cvv">Código CVV</label>
                        <input type="password" id="cvv" name="cvv" maxlength="4" placeholder="•••" required autocomplete="cc-csc">
                    </div>
                </div>

                <button type="submit" class="btn-submit-payment">Guardar y Vincular Tarjeta</button>
            </form>

            <div class="security-badge">
                <p>🔒 <strong>Entorno Seguro en Pruebas:</strong> Los datos introducidos no se almacenan de manera real ni se procesan transacciones financieras efectivas.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Formateador visual e interactivo de tarjeta en tiempo real (Separación cada 4 números)
        const cardNumberInput = document.getElementById('card_number');
        cardNumberInput.addEventListener('input', function (e) {
            let target = e.target;
            let position = target.selectionStart;
            let length = target.value.length;
            
            // Limpiar cualquier carácter no numérico
            let value = target.value.replace(/\D/g, '');
            // Añadir espacios cada 4 dígitos
            let formatted = value.replace(/(.{4})/g, '$1 ').trim();
            
            target.value = formatted;
            
            // Mantener la posición del cursor de forma nativa
            if(position !== length) {
                target.setSelectionRange(position, position);
            }
        });
    </script>
</body>
</html>