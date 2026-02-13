<?php
session_start();
include 'includes/config.php';
include 'includes/functions.php';

$category_filter = $_GET['category'] ?? '';
$search_query = $_GET['search'] ?? '';

$products_query = "SELECT p.*, c.category_name 
                   FROM products p
                   LEFT JOIN categories c ON p.category_id = c.category_id 
                   WHERE p.is_active = TRUE";

if (isset($category_filter)) {
    $products_query .= " AND p.category_id = ?";
}

if (!empty($search_query)) {
    $products_query .= " AND p.product_name LIKE ?";
}

$products_query .= " ORDER BY p.created_at DESC";

$stmt = mysqli_prepare($conn, $products_query);

if (!empty($category_filter) && !empty($search_query)) {
    $search_param = "%$search_query%";
    mysqli_stmt_bind_param($stmt, "is", $category_filter, $search_param);
} elseif (!empty($category_filter)) {
    mysqli_stmt_bind_param($stmt, "i", $category_filter);
} elseif (!empty($search_query)) {
    $search_param = "%$search_query%";
    mysqli_stmt_bind_param($stmt, "s", $search_param);
}

mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);

$categories_query = "SELECT * FROM categories WHERE is_active = TRUE";
$categories_result = mysqli_query($conn, $categories_query);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Gamex</title>
    <link href="assets/bootstrap/css/bootstrap.css" rel="stylesheet">

</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <h2>Browse Products</h2>

        <div class="row mb-4">
            <div class="col-md-8">
                <form method="GET" class="d-flex">
                    <input type="text" name="search" class="form-control me-2" placeholder="Search products..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <select name="category" class="form-select me-2">
                        <option value="">All Categories</option>
                        <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                            <option value="<?php echo $category['category_id']; ?>"
                                <?php echo ($category_filter == $category['category_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                </form>
            </div>
        </div>

        <div class="row">
            <?php if (mysqli_num_rows($products) > 0): ?>
                <?php while ($product = mysqli_fetch_assoc($products)): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <img src="<?php
                                        if (!empty($product['image'])) {
                                            echo 'assets/images/products/' . $product['image'];
                                        } else {
                                            echo 'https://via.placeholder.com/300x200?text=No+Image';
                                        }
                                        ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                                style="height: 200px; object-fit: cover;">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['product_name']); ?></h5>
                                <p class="card-text flex-grow-1"><?php echo substr($product['description'], 0, 100); ?>...</p>
                                <p class="card-text">
                                    <small class="text-muted">Manufacturer  : <?php echo htmlspecialchars($product['category_name']); ?></small><br>
                                    <small class="text-muted">Platform: <?php echo $product['platform']; ?></small>
                                </p>
                                <div class="mt-auto">
                                    <h5 class="text-primary">$<?php echo number_format($product['price'], 2); ?></h5>
                                    <div class="d-grid gap-2">
                                        <a href="product_detail.php?id=<?php echo $product['product_id']; ?>" class="btn btn-outline-primary">View Details</a>
                                        <?php if (isset($_SESSION['user_id'])): ?>
                                            <form method="POST" action="cart.php" class="d-inline">
                                                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                                <button type="submit" name="add_to_cart" class="btn btn-success w-100">Add to Cart</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        No products found. Try different search terms or categories.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>

</html>