<header class="site-header">
    <div class="container">
        <div class="header-inner">
            <a href="index.php" class="logo">
                <span class="logo-icon">👗</span>
                <span class="logo-text"><?php echo SITE_NAME; ?></span>
            </a>
            
            <nav class="main-nav">
                <a href="index.php">Home</a>
                <?php
                $nav_cats = $conn->query("SELECT * FROM categories ORDER BY name LIMIT 5")->fetchAll();
                foreach ($nav_cats as $cat):
                ?>
                <a href="index.php?category=<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></a>
                <?php endforeach; ?>
                <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                <a href="admin.php" class="admin-link">⚙️ Admin</a>
                <?php endif; ?>
            </nav>

            <div class="header-actions">
                <form action="index.php" method="GET" class="search-form">
                    <input type="text" name="search" placeholder="Search clothes..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                    <button type="submit">🔍</button>
                </form>
                <a href="cart.php" class="cart-link">
                    🛒 <span class="cart-count"><?php echo getCartCount(); ?></span>
                </a>
                <?php if (getCurrentUser()): ?>
                    <span class="user-greeting">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="btn btn-small">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-small">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>
