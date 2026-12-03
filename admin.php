<?php
require_once 'config.php';

// Check admin access
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: login.php');
    exit;
}

$message = '';
$errors = [];

// Handle delete product
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    $message = 'Product deleted successfully.';
}

// Handle add/edit product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $sale_price = $_POST['sale_price'] ? (float)$_POST['sale_price'] : null;
    $category_id = (int)($_POST['category_id'] ?? 0);
    $size = trim($_POST['size'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $stock = (int)($_POST['stock'] ?? 0);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $edit_id = (int)($_POST['edit_id'] ?? 0);

    if (empty($name) || $price <= 0) {
        $errors[] = 'Name and price are required.';
    } else {
        // Handle image upload
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = 'product_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image);
        }

        if ($edit_id > 0) {
            // Update
            if ($image) {
                $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, sale_price=?, category_id=?, image=?, size=?, color=?, stock=?, is_featured=? WHERE id=?");
                $stmt->execute([$name, $description, $price, $sale_price, $category_id, $image, $size, $color, $stock, $is_featured, $edit_id]);
            } else {
                $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, sale_price=?, category_id=?, size=?, color=?, stock=?, is_featured=? WHERE id=?");
                $stmt->execute([$name, $description, $price, $sale_price, $category_id, $size, $color, $stock, $is_featured, $edit_id]);
            }
            $message = 'Product updated successfully.';
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO products (name, description, price, sale_price, category_id, image, size, color, stock, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $sale_price, $category_id, $image, $size, $color, $stock, $is_featured]);
            $message = 'Product added successfully.';
        }
    }
}

// Get all products
$products = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC")->fetchAll();

// Get categories
$categories = $conn->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get orders
$orders = $conn->query("SELECT o.*, u.username FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 20")->fetchAll();

// Get stats
$total_products = $conn->query("SELECT COUNT(*) as c FROM products")->fetch()['c'];
$total_orders = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch()['c'];
$total_revenue = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as c FROM orders WHERE status != 'cancelled'")->fetch()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container admin-panel">
        <h1 class="page-title">Admin Dashboard</h1>

        <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e): ?><p><?php echo $e; ?></p><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="admin-stats">
            <div class="stat-card">
                <h3><?php echo $total_products; ?></h3>
                <p>Products</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_orders; ?></h3>
                <p>Orders</p>
            </div>
            <div class="stat-card">
                <h3><?php echo formatPrice($total_revenue); ?></h3>
                <p>Revenue</p>
            </div>
        </div>

        <!-- Add Product Form -->
        <section class="admin-section">
            <h2>Add / Edit Product</h2>
            <form method="POST" enctype="multipart/form-data" class="admin-form">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                <div class="form-row">
                    <div class="form-group">
                        <label>Product Name *</label>
                        <input type="text" name="name" id="p_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" id="p_category" class="form-control">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="p_desc" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Price *</label>
                        <input type="number" name="price" id="p_price" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Sale Price (optional)</label>
                        <input type="number" name="sale_price" id="p_sale" class="form-control" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label>Stock</label>
                        <input type="number" name="stock" id="p_stock" class="form-control" min="0" value="0">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Size (comma separated)</label>
                        <input type="text" name="size" id="p_size" class="form-control" placeholder="S,M,L,XL">
                    </div>
                    <div class="form-group">
                        <label>Color</label>
                        <input type="text" name="color" id="p_color" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_featured" id="p_featured"> Featured Product
                    </label>
                </div>
                <button type="submit" class="btn btn-primary">Save Product</button>
                <button type="button" class="btn btn-secondary" onclick="resetForm()">Reset</button>
            </form>
        </section>

        <!-- Products Table -->
        <section class="admin-section">
            <h2>All Products</h2>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Featured</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?php echo $p['id']; ?></td>
                            <td><img src="uploads/<?php echo htmlspecialchars($p['image'] ?: 'placeholder.jpg'); ?>" alt="" class="thumb" onerror="this.src='https://via.placeholder.com/50x50?text=P'"></td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><?php echo htmlspecialchars($p['category_name']); ?></td>
                            <td>
                                <?php echo formatPrice($p['price']); ?>
                                <?php if ($p['sale_price']): ?>
                                <br><small class="text-sale"><?php echo formatPrice($p['sale_price']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $p['stock']; ?></td>
                            <td><?php echo $p['is_featured'] ? '⭐' : ''; ?></td>
                            <td>
                                <button class="btn btn-small btn-secondary" onclick="editProduct(<?php echo htmlspecialchars(json_encode($p)); ?>)">Edit</button>
                                <a href="admin.php?delete=<?php echo $p['id']; ?>" class="btn btn-small btn-danger" onclick="return confirm('Delete this product?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Recent Orders -->
        <section class="admin-section">
            <h2>Recent Orders</h2>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>#<?php echo $o['id']; ?></td>
                            <td><?php echo htmlspecialchars($o['username'] ?? 'Guest'); ?></td>
                            <td><?php echo formatPrice($o['total_amount']); ?></td>
                            <td><span class="status status-<?php echo $o['status']; ?>"><?php echo ucfirst($o['status']); ?></span></td>
                            <td><?php echo date('M j, Y', strtotime($o['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($orders)): ?>
                        <tr><td colspan="5">No orders yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
    function editProduct(p) {
        document.getElementById('edit_id').value = p.id;
        document.getElementById('p_name').value = p.name;
        document.getElementById('p_desc').value = p.description || '';
        document.getElementById('p_price').value = p.price;
        document.getElementById('p_sale').value = p.sale_price || '';
        document.getElementById('p_category').value = p.category_id || '';
        document.getElementById('p_size').value = p.size || '';
        document.getElementById('p_color').value = p.color || '';
        document.getElementById('p_stock').value = p.stock;
        document.getElementById('p_featured').checked = p.is_featured == 1;
        window.scrollTo(0, 0);
    }
    function resetForm() {
        document.getElementById('edit_id').value = '';
        document.querySelector('.admin-form').reset();
    }
    </script>
</body>
</html>
