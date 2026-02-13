<?php
session_start();
include 'includes/config.php';
include 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    
    $stock_query = "SELECT stock_quantity FROM products WHERE product_id = ?";
    $stmt = mysqli_prepare($conn, $stock_query);
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $stock_result = mysqli_stmt_get_result($stmt);
    $stock_data = mysqli_fetch_assoc($stock_result);
    $available_stock = $stock_data['stock_quantity'];
    
    $cart_quantity_query = "SELECT quantity FROM shopping_cart WHERE user_id = ? AND product_id = ?";
    $stmt = mysqli_prepare($conn, $cart_quantity_query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
    mysqli_stmt_execute($stmt);
    $cart_result = mysqli_stmt_get_result($stmt);
    $current_cart_quantity = 0;
    
    if (mysqli_num_rows($cart_result) > 0) {
        $cart_data = mysqli_fetch_assoc($cart_result);
        $current_cart_quantity = $cart_data['quantity'];
    }
    
    $new_total_quantity = $current_cart_quantity + $quantity;
    
    if ($new_total_quantity > $available_stock) {
        $_SESSION['cart_error'] = "Cannot add item. Only " . $available_stock . " items available in stock.";
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit;
    }
    
    if ($current_cart_quantity > 0) {
        $update_query = "UPDATE shopping_cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "iii", $quantity, $user_id, $product_id);
    } else {
        $insert_query = "INSERT INTO shopping_cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($stmt, "iii", $user_id, $product_id, $quantity);
    }
    mysqli_stmt_execute($stmt);
}

if (isset($_GET['remove'])) {
    $remove_query = "DELETE FROM shopping_cart WHERE user_id = ? AND product_id = ?";
    $stmt = mysqli_prepare($conn, $remove_query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $_GET['remove']);
    mysqli_stmt_execute($stmt);
}

