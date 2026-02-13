<?php
session_start();
include_once 'functions.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gamex - Your Gaming Paradise</title>

    <?php
    $is_admin_area = basename(dirname($_SERVER['PHP_SELF'])) === 'admin';
    $base_path = $is_admin_area ? '../' : '';
    $current_page = basename($_SERVER['PHP_SELF']);
    ?>

    <link href="<?php echo $base_path; ?>assets/bootstrap/css/bootstrap.css" rel="stylesheet">
    <link href="<?php echo $base_path; ?>assets/bootstrap/icons/bootstrap-icons.css" rel="stylesheet">

    <style>
        .nav-link:hover {
            transform: translateY(-2px);
        }

        .navbar-brand {
            background: linear-gradient(90deg, #ff0000, #ff6b6b, #ff0000);
            background-size: 200% auto;
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: textShine 3s linear infinite;
        }

        @keyframes textShine {
            to {
                background-position: 200% center;
            }
        }

        .nav-link.active {
            background: linear-gradient(135deg, #dc3545, #bb2d3b) !important;
            color: white !important;
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
            transform: translateY(-2px);
        }

        .admin-nav .nav-link {
            display: flex;
            justify-content: center;
            align-items: center;
        }
    </style>
</head>

<body class="bg-dark">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom border-danger border-3 shadow-lg sticky-top">
        <div class="container-fluid">

            <a class="navbar-brand fw-bold fs-3 d-flex align-items-center" href="index.php">
                <i class="bi bi-controller me-2"></i>
                <span><?php echo $is_admin_area ? "Gamex Admin" : "Gamex"; ?></span>
            </a>

            <button class="navbar-toggler border-danger" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 <?php echo $is_admin_area ? 'admin-nav' : ''; ?>">

                    <?php if ($is_admin_area): ?>

                        <li class="nav-item">
                            <a class="nav-link text-light fw-semibold px-3 py-2 rounded-3"
                                href="../index.php">
                                <i class="bi bi-house-door me-1"></i> Home
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link text-light fw-semibold px-3 py-2 rounded-3 <?php echo $current_page == 'index.php' ? 'active' : ''; ?>"
                                href="index.php">
                                <i class="bi bi-speedometer2 me-1"></i> Admin Home
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link text-light fw-semibold px-3 py-2 rounded-3 <?php echo $current_page == 'manage_products.php' ? 'active' : ''; ?>"
                                href="manage_products.php">
                                <i class="bi bi-box-seam me-1"></i> Manage Products
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link text-light fw-semibold px-3 py-2 rounded-3 <?php echo $current_page == 'manage_categories.php' ? 'active' : ''; ?>"
                                href="manage_categories.php">
                                <i class="bi bi-tags me-1"></i> Manage Categories
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link text-light fw-semibold px-3 py-2 rounded-3 <?php echo $current_page == 'manage_users.php' ? 'active' : ''; ?>"
                                href="manage_users.php">
                                <i class="bi bi-people me-1"></i> Manage Users
                            </a>
                        </li>

                    <?php else: ?>

                        <li class="nav-item">
                            <a class="nav-link text-light fw-semibold px-3 py-2 rounded-3 <?php echo $current_page == 'index.php' ? 'active' : ''; ?>"
                                href="index.php">
                                <i class="bi bi-house-door-fill me-1"></i> Home
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link text-light fw-semibold px-3 py-2 rounded-3 <?php echo $current_page == 'products.php' ? 'active' : ''; ?>"
                                href="products.php">
                                <i class="bi bi-controller me-1"></i> Products
                            </a>
                        </li>

                        <li class="nav-item position-relative">
                            <a class="nav-link text-light fw-semibold px-3 py-2 rounded-3 <?php echo $current_page == 'cart.php' ? 'active' : ''; ?>"
                                href="cart.php">
                                <i class="bi bi-cart3 me-1"></i> Cart

                                <?php if (!empty($_SESSION['cart_count'])): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?php echo $_SESSION['cart_count']; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>

                    <?php endif; ?>
                </ul>

                <div class="d-flex">
                    <?php if (is_logged_in()): ?>

                        <a class="text-light fw-semibold me-3 nav-link" href="profile.php">
                            <i class="bi bi-person-circle me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['first_name']); ?>
                        </a>

                        <?php if ($_SESSION['is_admin']): ?>
                            <a class="btn btn-outline-warning btn-sm me-2"
                                href="<?php echo $is_admin_area ? 'index.php' : $base_path . 'admin/index.php'; ?>">
                                <i class="bi bi-shield-lock me-1"></i> Admin Panel
                            </a>
                        <?php endif; ?>

                        <a class="btn btn-outline-danger btn-sm"
                            href="<?php echo $base_path; ?>logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </a>

                    <?php else: ?>

                        <a class="btn btn-outline-light btn-sm me-2 <?php echo $current_page == 'login.php' ? 'active' : ''; ?>"
                            href="<?php echo $base_path; ?>login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Login
                        </a>

                        <a class="btn btn-danger btn-sm <?php echo $current_page == 'signup.php' ? 'active' : ''; ?>"
                            href="<?php echo $base_path; ?>signup.php">
                            <i class="bi bi-person-plus me-1"></i> Sign Up
                        </a>

                    <?php endif; ?>
                </div>

            </div>
        </div>
    </nav>

    <div class="container mt-4">