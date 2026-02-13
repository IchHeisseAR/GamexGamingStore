<?php
session_start();
include 'includes/config.php';
include 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$user_query = "SELECT 
                    u.*, 
                    c.country_name,
                    ci.city_name
                FROM users u
                LEFT JOIN countries c ON u.country_id = c.country_id
                LEFT JOIN cities ci ON u.city_id = ci.city_id
                WHERE u.user_id = ?";
$stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($user_result);

$birth_date = new DateTime($user['date_of_birth']);
$today = new DateTime();
$age = $today->diff($birth_date)->y;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Gamex</title>
    <link href="assets/bootstrap/css/bootstrap.css" rel="stylesheet">
    <style>
        .profile-info {
            margin-bottom: 1rem;
        }
        .profile-info strong {
            display: inline-block;
            width: 140px;
            color: #666;
        }
        .badge-country {
            background-color: #17a2b8;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.875rem;
        }
        .badge-city {
            background-color: #6c757d;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.875rem;
        }
        .empty-field {
            color: #999;
            font-style: italic;
        }
        .location-icon {
            color: #17a2b8;
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <h2>My Profile</h2>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Personal Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="profile-info">
                            <strong>Name:</strong> 
                            <?php echo htmlspecialchars($user['first_name']) . ' ' . htmlspecialchars($user['last_name']); ?>
                        </div>
                        
                        <div class="profile-info">
                            <strong>Email:</strong> 
                            <span class="text-primary"><?php echo htmlspecialchars($user['email']); ?></span>
                        </div>
                        
                        <div class="profile-info">
                            <strong>Date of Birth:</strong> 
                            <?php echo date('F j, Y', strtotime($user['date_of_birth'])); ?>
                        </div>
                        
                        <div class="profile-info">
                            <strong>Age:</strong> 
                            <span class="badge bg-info"><?php echo $age; ?> years old</span>
                        </div>
                        
                        <div class="profile-info">
                            <strong>Country:</strong> 
                            <?php if (!empty($user['country_name'])): ?>
                                <span class="badge-country">
                                    <i class="fas fa-globe location-icon"></i>
                                    <?php echo htmlspecialchars($user['country_name']); ?>
                                </span>
                            <?php else: ?>
                                <span class="empty-field">Not specified</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="profile-info">
                            <strong>City:</strong> 
                            <?php if (!empty($user['city_name'])): ?>
                                <span class="badge-city">
                                    <i class="fas fa-map-marker-alt location-icon"></i>
                                    <?php echo htmlspecialchars($user['city_name']); ?>
                                </span>
                            <?php else: ?>
                                <span class="empty-field">Not specified</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (!empty($user['country_code'])): ?>
                        <div class="profile-info">
                            <strong>Country Code:</strong> 
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($user['country_code']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="profile-info">
                            <strong>Member since:</strong> 
                            <?php echo date('F j, Y', strtotime($user['created_at'])); ?>
                        </div>
                        
                        <?php if ($user['is_admin']): ?>
                        <div class="profile-info">
                            <strong>Role:</strong> 
                            <span class="badge bg-warning">Administrator</span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mt-3">
                            <p class="text-muted">
                                <small>
                                    <i class="fas fa-info-circle"></i>
                                    <?php if (empty($user['country_name']) && empty($user['city_name'])): ?>
                                        Complete your profile by adding your location in account settings.
                                    <?php elseif (empty($user['city_name'])): ?>
                                        Add your city for more personalized experience.
                                    <?php else: ?>
                                        Location information complete.
                                    <?php endif; ?>
                                </small>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="cart.php" class="btn btn-outline-primary">
                                <i class="fas fa-shopping-cart"></i> View Cart
                            </a>
                            <a href="products.php" class="btn btn-outline-success">
                                <i class="fas fa-store"></i> Browse Products
                            </a>
                            <a href="edit_profile.php" class="btn btn-outline-info">
                                <i class="fas fa-edit"></i> Edit Profile & Location
                            </a>
                            
                            <?php if ($user['is_admin']): ?>
                                <a href="admin/" class="btn btn-outline-warning">
                                    <i class="fas fa-crown"></i> Admin Panel
                                </a>
                            <?php else: ?>
                                <a href="forgot_pass.php" class="btn btn-outline-danger">
                                    <i class="fas fa-key"></i> Reset Password
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($user['country_name']) || !empty($user['city_name'])): ?>
                <div class="card mt-3">
                    <div class="card-header">
                        <h6><i class="fas fa-map-marked-alt"></i> Location Information</h6>
                    </div>
                    <div class="card-body">
                        <p class="card-text">
                            <?php if (!empty($user['country_name']) && !empty($user['city_name'])): ?>
                                You're located in <strong><?php echo htmlspecialchars($user['city_name']); ?></strong>, 
                                <strong><?php echo htmlspecialchars($user['country_name']); ?></strong>.
                            <?php elseif (!empty($user['country_name'])): ?>
                                You're from <strong><?php echo htmlspecialchars($user['country_name']); ?></strong>.
                            <?php else: ?>
                                Your location is not fully specified.
                            <?php endif; ?>
                        </p>
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i>
                            This helps us provide localized content and shipping information.
                        </small>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (!empty($user['country_name'])): ?>
        <div class="row mt-3">
            <div class="col-12">
                <div class="alert alert-info">
                    <i class="fas fa-shipping-fast"></i>
                    <strong>Shipping Note:</strong> 
                    <?php 
                    $country_name = htmlspecialchars($user['country_name']);
                    $shipping_info = "";
                    
                    if ($country_name === 'United States' || $country_name === 'Canada') {
                        $shipping_info = "Standard shipping to your location usually takes 3-5 business days.";
                    } elseif ($country_name === 'United Kingdom' || $country_name === 'Germany' || $country_name === 'France') {
                        $shipping_info = "Standard shipping to your location usually takes 5-7 business days.";
                    } elseif ($country_name === 'Australia' || $country_name === 'Japan' || $country_name === 'South Korea') {
                        $shipping_info = "Standard shipping to your location usually takes 7-10 business days.";
                    } else {
                        $shipping_info = "International shipping available. Delivery times may vary.";
                    }
                    
                    echo $shipping_info;
                    ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var locationBadges = document.querySelectorAll('.badge-country, .badge-city');
            locationBadges.forEach(function(badge) {
                badge.setAttribute('title', 'Click to edit location');
                badge.style.cursor = 'pointer';
                badge.addEventListener('click', function() {
                    window.location.href = 'edit_profile.php';
                });
            });
        });
    </script> -->
</body>
</html>