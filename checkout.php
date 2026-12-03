<?php
require_once 'config.php';

$session_id = session_id();
$errors = [];
$success = '';

// Get cart items
$stmt = $conn->prepare("SELECT c.*, p.name, p.price, p.sale_price, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.session_id = ?");
$stmt->execute([$session_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    header('Location: cart.php');
    exit;
}

// Calculate total
$subtotal = 0;
foreach ($cart_items as $item) {
    $price = $item['sale_price'] ?? $item['price'];
    $subtotal += $price * $item['quantity'];
}
$shipping = $subtotal > 100 ? 0 : 9.99;
$total = $subtotal + $shipping;

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $zip = trim($_POST['zip'] ?? '');
    $payment = $_POST['payment_method'] ?? '';

    // Validation
    if (empty($full_name)) $errors[] = 'Full name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (empty($phone)) $errors[] = 'Phone number is required.';
    if (empty($address)) $errors[] = 'Shipping address is required.';
    if (empty($city)) $errors[] = 'City is required.';
    if (empty($zip)) $errors[] = 'ZIP code is required.';
    if (empty($payment)) $errors[] = 'Payment method is required.';

    if (empty($errors)) {
        try {
            $conn->beginTransaction();

            // Create order
            $user_id = $_SESSION['user_id'] ?? null;
            $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, shipping_city, shipping_zip, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $total, $address, $city, $zip, $payment]);
            $order_id = $conn->lastInsertId();

            // Add order items
            foreach ($cart_items as $item) {
                $price = $item['sale_price'] ?? $item['price'];
                $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $price]);

                // Update stock
                $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }

            // Clear cart
            $stmt = $conn->prepare("DELETE FROM cart WHERE session_id = ?");
            $stmt->execute([$session_id]);

            $conn->commit();
            $success = "Order placed successfully! Order ID: #$order_id";
            $cart_items = []; // Clear display
        } catch (Exception $e) {
            $conn->rollBack();
            $errors[] = 'An error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1 class="page-title">Checkout</h1>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <h3>✅ <?php echo $success; ?></h3>
            <p>Thank you for your order! You will receive a confirmation email shortly.</p>
            <a href="index.php" class="btn btn-primary">Continue Shopping</a>
        </div>
        <?php else: ?>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
            <p>❌ <?php echo $error; ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="checkout-grid">
            <div class="checkout-form">
                <h2>Shipping Information</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" class="form-control" required 
                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Phone *</label>
                            <input type="tel" name="phone" class="form-control" required
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Shipping Address *</label>
                        <input type="text" name="address" class="form-control" required
                               value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>City *</label>
                            <input type="text" name="city" class="form-control" required
                                   value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>ZIP Code *</label>
                            <input type="text" name="zip" class="form-control" required
                                   value="<?php echo htmlspecialchars($_POST['zip'] ?? ''); ?>">
                        </div>
                    </div>

                    <h2>Payment Method</h2>
                    <div class="form-group">
                        <label class="radio-label">
                            <input type="radio" name="payment_method" value="credit_card" checked>
                            💳 Credit/Debit Card
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="payment_method" value="paypal">
                            🅿️ PayPal
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="payment_method" value="cod">
                            📦 Cash on Delivery
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-large">Place Order - <?php echo formatPrice($total); ?></button>
                </form>
            </div>

            <div class="order-summary">
                <h2>Order Summary</h2>
                <div class="summary-items">
                    <?php foreach ($cart_items as $item): ?>
                    <?php $item_price = $item['sale_price'] ?? $item['price']; ?>
                    <div class="summary-item">
                        <span><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['quantity']; ?></span>
                        <span><?php echo formatPrice($item_price * $item['quantity']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span><?php echo formatPrice($subtotal); ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping:</span>
                    <span><?php echo $shipping == 0 ? 'FREE' : formatPrice($shipping); ?></span>
                </div>
                <div class="summary-row total">
                    <span>Total:</span>
                    <span><?php echo formatPrice($total); ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
