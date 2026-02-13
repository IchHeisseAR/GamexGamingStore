<?php
session_start();
include 'includes/config.php';
include 'includes/functions.php';


if (!isset($_GET['id'])) {
    header("Location: products.php");
    exit;
}

$product_id = $_GET['id'];

$product_query = "SELECT p.*, c.category_name 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.category_id 
                  WHERE p.product_id = ? AND p.is_active = TRUE";
                  
$stmt = mysqli_prepare($conn, $product_query);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$product_result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($product_result) === 0) {
    header("Location: products.php");
    exit;
}

$product = mysqli_fetch_assoc($product_result);

$images_query = "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC";
$stmt = mysqli_prepare($conn, $images_query);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$images_result = mysqli_stmt_get_result($stmt);

$has_product_images = mysqli_num_rows($images_result) > 0;

$secondary_images_query = "SELECT * FROM product_images WHERE product_id = ? AND is_primary = 0 ORDER BY sort_order ASC";
$stmt_secondary = mysqli_prepare($conn, $secondary_images_query);
mysqli_stmt_bind_param($stmt_secondary, "i", $product_id);
mysqli_stmt_execute($stmt_secondary);
$secondary_images_result = mysqli_stmt_get_result($stmt_secondary);
$has_secondary_images = mysqli_num_rows($secondary_images_result) > 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['product_name']); ?> - Gamex</title>
    <link href="assets/bootstrap/css/bootstrap.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="products.php" style="text-decoration:none;">Products</a></li>
                <li class="breadcrumb-item active text-light"><?php echo htmlspecialchars($product['product_name']); ?></li>
            </ol>
        </nav>
        
        <div class="row">
            <div class="col-md-6">
                <?php if ($has_product_images): ?>
                    <div id="productCarousel" class="carousel slide" data-bs-ride="carousel">
                        <div class="carousel-inner">
                            <?php 
                            $first = true;
                            while ($image = mysqli_fetch_assoc($images_result)): 
                                $image_src = $image['image_url'];
                                if (strpos($image['image_url'], 'http') !== 0 && strpos($image['image_url'], '//') !== 0) {
                                    $image_src = 'assets/images/products/' . $image['image_url'];
                                }
                            ?>
                                <div class="carousel-item <?php echo $first ? 'active' : ''; ?>">
                                    <img src="<?php echo $image_src; ?>" 
                                         class="d-block w-100 rounded" 
                                         alt="<?php echo htmlspecialchars($image['alt_text'] ?? $product['product_name']); ?>"
                                         style="max-height: 400px; object-fit: contain;">
                                </div>
                            <?php 
                                $first = false;
                            endwhile; 
                            ?>
                        </div>
                        <?php if (mysqli_num_rows($images_result) > 1): ?>
                            <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php elseif (!empty($product['image'])): ?>
                    <img src="assets/images/products/<?php echo $product['image']; ?>" 
                         class="img-fluid rounded" 
                         alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                         style="max-height: 400px; object-fit: contain;">
                <?php else: ?>
                    <img src="https://via.placeholder.com/500x400?text=No+Image+Available" 
                         class="img-fluid rounded" 
                         alt="No image available">
                <?php endif; ?>
                
                <?php if ($has_product_images && mysqli_num_rows($images_result) > 1): ?>
                    <?php 
                    mysqli_data_seek($images_result, 0);
                    ?>
                    <div class="row mt-3">
                        <?php 
                        $thumb_index = 0;
                        while ($image = mysqli_fetch_assoc($images_result)): 
                            $thumb_src = $image['image_url'];
                            if (strpos($image['image_url'], 'http') !== 0 && strpos($image['image_url'], '//') !== 0) {
                                $thumb_src = 'assets/images/products/' . $image['image_url'];
                            }
                        ?>
                            <div class="col-3">
                                <img src="<?php echo $thumb_src; ?>" 
                                     class="img-thumbnail cursor-pointer" 
                                     alt="<?php echo htmlspecialchars($image['alt_text'] ?? $product['product_name']); ?>"
                                     style="height: 80px; object-fit: cover; cursor: pointer;"
                                     onclick="showImage(<?php echo $thumb_index; ?>)">
                            </div>
                        <?php 
                            $thumb_index++;
                        endwhile; 
                        ?>
                    </div>
                    
                    <script>
                        function showImage(index) {
                            const carousel = new bootstrap.Carousel(document.getElementById('productCarousel'));
                            carousel.to(index);
                        }
                    </script>
                <?php endif; ?>
                
                <?php if ($has_secondary_images && mysqli_num_rows($secondary_images_result) > 1): ?>
                    <div class="mt-4">
                        <h5 class="text-light">More Images</h5>
                        <div id="secondaryCarousel" class="carousel slide" data-bs-ride="carousel">
                            <div class="carousel-inner">
                                <?php 
                                $secondary_first = true;
                                mysqli_data_seek($secondary_images_result, 0);
                                while ($secondary_image = mysqli_fetch_assoc($secondary_images_result)): 
                                    $secondary_src = $secondary_image['image_url'];
                                    if (strpos($secondary_image['image_url'], 'http') !== 0 && strpos($secondary_image['image_url'], '//') !== 0) {
                                        $secondary_src = 'assets/images/products/' . $secondary_image['image_url'];
                                    }
                                ?>
                                    <div class="carousel-item <?php echo $secondary_first ? 'active' : ''; ?>">
                                        <img src="<?php echo $secondary_src; ?>" 
                                             class="d-block w-100 rounded" 
                                             alt="<?php echo htmlspecialchars($secondary_image['alt_text'] ?? $product['product_name']); ?>"
                                             style="max-height: 300px; object-fit: contain;">
                                    </div>
                                <?php 
                                    $secondary_first = false;
                                endwhile; 
                                ?>
                            </div>
                            <button class="carousel-control-prev" type="button" data-bs-target="#secondaryCarousel" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#secondaryCarousel" data-bs-slide="next">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="col-md-6">
                <h1 class="text-light"><?php echo htmlspecialchars($product['product_name']); ?></h1>
                <p class="text-light">Manufacturer: <?php echo htmlspecialchars($product['category_name']); ?></p>
                <p class="text-light">Platform: <?php echo $product['platform']; ?></p>
                
                <div class="mb-3">
                    <h3 class="text-primary">$<?php echo number_format($product['price'], 2); ?></h3>
                </div>
                
                <div class="mb-4">
                    <p class="text-light"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                </div>
                
                <div class="mb-4">
                    <p class="text-light"><strong>Stock:</strong> 
                        <?php if ($product['stock_quantity'] > 0): ?>
                            <span class="text-success">In Stock (<?php echo $product['stock_quantity']; ?> available)</span>
                        <?php else: ?>
                            <span class="text-danger">Out of Stock</span>
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <form method="POST" action="cart.php" class="d-flex gap-2">
                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                        <div class="flex-grow-1">
                            <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>" 
                                   class="form-control" <?php echo $product['stock_quantity'] == 0 ? 'disabled' : ''; ?>>
                        </div>
                        <button type="submit" name="add_to_cart" class="btn btn-success btn-lg" 
                                <?php echo $product['stock_quantity'] == 0 ? 'disabled' : ''; ?>>
                            <?php echo $product['stock_quantity'] == 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                        </button>
                    </form>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary btn-lg">Login to Purchase</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="assets/bootstrap/js/bootstrap.js"></script>
</body>
</html>