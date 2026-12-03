<?php
require_once 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Get product details
$stmt = $conn->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php');
    exit;
}

// Handle add to cart
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $size = $_POST['size'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 1);
    $session_id = session_id();
    
    // Check if already in cart
    $stmt = $conn->prepare("SELECT * FROM cart WHERE session_id = ? AND product_id = ?");
    $stmt->execute([$session_id, $id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $new_qty = $existing['quantity'] + $quantity;
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$new_qty, $existing['id']]);
    } else {
        $stmt = $conn->prepare("INSERT INTO cart (session_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$session_id, $id, $quantity]);
    }
    $message = 'Product added to cart!';
}

// Get related products
$stmt = $conn->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? ORDER BY RAND() LIMIT 4");
$stmt->execute([$product['category_id'], $id]);
$related = $stmt->fetchAll();

// Get sizes
$sizes = explode(',', $product['size']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?> <a href="cart.php">View Cart</a></div>
        <?php endif; ?>

        <div class="breadcrumb">
            <a href="index.php">Home</a> &raquo; 
            <a href="index.php?category=<?php echo $product['category_id']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a> &raquo; 
            <?php echo htmlspecialchars($product['name']); ?>
        </div>

        <div class="product-detail">
            <div class="product-detail-image">
                <img src="uploads/<?php echo htmlspecialchars($product['image'] ?: 'placeholder.jpg'); ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     onerror="this.src='https://via.placeholder.com/500x600?text=<?php echo urlencode($product['name']); ?>'">
                <?php if ($product['sale_price']): ?>
                <span class="badge sale-badge large">-<?php echo round((1 - $product['sale_price']/$product['price']) * 100); ?>%</span>
                <?php endif; ?>
            </div>
            
            <div class="product-detail-info">
                <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="product-price large">
                    <?php if ($product['sale_price']): ?>
                        <span class="price-sale"><?php echo formatPrice($product['sale_price']); ?></span>
                        <span class="price-original"><?php echo formatPrice($product['price']); ?></span>
                    <?php else: ?>
                        <span class="price"><?php echo formatPrice($product['price']); ?></span>
                    <?php endif; ?>
                </div>

                <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>

                <div class="product-meta">
                    <p><strong>Color:</strong> <?php echo htmlspecialchars($product['color']); ?></p>
                    <p><strong>Availability:</strong> 
                        <?php if ($product['stock'] > 0): ?>
                            <span class="in-stock">In Stock (<?php echo $product['stock']; ?> available)</span>
                        <?php else: ?>
                            <span class="out-of-stock">Out of Stock</span>
                        <?php endif; ?>
                    </p>
                </div>

                <?php if ($product['stock'] > 0): ?>
                <form method="POST" class="add-to-cart-form">
                    <div class="form-group">
                        <label>Select Size:</label>
                        <div class="size-options">
                            <?php foreach ($sizes as $s): ?>
                            <label class="size-option">
                                <input type="radio" name="size" value="<?php echo trim($s); ?>" <?php echo $s === trim($sizes[0]) ? 'checked' : ''; ?>>
                                <span><?php echo trim($s); ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="quantity">Quantity:</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" class="form-control small">
                    </div>

                    <button type="submit" name="add_to_cart" class="btn btn-primary btn-large">
                        🛒 Add to Cart
                    </button>
                </form>
                <?php else: ?>
                <button class="btn btn-disabled" disabled>Out of Stock</button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Related Products -->
        <?php if (!empty($related)): ?>
        <section class="related-products">
            <h2 class="section-title">You May Also Like</h2>
            <div class="product-grid four-col">
                <?php foreach ($related as $rel): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="uploads/<?php echo htmlspecialchars($rel['image'] ?: 'placeholder.jpg'); ?>" 
                             alt="<?php echo htmlspecialchars($rel['name']); ?>"
                             onerror="this.src='https://via.placeholder.com/300x400?text=<?php echo urlencode($rel['name']); ?>'">
                    </div>
                    <div class="product-info">
                        <h3><a href="product.php?id=<?php echo $rel['id']; ?>"><?php echo htmlspecialchars($rel['name']); ?></a></h3>
                        <div class="product-price">
                            <?php if ($rel['sale_price']): ?>
                                <span class="price-sale"><?php echo formatPrice($rel['sale_price']); ?></span>
                                <span class="price-original"><?php echo formatPrice($rel['price']); ?></span>
                            <?php else: ?>
                                <span class="price"><?php echo formatPrice($rel['price']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
