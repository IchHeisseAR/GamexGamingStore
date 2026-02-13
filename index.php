<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
?>
<?php include 'includes/header.php'; ?>
<style>
    #imgs .carousel-item img {
        width: 100%;
        height: 600px;
        object-fit: contain;
    }

    .card-img-top {
        height: 250px;
        object-fit: contain;
        background-color: white;
    }

    .card {
        transition: transform 0.3s ease;
    }

    .card:hover {
        transform: translateY(-5px);
    }
</style>

<div id="imgs" class="carousel slide carousel-fade shadow-lg mb-5" data-bs-ride="carousel">
    <div class="carousel-indicators">
        <button type="button" data-bs-target="#imgs" data-bs-slide-to="0" class="active bg-danger"></button>
        <button type="button" data-bs-target="#imgs" data-bs-slide-to="1" class="bg-danger"></button>
        <button type="button" data-bs-target="#imgs" data-bs-slide-to="2" class="bg-danger"></button>
        <button type="button" data-bs-target="#imgs" data-bs-slide-to="3" class="bg-danger"></button>
        <button type="button" data-bs-target="#imgs" data-bs-slide-to="4" class="bg-danger"></button>
    </div>

    <div class="carousel-inner rounded-3 overflow-hidden">
        <div class="carousel-item active">
            <img src="assets/5090.png" alt="MSI GeFORCE RTX 5090" class="d-block w-100 bg-dark">
            <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-75 rounded p-3">
                <h5 class="text-danger fw-bold">MSI GeFORCE RTX 5090</h5>
                <p>The ultimate graphics card for gaming</p>
            </div>
        </div>
        <div class="carousel-item">
            <img src="assets/9070xt.png" alt="Asus Prime Radeon RX 9070 XT" class="d-block w-100 bg-dark">
            <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-75 rounded p-3">
                <h5 class="text-danger fw-bold">Asus Prime Radeon RX 9070 XT</h5>
                <p>Next-gen performance at its best</p>
            </div>
        </div>
        <div class="carousel-item">
            <img src="assets/r9.jpg" alt="AMD Ryzen 9 9800 X3D" class="d-block w-100 bg-dark">
            <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-75 rounded p-3">
                <h5 class="text-danger fw-bold">AMD Ryzen 9 9800 X3D</h5>
                <p>Revolutionary gaming processor</p>
            </div>
        </div>
        <div class="carousel-item">
            <img src="assets/casing.jpg" alt="Glass Casing" class="d-block w-100 bg-dark">
            <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-75 rounded p-3">
                <h5 class="text-danger fw-bold">Premium Glass Casing</h5>
                <p>Show off your build in style</p>
            </div>
        </div>
        <div class="carousel-item">
            <img src="assets/oled.webp" alt="Samsung OLED 4K" class="d-block w-100 bg-dark">
            <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-75 rounded p-3">
                <h5 class="text-danger fw-bold">Samsung OLED 4K</h5>
                <p>Immersive gaming experience</p>
            </div>
        </div>
    </div>

    <button class="carousel-control-prev" type="button" data-bs-target="#imgs" data-bs-slide="prev">
        <span class="carousel-control-prev-icon bg-danger rounded-circle p-3"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#imgs" data-bs-slide="next">
        <span class="carousel-control-next-icon bg-danger rounded-circle p-3"></span>
    </button>
</div>

