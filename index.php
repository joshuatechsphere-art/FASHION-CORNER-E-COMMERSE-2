<?php
require_once 'config.php';

// Handle search
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Build query
$sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category;
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories
$categories = $conn->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get featured products
$featured = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_featured = 1 ORDER BY RAND() LIMIT 4")->fetchAll();

$page_title = $search ? "Search: $search" : "Home";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - <?php echo $page_title; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <?php if (!$search && !$category): ?>
    <section class="hero">
        <div class="hero-content">
            <h1>New Season Arrivals</h1>
            <p>Discover the latest trends in fashion. Up to 40% off on selected items.</p>
            <a href="#products" class="btn btn-primary">Shop Now</a>
        </div>
    </section>

    <!-- Featured Products -->
    <?php if (!empty($featured)): ?>
    <section class="featured-section">
        <div class="container">
            <h2 class="section-title">Featured Products</h2>
            <div class="product-grid">
                <?php foreach ($featured as $product): ?>
                <div class="product-card">
                    <?php if ($product['sale_price']): ?>
                    <span class="badge sale-badge">Sale</span>
                    <?php endif; ?>
                    <div class="product-image">
                        <img src="uploads/<?php echo htmlspecialchars($product['image'] ?: 'placeholder.jpg'); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             onerror="this.src='https://via.placeholder.com/300x400?text=<?php echo urlencode($product['name']); ?>'">
                    </div>
                    <div class="product-info">
                        <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                        <h3><a href="product.php?id=<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['name']); ?></a></h3>
                        <div class="product-price">
                            <?php if ($product['sale_price']): ?>
                                <span class="price-sale"><?php echo formatPrice($product['sale_price']); ?></span>
                                <span class="price-original"><?php echo formatPrice($product['price']); ?></span>
                            <?php else: ?>
                                <span class="price"><?php echo formatPrice($product['price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-small">View Details</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    <?php endif; ?>

    <!-- All Products -->
    <section class="products-section" id="products">
        <div class="container">
            <h2 class="section-title"><?php echo $search ? 'Search Results' : ($category ? 'Category Products' : 'All Products'); ?></h2>
            
            <?php if (empty($products)): ?>
                <p class="no-results">No products found. Try a different search.</p>
            <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <?php if ($product['sale_price']): ?>
                    <span class="badge sale-badge">Sale</span>
                    <?php endif; ?>
                    <?php if ($product['stock'] < 5 && $product['stock'] > 0): ?>
                    <span class="badge low-stock">Low Stock</span>
                    <?php endif; ?>
                    <div class="product-image">
                        <img src="uploads/<?php echo htmlspecialchars($product['image'] ?: 'placeholder.jpg'); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             onerror="this.src='https://via.placeholder.com/300x400?text=<?php echo urlencode($product['name']); ?>'">
                    </div>
                    <div class="product-info">
                        <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                        <h3><a href="product.php?id=<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['name']); ?></a></h3>
                        <div class="product-price">
                            <?php if ($product['sale_price']): ?>
                                <span class="price-sale"><?php echo formatPrice($product['sale_price']); ?></span>
                                <span class="price-original"><?php echo formatPrice($product['price']); ?></span>
                            <?php else: ?>
                                <span class="price"><?php echo formatPrice($product['price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-small">View Details</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
