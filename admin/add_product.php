<?php
session_start();
include '../includes/config.php';
include '../includes/functions.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../403.php");
    exit;
}

$categories_query = "SELECT * FROM categories WHERE is_active = TRUE";
$categories_result = mysqli_query($conn, $categories_query);

$add_message = "";
$added_product_id = 0;

if (isset($_POST['add_product'])) {
    $product_name = $_POST['product_name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $stock_quantity = $_POST['stock_quantity'];
    $platform = $_POST['platform'];
    
    $main_image_name = "";
    
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $main_image_name = uploadProductImage($_FILES['product_image']);
    }
    
    if (empty($main_image_name)) {
        $main_image_name = "placeholder.jpg";
    }
    
    $insert_query = "INSERT INTO products (product_name, description, price, category_id, stock_quantity, platform, image) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($stmt, "ssdiiss", $product_name, $description, $price, $category_id, $stock_quantity, $platform, $main_image_name);
    
    if (mysqli_stmt_execute($stmt)) {
        $added_product_id = mysqli_insert_id($conn);
        
        $image_uploads_success = true;
        
        $main_image_primary = true;
        
        if (isset($_FILES['additional_images']) && !empty($_FILES['additional_images']['name'][0])) {
            $image_count = count($_FILES['additional_images']['name']);
            
            for ($i = 0; $i < $image_count; $i++) {
                if ($_FILES['additional_images']['error'][$i] == 0) {
                    $image_file = [
                        'name' => $_FILES['additional_images']['name'][$i],
                        'type' => $_FILES['additional_images']['type'][$i],
                        'tmp_name' => $_FILES['additional_images']['tmp_name'][$i],
                        'error' => $_FILES['additional_images']['error'][$i],
                        'size' => $_FILES['additional_images']['size'][$i]
                    ];
                    
                    $uploaded_image = uploadProductImage($image_file);
                    
                    if ($uploaded_image) {
                        $is_primary = ($main_image_name == "placeholder.jpg" && $i == 0) ? 1 : 0;
                        
                        $image_query = "INSERT INTO product_images (product_id, image_url, alt_text, is_primary, sort_order) 
                                       VALUES (?, ?, ?, ?, ?)";
                        $stmt_img = mysqli_prepare($conn, $image_query);
                        $alt_text = $product_name . " - Image " . ($i + 1);
                        $sort_order = $i;
                        
                        mysqli_stmt_bind_param($stmt_img, "issii", $added_product_id, $uploaded_image, $alt_text, $is_primary, $sort_order);
                        
                        if (!mysqli_stmt_execute($stmt_img)) {
                            $image_uploads_success = false;
                        }
                        
                        mysqli_stmt_close($stmt_img);
                        
                        if ($is_primary && $main_image_name == "placeholder.jpg") {
                            $update_query = "UPDATE products SET image = ? WHERE product_id = ?";
                            $stmt_update = mysqli_prepare($conn, $update_query);
                            mysqli_stmt_bind_param($stmt_update, "si", $uploaded_image, $added_product_id);
                            mysqli_stmt_execute($stmt_update);
                            mysqli_stmt_close($stmt_update);
                        }
                    } else {
                        $image_uploads_success = false;
                    }
                }
            }
        }
        
        if ($main_image_name != "placeholder.jpg") {
            $main_image_query = "INSERT INTO product_images (product_id, image_url, alt_text, is_primary, sort_order) 
                                VALUES (?, ?, ?, 1, 0)";
            $stmt_main = mysqli_prepare($conn, $main_image_query);
            $main_alt_text = $product_name . " - Main Image";
            mysqli_stmt_bind_param($stmt_main, "iss", $added_product_id, $main_image_name, $main_alt_text);
            mysqli_stmt_execute($stmt_main);
            mysqli_stmt_close($stmt_main);
        }
        
        if ($image_uploads_success) {
            $add_message = "Product and images added successfully! Product ID: " . $added_product_id;
        } else {
            $add_message = "Product added, but some images failed to upload! Product ID: " . $added_product_id;
        }
    } else {
        $add_message = "Error adding product!";
    }
}

