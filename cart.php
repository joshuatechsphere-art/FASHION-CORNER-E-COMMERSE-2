<?php
require_once 'config.php';

$session_id = session_id();
$message = '';

// Handle remove from cart
if (isset($_GET['remove'])) {
    $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND session_id = ?");
    $stmt->execute([(int)$_GET['remove'], $session_id]);
    $message = 'Item removed from cart.';
}

// Handle update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $cart_id => $qty) {
        $qty = (int)$qty;
        if ($qty > 0) {
            $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND session_id = ?");
            $stmt->execute([$qty, $cart_id, $session_id]);
        } else {
            $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND session_id = ?");
            $stmt->execute([$cart_id, $session_id]);
        }
    }
    $message = 'Cart updated.';
}

// Handle clear cart
if (isset($_GET['clear'])) {
    $stmt = $conn->prepare("DELETE FROM cart WHERE session_id = ?");
    $stmt->execute([$session_id]);
    $message = 'Cart cleared.';
}

// Get cart items
$stmt = $conn->prepare("SELECT c.*, p.name, p.price, p.sale_price, p.image, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.session_id = ?");
$stmt->execute([$session_id]);
$cart_items = $stmt->fetchAll();

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $price = $item['sale_price'] ?? $item['price'];
    $subtotal += $price * $item['quantity'];
}
$shipping = $subtotal > 100 ? 0 : 9.99;
$total = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1 class="page-title">Shopping Cart</h1>

        <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <p>🛒 Your cart is empty.</p>
                <a href="index.php" class="btn btn-primary">Continue Shopping</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="cart-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $item): ?>
                            <?php $item_price = $item['sale_price'] ?? $item['price']; ?>
                            <tr>
                                <td class="cart-product">
                                    <img src="uploads/<?php echo htmlspecialchars($item['image'] ?: 'placeholder.jpg'); ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>"
                                         onerror="this.src='https://via.placeholder.com/80x80?text=Item'">
                                    <span><?php echo htmlspecialchars($item['name']); ?></span>
                                </td>
                                <td><?php echo formatPrice($item_price); ?></td>
                                <td>
                                    <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                                           value="<?php echo $item['quantity']; ?>" 
                                           min="1" max="<?php echo $item['stock']; ?>" 
                                           class="form-control small">
                                </td>
                                <td><?php echo formatPrice($item_price * $item['quantity']); ?></td>
                                <td>
                                    <a href="cart.php?remove=<?php echo $item['id']; ?>" class="btn btn-small btn-danger">Remove</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="cart-actions">
                    <button type="submit" name="update_cart" class="btn btn-secondary">Update Cart</button>
                    <a href="cart.php?clear=1" class="btn btn-danger">Clear Cart</a>
                </div>
            </form>

            <div class="cart-summary">
                <h3>Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span><?php echo formatPrice($subtotal); ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping:</span>
                    <span><?php echo $shipping == 0 ? 'FREE' : formatPrice($shipping); ?></span>
                </div>
                <?php if ($subtotal < 100): ?>
                <p class="shipping-note">Add <?php echo formatPrice(100 - $subtotal); ?> more for free shipping!</p>
                <?php endif; ?>
                <div class="summary-row total">
                    <span>Total:</span>
                    <span><?php echo formatPrice($total); ?></span>
                </div>
                <a href="checkout.php" class="btn btn-primary btn-large">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
