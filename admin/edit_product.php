<?php
session_start();
include '../includes/config.php';
include '../includes/functions.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../403.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: manage_products.php");
    exit;
}

//id=5
$product_id = $_GET['id'];

$product_query = "SELECT * FROM products WHERE product_id = ?";
$stmt = mysqli_prepare($conn, $product_query);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$product_result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($product_result) === 0) {
    header("Location: manage_products.php");
    exit;
}

$product = mysqli_fetch_assoc($product_result);

$categories_query = "SELECT * FROM categories WHERE is_active = TRUE";
$categories_result = mysqli_query($conn, $categories_query);

$images_query = "SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC";
$stmt_img = mysqli_prepare($conn, $images_query);
mysqli_stmt_bind_param($stmt_img, "i", $product_id);
mysqli_stmt_execute($stmt_img);
$images_result = mysqli_stmt_get_result($stmt_img);

$update_message = "";

if (isset($_POST['update_product'])) {
    $product_name = $_POST['product_name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $stock_quantity = $_POST['stock_quantity'];
    $platform = $_POST['platform'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $image_name = $product['image'];
    
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $image_name = rand(1000, 9999) . '_' . time() . '_' . $_FILES['product_image']['name'];
        $upload_dir = "../assets/images/products/";
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $target_file = $upload_dir . $image_name;
        
        $check = getimagesize($_FILES['product_image']['tmp_name']);
        if ($check !== false) {
            if (copy($_FILES['product_image']['tmp_name'], $target_file)) {
                if (!empty($product['image']) && $product['image'] !== 'placeholder.jpg') {
                    $old_image_path = $upload_dir . $product['image'];
                    if (file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                }
                
                $update_primary_query = "UPDATE product_images SET image_url = ? WHERE product_id = ? AND is_primary = 1";
                $stmt_primary = mysqli_prepare($conn, $update_primary_query);
                mysqli_stmt_bind_param($stmt_primary, "si", $image_name, $product_id);
                mysqli_stmt_execute($stmt_primary);
            } else {
                $update_message = "Error uploading image file.";
                $image_name = $product['image']; 
            }
        } else {
            $update_message = "File is not a valid image.";
            $image_name = $product['image']; 
        }
    }
    
    $update_query = "UPDATE products SET 
                    product_name = ?, description = ?, price = ?, category_id = ?, 
                    stock_quantity = ?, platform = ?, image = ?, is_active = ?
                    WHERE product_id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, "ssdiissii", $product_name, $description, $price, $category_id, $stock_quantity, $platform, $image_name, $is_active, $product_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $update_message = "Product updated successfully!";
        $product_query = "SELECT * FROM products WHERE product_id = ?";
        $stmt = mysqli_prepare($conn, $product_query);
        mysqli_stmt_bind_param($stmt, "i", $product_id);
        mysqli_stmt_execute($stmt);
        $product_result = mysqli_stmt_get_result($stmt);
        $product = mysqli_fetch_assoc($product_result);
    } else {
        $update_message = "Error updating product!";
    }
}

if (isset($_POST['add_images'])) {
    if (isset($_FILES['additional_images']) && !empty($_FILES['additional_images']['name'][0])) {
        $uploaded_count = 0;
        $image_count = count($_FILES['additional_images']['name']);
        
        $max_sort_query = "SELECT MAX(sort_order) as max_sort FROM product_images WHERE product_id = ?";
        $stmt_max = mysqli_prepare($conn, $max_sort_query);
        mysqli_stmt_bind_param($stmt_max, "i", $product_id);
        mysqli_stmt_execute($stmt_max);
        $max_result = mysqli_stmt_get_result($stmt_max);
        $max_row = mysqli_fetch_assoc($max_result);
        $next_sort = ($max_row['max_sort'] !== null) ? $max_row['max_sort'] + 1 : 1;
        
        for ($i = 0; $i < $image_count; $i++) {
            if ($_FILES['additional_images']['error'][$i] == 0) {
                $image_name = rand(1000, 9999) . '_' . time() . '_' . $_FILES['additional_images']['name'][$i];
                $upload_dir = "../assets/images/products/";
                $target_file = $upload_dir . $image_name;
                
                $check = getimagesize($_FILES['additional_images']['tmp_name'][$i]);
                if ($check !== false) {
                    if (copy($_FILES['additional_images']['tmp_name'][$i], $target_file)) {
                        $alt_text = $product['product_name'] . " - Image " . ($next_sort + $uploaded_count);
                        $is_primary = 0;
                        
                        $check_primary_query = "SELECT COUNT(*) as count FROM product_images WHERE product_id = ? AND is_primary = 1";
                        $stmt_check = mysqli_prepare($conn, $check_primary_query);
                        mysqli_stmt_bind_param($stmt_check, "i", $product_id);
                        mysqli_stmt_execute($stmt_check);
                        $check_result = mysqli_stmt_get_result($stmt_check);
                        $check_row = mysqli_fetch_assoc($check_result);
                        
                        if ($check_row['count'] == 0) {
                            $is_primary = 1;
                            
                            $update_product_query = "UPDATE products SET image = ? WHERE product_id = ?";
                            $stmt_update = mysqli_prepare($conn, $update_product_query);
                            mysqli_stmt_bind_param($stmt_update, "si", $image_name, $product_id);
                            mysqli_stmt_execute($stmt_update);
                        }
                        
                        $insert_image_query = "INSERT INTO product_images (product_id, image_url, alt_text, is_primary, sort_order) VALUES (?, ?, ?, ?, ?)";
                        $stmt_insert = mysqli_prepare($conn, $insert_image_query);
                        $sort_order = $next_sort + $uploaded_count;
                        mysqli_stmt_bind_param($stmt_insert, "issii", $product_id, $image_name, $alt_text, $is_primary, $sort_order);
                        
                        if (mysqli_stmt_execute($stmt_insert)) {
                            $uploaded_count++;
                        }
                    }
                }
            }
        }
        
        if ($uploaded_count > 0) {
            $update_message = $uploaded_count . " additional image(s) uploaded successfully!";
        }
        
        mysqli_data_seek($images_result, 0);
    }
}

if (isset($_POST['delete_image'])) {
    $image_id = $_POST['image_id'];
    
    $get_image_query = "SELECT image_url, is_primary FROM product_images WHERE image_id = ?";
    $stmt_get = mysqli_prepare($conn, $get_image_query);
    mysqli_stmt_bind_param($stmt_get, "i", $image_id);
    mysqli_stmt_execute($stmt_get);
    $image_data = mysqli_stmt_get_result($stmt_get);
    $image_row = mysqli_fetch_assoc($image_data);
    
    $delete_query = "DELETE FROM product_images WHERE image_id = ?";
    $stmt = mysqli_prepare($conn, $delete_query);
    mysqli_stmt_bind_param($stmt, "i", $image_id);
    
    if (mysqli_stmt_execute($stmt)) {
        if ($image_row['image_url'] != 'placeholder.jpg') {
            $old_image_path = "../assets/images/products/" . $image_row['image_url'];
            if (file_exists($old_image_path)) {
                unlink($old_image_path);
            }
        }
        
        if ($image_row['is_primary']) {
            $new_primary_query = "SELECT image_id FROM product_images WHERE product_id = ? ORDER BY sort_order ASC LIMIT 1";
            $stmt_new = mysqli_prepare($conn, $new_primary_query);
            mysqli_stmt_bind_param($stmt_new, "i", $product_id);
            mysqli_stmt_execute($stmt_new);
            $new_result = mysqli_stmt_get_result($stmt_new);
            
            if (mysqli_num_rows($new_result) > 0) {
                $new_primary = mysqli_fetch_assoc($new_result);
                $update_primary_query = "UPDATE product_images SET is_primary = 1 WHERE image_id = ?";
                $stmt_update = mysqli_prepare($conn, $update_primary_query);
                mysqli_stmt_bind_param($stmt_update, "i", $new_primary['image_id']);
                mysqli_stmt_execute($stmt_update);
                
                $get_new_image_query = "SELECT image_url FROM product_images WHERE image_id = ?";
                $stmt_get_new = mysqli_prepare($conn, $get_new_image_query);
                mysqli_stmt_bind_param($stmt_get_new, "i", $new_primary['image_id']);
                mysqli_stmt_execute($stmt_get_new);
                $new_image_result = mysqli_stmt_get_result($stmt_get_new);
                $new_image_row = mysqli_fetch_assoc($new_image_result);
                
                $update_product_query = "UPDATE products SET image = ? WHERE product_id = ?";
                $stmt_product = mysqli_prepare($conn, $update_product_query);
                mysqli_stmt_bind_param($stmt_product, "si", $new_image_row['image_url'], $product_id);
                mysqli_stmt_execute($stmt_product);
            }
        }
        
        $update_message = "Image deleted successfully!";
        mysqli_data_seek($images_result, 0);
    }
}

if (isset($_POST['set_primary'])) {
    $image_id = $_POST['image_id'];
    
    $reset_primary_query = "UPDATE product_images SET is_primary = 0 WHERE product_id = ?";
    $stmt_reset = mysqli_prepare($conn, $reset_primary_query);
    mysqli_stmt_bind_param($stmt_reset, "i", $product_id);
    mysqli_stmt_execute($stmt_reset);
    
    $set_primary_query = "UPDATE product_images SET is_primary = 1 WHERE image_id = ?";
    $stmt_set = mysqli_prepare($conn, $set_primary_query);
    mysqli_stmt_bind_param($stmt_set, "i", $image_id);
    
    if (mysqli_stmt_execute($stmt_set)) {
        $get_image_query = "SELECT image_url FROM product_images WHERE image_id = ?";
        $stmt_get = mysqli_prepare($conn, $get_image_query);
        mysqli_stmt_bind_param($stmt_get, "i", $image_id);
        mysqli_stmt_execute($stmt_get);
        $image_result = mysqli_stmt_get_result($stmt_get);
        $image_row = mysqli_fetch_assoc($image_result);
        
        $update_product_query = "UPDATE products SET image = ? WHERE product_id = ?";
        $stmt_update = mysqli_prepare($conn, $update_product_query);
        mysqli_stmt_bind_param($stmt_update, "si", $image_row['image_url'], $product_id);
        mysqli_stmt_execute($stmt_update);
        
        $update_message = "Primary image set successfully!";
        mysqli_data_seek($images_result, 0);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - GAMEX</title>
    <link href="../assets/bootstrap/css/bootstrap.css" rel="stylesheet">
    <style>
        .thumb-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            margin: 2px;
        }
        .primary-badge {
            background-color: #28a745;
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Edit Product</h2>
            <a href="manage_products.php" class="btn btn-secondary">Back to Products</a>
        </div>
        
        <?php if (!empty($update_message)): ?>
            <div class="alert alert-info"><?php echo $update_message; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Product Name</label>
                                        <input type="text" class="form-control" name="product_name" 
                                               value="<?php echo htmlspecialchars($product['product_name']); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Description</label>
                                        <textarea class="form-control" name="description" rows="4" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Price</label>
                                        <input type="number" step="0.01" class="form-control" name="price" 
                                               value="<?php echo $product['price']; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" name="is_active" id="is_active" 
                                               <?php echo $product['is_active'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_active">Active Product</label>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Primary Image</label>
                                        <div class="mb-2">
                                            <img src="<?php 
                                                if (!empty($product['image'])) {
                                                    echo '../assets/images/products/' . $product['image'];
                                                } else {
                                                    echo 'https://via.placeholder.com/200x150?text=No+Image';
                                                }
                                            ?>" class="img-thumbnail" style="max-height: 150px;" alt="Primary product image">
                                        </div>
                                        <input type="file" class="form-control" name="product_image" accept="image/*">
                                        <div class="form-text">Update primary product image</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Manufacturer</label>
                                        <select class="form-select" name="category_id" required>
                                            <option value="">Select Manufacturer</option>
                                            <?php 
                                            mysqli_data_seek($categories_result, 0);
                                            while ($category = mysqli_fetch_assoc($categories_result)): ?>
                                                <option value="<?php echo $category['category_id']; ?>" 
                                                        <?php echo ($product['category_id'] == $category['category_id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Component Type</label>
                                        <select class="form-select" name="platform" required>
                                            <option value="">Select Component Type</option>
                                            <option value="CPU" <?php echo $product['platform'] == 'CPU' ? 'selected' : ''; ?>>CPU/Processor</option>
                                            <option value="GPU" <?php echo $product['platform'] == 'GPU' ? 'selected' : ''; ?>>GPU/Graphics Card</option>
                                            <option value="RAM" <?php echo $product['platform'] == 'RAM' ? 'selected' : ''; ?>>RAM/Memory</option>
                                            <option value="Motherboard" <?php echo $product['platform'] == 'Motherboard' ? 'selected' : ''; ?>>Motherboard</option>
                                            <option value="Storage" <?php echo $product['platform'] == 'Storage' ? 'selected' : ''; ?>>Storage (SSD/HDD)</option>
                                            <option value="PSU" <?php echo $product['platform'] == 'PSU' ? 'selected' : ''; ?>>Power Supply (PSU)</option>
                                            <option value="Case" <?php echo $product['platform'] == 'Case' ? 'selected' : ''; ?>>PC Case</option>
                                            <option value="Cooling" <?php echo $product['platform'] == 'Cooling' ? 'selected' : ''; ?>>Cooling</option>
                                            <option value="Accessories" <?php echo $product['platform'] == 'Accessories' ? 'selected' : ''; ?>>Accessories</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Stock Quantity</label>
                                        <input type="number" class="form-control" name="stock_quantity" 
                                               value="<?php echo $product['stock_quantity']; ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_product" class="btn btn-primary">Update Product</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5>Additional Images</h5>
                        
                        <form method="POST" enctype="multipart/form-data" class="mb-3">
                            <div class="mb-3">
                                <label class="form-label">Upload Additional Images</label>
                                <input type="file" class="form-control" name="additional_images[]" accept="image/*" multiple>
                                <div class="form-text">Select multiple images</div>
                            </div>
                            <button type="submit" name="add_images" class="btn btn-success btn-sm">Upload Images</button>
                        </form>
                        
                        <div class="mt-3">
                            <h6>Current Images</h6>
                            <?php if (mysqli_num_rows($images_result) > 0): ?>
                                <div class="row">
                                    <?php while ($image = mysqli_fetch_assoc($images_result)): ?>
                                        <div class="col-4 mb-2">
                                            <div class="position-relative">
                                                <img src="../assets/images/products/<?php echo $image['image_url']; ?>" 
                                                     class="thumb-img" 
                                                     alt="<?php echo htmlspecialchars($image['alt_text']); ?>">
                                                <?php if ($image['is_primary']): ?>
                                                    <span class="primary-badge">Primary</span>
                                                <?php endif; ?>
                                                <div class="mt-1">
                                                    <?php if (!$image['is_primary']): ?>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="image_id" value="<?php echo $image['image_id']; ?>">
                                                            <button type="submit" name="set_primary" class="btn btn-sm btn-outline-success">Set Primary</button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this image?');">
                                                        <input type="hidden" name="image_id" value="<?php echo $image['image_id']; ?>">
                                                        <button type="submit" name="delete_image" class="btn btn-sm btn-danger">Delete</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No additional images</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>