if (isset($_POST['update_quantity'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    
    $stock_query = "SELECT stock_quantity FROM products WHERE product_id = ?";
    $stmt = mysqli_prepare($conn, $stock_query);
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $stock_result = mysqli_stmt_get_result($stmt);
    $stock_data = mysqli_fetch_assoc($stock_result);
    $available_stock = $stock_data['stock_quantity'];
    
    if ($quantity > $available_stock) {
        $_SESSION['cart_error'] = "Cannot update quantity. Only " . $available_stock . " items available in stock.";
        header("Location: cart.php");
        exit;
    }
    
    if ($quantity <= 0) {
        $delete_query = "DELETE FROM shopping_cart WHERE user_id = ? AND product_id = ?";
        $stmt = mysqli_prepare($conn, $delete_query);
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
        mysqli_stmt_execute($stmt);
    } else {
        $update_query = "UPDATE shopping_cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "iii", $quantity, $user_id, $product_id);
        mysqli_stmt_execute($stmt);
    }
    header("Location: cart.php");
    exit;
}

$cart_query = "SELECT p.product_id, p.product_name, p.price, p.image AS image_url, p.stock_quantity, c.quantity 
               FROM shopping_cart c 
               JOIN products p ON c.product_id = p.product_id 
               WHERE c.user_id = ?";
$stmt = mysqli_prepare($conn, $cart_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$cart_items_result = mysqli_stmt_get_result($stmt);

$cart_items = [];
$total = 0;
while ($item = mysqli_fetch_assoc($cart_items_result)) {
    $item_total = $item['price'] * $item['quantity'];
    $total += $item_total;
    $cart_items[] = $item;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart - Gamex</title>
    <link href="assets/bootstrap/css/bootstrap.css" rel="stylesheet">
    <link href="assets/bootstrap/icons/bootstrap-icons.css" rel="stylesheet">
    <script>
        function updateQuantity(productId, quantityElement) {
            var quantity = quantityElement.value;
            if (quantity < 0) quantity = 0;
            
            var form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            var input1 = document.createElement('input');
            input1.type = 'hidden';
            input1.name = 'product_id';
            input1.value = productId;
            
            var input2 = document.createElement('input');
            input2.type = 'hidden';
            input2.name = 'quantity';
            input2.value = quantity;
            
            var input3 = document.createElement('input');
            input3.type = 'hidden';
            input3.name = 'update_quantity';
            input3.value = '1';
            
            form.appendChild(input1);
            form.appendChild(input2);
            form.appendChild(input3);
            document.body.appendChild(form);
            form.submit();
        }
        
        function updateItemTotal(productId, price) {
            var quantity = document.getElementById('quantity_' + productId).value;
            var maxQuantity = document.getElementById('max_quantity_' + productId).value;
            
            if (quantity > maxQuantity) {
                alert("Cannot exceed available stock of " + maxQuantity + " items.");
                document.getElementById('quantity_' + productId).value = maxQuantity;
                quantity = maxQuantity;
            }
            
            var itemTotal = price * quantity;
            document.getElementById('item_total_' + productId).textContent = '$' + itemTotal.toFixed(2);
            calculateTotal();
        }
        
        function validateQuantity(productId, currentValue) {
            var maxQuantity = document.getElementById('max_quantity_' + productId).value;
            var quantityInput = document.getElementById('quantity_' + productId);
            
            if (currentValue > maxQuantity) {
                alert("Cannot exceed available stock of " + maxQuantity + " items.");
                quantityInput.value = maxQuantity;
            } else if (currentValue < 1) {
                quantityInput.value = 1;
            }
        }
        
        function calculateTotal() {
            var total = 0;
            var itemTotals = document.querySelectorAll('[id^="item_total_"]');
            itemTotals.forEach(function(element) {
                var value = parseFloat(element.textContent.replace('$', ''));
                total += value;
            });
            document.getElementById('cart_total').textContent = '$' + total.toFixed(2);
            document.getElementById('cart_total_final').textContent = '$' + total.toFixed(2);
        }
        
        function updateCart() {
            var inputs = document.querySelectorAll('[id^="quantity_"]');
            inputs.forEach(function(input) {
                var productId = input.id.replace('quantity_', '');
                var maxQuantity = document.getElementById('max_quantity_' + productId).value;
                var currentValue = input.value;
                
                if (currentValue > maxQuantity) {
                    alert("Cannot exceed available stock of " + maxQuantity + " items for product ID: " + productId);
                    input.value = maxQuantity;
                } else if (currentValue < 1) {
                    input.value = 1;
                }
                
                updateQuantity(productId, input);
            });
        }
    </script>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <h2 class="text-light mb-4">Your Shopping Cart</h2>
        
        <?php if (isset($_SESSION['cart_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['cart_error']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['cart_error']); ?>
        <?php endif; ?>
        
        <?php if (count($cart_items) > 0): ?>
            <div class="row">
                <div class="col-lg-8">
                    <div class="card bg-dark text-light shadow-lg mb-4">
                        <div class="card-body">
                            <?php foreach ($cart_items as $item): 
                                $item_total = $item['price'] * $item['quantity'];
                                $available_stock = $item['stock_quantity'];
                                $is_out_of_stock = $available_stock == 0;
                                $is_low_stock = $available_stock < 5 && $available_stock > 0;
                            ?>
                                <div class="row align-items-center mb-4 pb-3 border-bottom border-danger">
                                    <div class="col-md-2">
                                        <img src="<?php echo $item['image_url']; ?>" class="img-fluid rounded-3" alt="<?php echo $item['product_name']; ?>" style="height: 100px; object-fit: contain;">
                                    </div>
                                    <div class="col-md-4">
                                        <h5 class="mb-1"><?php echo $item['product_name']; ?></h5>
                                        <p class="text-danger fw-bold mb-0">$<?php echo $item['price']; ?></p>
                                        <div class="mt-2">
                                            <?php if ($is_out_of_stock): ?>
                                                <span class="badge bg-danger">Out of Stock</span>
                                            <?php elseif ($is_low_stock): ?>
                                                <span class="badge bg-warning">Only <?php echo $available_stock; ?> left</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">In Stock</span>
                                            <?php endif; ?>
                                            <small class="text-light d-block mt-1">Available: <?php echo $available_stock; ?> units</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="input-group">
                                            <button class="btn btn-outline-danger" type="button" 
                                                    onclick="document.getElementById('quantity_<?php echo $item['product_id']; ?>').value--; validateQuantity(<?php echo $item['product_id']; ?>, document.getElementById('quantity_<?php echo $item['product_id']; ?>').value); updateItemTotal(<?php echo $item['product_id']; ?>, <?php echo $item['price']; ?>);"
                                                    <?php echo $is_out_of_stock ? 'disabled' : ''; ?>>
                                                -
                                            </button>
                                            <input type="number" 
                                                   id="quantity_<?php echo $item['product_id']; ?>" 
                                                   class="form-control bg-dark text-light text-center border-danger" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="1" 
                                                   max="<?php echo $available_stock; ?>"
                                                   onchange="validateQuantity(<?php echo $item['product_id']; ?>, this.value); updateItemTotal(<?php echo $item['product_id']; ?>, <?php echo $item['price']; ?>);"
                                                   <?php echo $is_out_of_stock ? 'disabled' : ''; ?>>
                                            <input type="hidden" 
                                                   id="max_quantity_<?php echo $item['product_id']; ?>" 
                                                   value="<?php echo $available_stock; ?>">
                                            <button class="btn btn-outline-danger" type="button" 
                                                    onclick="document.getElementById('quantity_<?php echo $item['product_id']; ?>').value++; validateQuantity(<?php echo $item['product_id']; ?>, document.getElementById('quantity_<?php echo $item['product_id']; ?>').value); updateItemTotal(<?php echo $item['product_id']; ?>, <?php echo $item['price']; ?>);"
                                                    <?php echo $is_out_of_stock ? 'disabled' : ''; ?>>
                                                +
                                            </button>
                                        </div>
                                        <?php if ($item['quantity'] > $available_stock): ?>
                                            <small class="text-danger d-block mt-1">⚠️ Quantity exceeds available stock</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <h5 class="mb-0 text-danger" id="item_total_<?php echo $item['product_id']; ?>">$<?php echo number_format($item_total, 2); ?></h5>
                                    </div>
                                    <div class="col-md-1 text-end">
                                        <a href="cart.php?remove=<?php echo $item['product_id']; ?>" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card bg-dark text-light shadow-lg border-danger">
                        <div class="card-body">
                            <h4 class="card-title mb-4">Order Summary</h4>
                            <div class="d-flex justify-content-between mb-3">
                                <span>Subtotal</span>
                                <span id="cart_total">$<?php echo number_format($total, 2); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span>Shipping</span>
                                <span class="text-success">Free</span>
                            </div>
                            <div class="d-flex justify-content-between mb-4 border-top border-danger pt-3">
                                <h5>Total</h5>
                                <h5 id="cart_total_final">$<?php echo number_format($total, 2); ?></h5>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-danger btn-lg" onclick="updateCart()">
                                    <i class="bi bi-arrow-clockwise me-2"></i>Update Cart
                                </button>
                                <?php
                                $can_checkout = true;
                                foreach ($cart_items as $item) {
                                    if ($item['quantity'] > $item['stock_quantity'] || $item['stock_quantity'] == 0) {
                                        $can_checkout = false;
                                        break;
                                    }
                                }
                                ?>
                                <?php if ($can_checkout): ?>
                                    <a href="checkout.php" class="btn btn-success btn-lg">
                                        <i class="bi bi-lock-fill me-2"></i>Proceed to Checkout
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-success btn-lg" disabled title="Cannot checkout. Some items exceed available stock or are out of stock.">
                                        <i class="bi bi-lock-fill me-2"></i>Proceed to Checkout
                                    </button>
                                    <small class="text-warning text-center">⚠️ Adjust quantities to match available stock</small>
                                <?php endif; ?>
                                <a href="products.php" class="btn btn-outline-light">
                                    <i class="bi bi-arrow-left me-2"></i>Continue Shopping
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card bg-dark text-light shadow-lg border-danger mt-4">
                        <div class="card-body">
                            <h5 class="card-title mb-3"><i class="bi bi-shield-check text-success me-2"></i>Secure Checkout</h5>
                            <p class="small mb-0">Your payment information is encrypted and secure.</p>
                        </div>
                    </div>
                    
                    <div class="card bg-dark text-light shadow-lg border-warning mt-4">
                        <div class="card-body">
                            <h5 class="card-title mb-3"><i class="bi bi-exclamation-triangle text-warning me-2"></i>Stock Information</h5>
                            <p class="small mb-0">Cart quantities cannot exceed available stock. Please adjust quantities if needed.</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="card bg-dark text-light shadow-lg border-danger">
                <div class="card-body text-center py-5">
                    <i class="bi bi-cart-x display-1 text-danger mb-4"></i>
                    <h3 class="mb-3">Your cart is empty</h3>
                    <p class="text-light mb-4">Add some amazing products to get started!</p>
                    <a href="products.php" class="btn btn-danger btn-lg">
                        <i class="bi bi-controller me-2"></i>Browse Products
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        calculateTotal();
        
        document.addEventListener('DOMContentLoaded', function() {
            var inputs = document.querySelectorAll('[id^="quantity_"]');
            inputs.forEach(function(input) {
                var productId = input.id.replace('quantity_', '');
                var maxQuantity = document.getElementById('max_quantity_' + productId).value;
                var currentValue = input.value;
                
                if (currentValue > maxQuantity) {
                    input.value = maxQuantity;
                    updateItemTotal(productId, parseFloat(input.dataset.price || 0));
                }
            });
            calculateTotal();
        });
    </script>
</body>
</html>