<div class="container">

    <div class="text-center mb-5">
        <h1 class="display-4 fw-bold text-light mb-3">Shop in Style 🎮</h1>
        <p class="lead text-light mb-4">With our revolutionary gaming hardware</p>
        <div class="d-flex justify-content-center gap-3">
            <span class="badge bg-danger fs-6 p-2">🔥 Hot Deals</span>
            <span class="badge bg-warning text-dark fs-6 p-2">🚚 Free Shipping</span>
            <span class="badge bg-success fs-6 p-2">⭐ Top Rated</span>
        </div>
    </div>

    <div class="card border-danger border-3 shadow-lg mb-5">
        <div class="card-body p-4 p-md-5">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold text-dark mb-3">Welcome to Gamex! 🎮</h1>
                    <p class="lead text-dark mb-4">Your ultimate destination for the best gaming products and hardware.</p>

                    <?php if (!is_logged_in()): ?>
                        <p class="text-dark mb-4">Join our gaming community today and get exclusive access to deals!</p>
                        <a class="btn btn-danger btn-lg px-4 me-2" href="signup.php" role="button">
                            <i class="bi bi-joystick me-2"></i>Get Started
                        </a>
                        <a class="btn btn-outline-danger btn-lg px-4" href="products.php" role="button">
                            <i class="bi bi-eye me-2"></i>Browse Products
                        </a>
                    <?php else: ?>
                        <div class="alert alert-success mb-4">
                            <h5 class="alert-heading">Hello, <?php echo htmlspecialchars($_SESSION['first_name']); ?>! 👋</h5>
                            <p class="mb-0">Ready to explore the latest gaming components?</p>
                        </div>
                        <div class="d-flex flex-wrap gap-3">
                            <a class="btn btn-danger btn-lg px-4" href="products.php" role="button">
                                <i class="bi bi-basket me-2"></i>Shop Now
                            </a>
                            <a class="btn btn-outline-danger btn-lg px-4" href="cart.php" role="button">
                                <i class="bi bi-cart me-2"></i>View Cart
                            </a>
                            <a class="btn btn-outline-secondary btn-lg px-4" href="profile.php" role="button">
                                <i class="bi bi-person-circle me-2"></i>Profile
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 text-center d-none d-md-block">
                    <i class="bi bi-controller display-1 text-danger"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <h2 class="text-center text-light mb-4">Why Choose Gamex?</h2>

        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-lg bg-dark text-light">
                <div class="card-body p-4 text-center">
                    <div class="bg-danger bg-opacity-25 rounded-circle d-inline-flex p-4 mb-3">
                        <i class="bi bi-lightning-charge-fill display-4 text-danger"></i>
                    </div>
                    <h3 class="card-title h4 text-danger fw-bold">Latest Products</h3>
                    <p class="card-text">Discover cutting-edge gaming hardware and accessories from top brands worldwide.</p>
                    <a href="products.php?filter=new" class="btn btn-outline-danger mt-2">
                        <i class="bi bi-arrow-right me-2"></i>View New Arrivals
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-lg bg-dark text-light">
                <div class="card-body p-4 text-center">
                    <div class="bg-danger bg-opacity-25 rounded-circle d-inline-flex p-4 mb-3">
                        <i class="bi bi-tag-fill display-4 text-danger"></i>
                    </div>
                    <h3 class="card-title h4 text-danger fw-bold">Best Deals</h3>
                    <p class="card-text">Find amazing discounts and exclusive offers on popular gaming titles and hardware.</p>
                    <a href="products.php?filter=deals" class="btn btn-outline-danger mt-2">
                        <i class="bi bi-arrow-right me-2"></i>View Deals
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-lg bg-dark text-light">
                <div class="card-body p-4 text-center">
                    <div class="bg-danger bg-opacity-25 rounded-circle d-inline-flex p-4 mb-3">
                        <i class="bi bi-star-fill display-4 text-danger"></i>
                    </div>
                    <h3 class="card-title h4 text-danger fw-bold">Top Rated</h3>
                    <p class="card-text">Shop products loved and reviewed by millions of gamers worldwide.</p>
                    <a href="products.php?filter=top" class="btn btn-outline-danger mt-2">
                        <i class="bi bi-arrow-right me-2"></i>View Top Rated
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-5 bg-dark bg-opacity-50 rounded-3 p-4 shadow">
        <div class="col-md-3 col-6 text-center">
            <h3 class="display-6 fw-bold text-danger">5000+</h3>
            <p class="text-light">Products Available</p>
        </div>
        <div class="col-md-3 col-6 text-center">
            <h3 class="display-6 fw-bold text-danger">24/7</h3>
            <p class="text-light">Customer Support</p>
        </div>
        <div class="col-md-3 col-6 text-center">
            <h3 class="display-6 fw-bold text-danger">100K+</h3>
            <p class="text-light">Happy Customers</p>
        </div>
        <div class="col-md-3 col-6 text-center">
            <h3 class="display-6 fw-bold text-danger">30-Day</h3>
            <p class="text-light">Money Back Guarantee</p>
        </div>
    </div>

</div>

<?php include 'includes/footer.php'; ?>