// Function to upload product image
function uploadProductImage($file) {
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if ($file['error'] != 0) {
        return false;
    }
    
    if (!in_array($file['type'], $allowed_types)) {
        return false;
    }
    
    if ($file['size'] > $max_size) {
        return false;
    }
    
    $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_filename = uniqid('product_', true) . '_' . time() . '.' . $file_ext;
    $upload_dir = "../assets/images/products/";
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $target_path = $upload_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return $new_filename;
    }
    
    return false;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Gamex</title>
    <link href="../assets/bootstrap/css/bootstrap.css" rel="stylesheet">
    <style>
        .image-preview {
            width: 100px;
            height: 100px;
            object-fit: cover;
            margin: 5px;
            border: 2px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .image-preview-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        
        .remove-image {
            position: absolute;
            top: 0;
            right: 0;
            background: rgba(255, 0, 0, 0.7);
            color: white;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            cursor: pointer;
            font-size: 12px;
            line-height: 20px;
            text-align: center;
        }
        
        .image-item {
            position: relative;
            display: inline-block;
            margin: 5px;
        }
    </style>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Add New Product</h2>
            <a href="manage_products.php" class="btn btn-secondary">Back to Products</a>
        </div>

        <?php if (!empty($add_message)): ?>
            <div class="alert alert-info"><?php echo $add_message; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="addProductForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Product Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="product_name" required maxlength="255">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Description <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="description" rows="4" required></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Price <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" class="form-control" name="price" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Manufacturer <span class="text-danger">*</span></label>
                                <select class="form-select" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                                        <option value="<?php echo $category['category_id']; ?>">
                                            <?php echo htmlspecialchars($category['category_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Component Type <span class="text-danger">*</span></label>
                                <select class="form-select" name="platform" required>
                                    <option value="">Select Component Type</option>
                                    <option value="CPU">CPU/Processor</option>
                                    <option value="GPU">GPU/Graphics Card</option>
                                    <option value="RAM">RAM/Memory</option>
                                    <option value="Motherboard">Motherboard</option>
                                    <option value="Storage">Storage (SSD/HDD)</option>
                                    <option value="PSU">Power Supply (PSU)</option>
                                    <option value="Case">PC Case</option>
                                    <option value="Cooling">Cooling</option>
                                    <option value="Accessories">Accessories</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Stock Quantity <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="stock_quantity" min="0" value="0" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Main Product Image</label>
                                <input type="file" class="form-control" name="product_image" accept="image/*" id="mainImageInput">
                                <div class="form-text">This will be the primary/featured image for the product (Max 5MB)</div>
                                <div id="mainImagePreview" class="mt-2"></div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Additional Images (Optional)</label>
                                <input type="file" class="form-control" name="additional_images[]" accept="image/*" multiple id="additionalImagesInput">
                                <div class="form-text">Upload additional product images (Max 10 images, 5MB each)</div>
                                <div id="additionalImagesPreview" class="image-preview-container mt-2"></div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="add_product" class="btn btn-success">Add Product</button>
                </form>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    
    <script>
        document.getElementById('mainImageInput').addEventListener('change', function(e) {
            const preview = document.getElementById('mainImagePreview');
            preview.innerHTML = '';
            
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'image-preview';
                    img.style.maxWidth = '200px';
                    img.style.maxHeight = '200px';
                    preview.appendChild(img);
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
        
        document.getElementById('additionalImagesInput').addEventListener('change', function(e) {
            const preview = document.getElementById('additionalImagesPreview');
            preview.innerHTML = '';
            
            const files = this.files;
            if (files) {
                for (let i = 0; i < files.length; i++) {
                    if (i >= 10) break; // Limit to 10 images
                    
                    const reader = new FileReader();
                    const file = files[i];
                    
                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = 'image-item';
                        
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'image-preview';
                        
                        const removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.className = 'remove-image';
                        removeBtn.innerHTML = '×';
                        removeBtn.onclick = function() {
                            removeImageFromPreview(div, file.name);
                        };
                        
                        div.appendChild(img);
                        div.appendChild(removeBtn);
                        preview.appendChild(div);
                    }
                    reader.readAsDataURL(file);
                }
            }
        });
        
        function removeImageFromPreview(element, fileName) {
            element.remove();
            
            const input = document.getElementById('additionalImagesInput');
            const dt = new DataTransfer();
            const files = input.files;
            
            for (let i = 0; i < files.length; i++) {
                if (files[i].name !== fileName) {
                    dt.items.add(files[i]);
                }
            }
            
            input.files = dt.files;
        }
        
        document.getElementById('addProductForm').addEventListener('submit', function(e) {
            const mainImage = document.getElementById('mainImageInput').files[0];
            const additionalImages = document.getElementById('additionalImagesInput').files;
            
            if (!mainImage && additionalImages.length === 0) {
                if (!confirm('No images selected. A placeholder image will be used. Continue?')) {
                    e.preventDefault();
                }
            }
            
            const maxSize = 5 * 1024 * 1024; // 5MB
            
            if (mainImage && mainImage.size > maxSize) {
                alert('Main image is too large (max 5MB)');
                e.preventDefault();
                return;
            }
            
            for (let i = 0; i < additionalImages.length; i++) {
                if (additionalImages[i].size > maxSize) {
                    alert(`Image "${additionalImages[i].name}" is too large (max 5MB)`);
                    e.preventDefault();
                    return;
                }
            }
            
            if (additionalImages.length > 10) {
                alert('Maximum 10 additional images allowed');
                e.preventDefault();
                return;
            }
        });
    </script>
</body>

</html>