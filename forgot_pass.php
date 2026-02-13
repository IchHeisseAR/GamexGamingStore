<?php
session_start();
include 'includes/config.php';

$message = "";
$error = "";

if (isset($_POST['reset_password'])) {
    $email = $_POST['email'];

    $query = "SELECT user_id, first_name FROM users WHERE email = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        $reset_token = bin2hex(random_bytes(32));
        $token_expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $update_query = "UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "ssi", $reset_token, $token_expiry, $user['user_id']);

        if (mysqli_stmt_execute($stmt)) {
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_pass.php?token=" . $reset_token;

            $message = "Password reset link has been generated!<br><br>
                       <strong>Reset Link:</strong> <a href='$reset_link' class='text-danger'>$reset_link</a><br><br>
                       <small class='text-light'>This link will expire in 1 hour.</small>";
        } else {
            $error = "Error generating reset token. Please try again.";
        }
    } else {
        $error = "Email not found in our system.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Gamex</title>
    <link href="assets/bootstrap/css/bootstrap.css" rel="stylesheet">
    <link href="assets/bootstrap/icons/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #1a1a1a 0%, #0a0a0a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .forgot-container {
            max-width: 450px;
            width: 100%;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            background: rgba(30, 30, 30, 0.95);
            backdrop-filter: blur(10px);
        }

        .card-body {
            padding: 2rem;
        }

        .form-control {
            background-color: rgba(50, 50, 50, 0.8);
            border: 1px solid #666;
            color: white;
            padding: 0.75rem 1rem;
            border-radius: 8px;
        }

        .form-control:focus {
            background-color: rgba(60, 60, 60, 0.9);
            border-color: #dc3545;
            color: white;
            box-shadow: 0 0 0 0.25rem rgba(220, 53, 69, 0.25);
        }

        .form-label {
            color: #ccc;
            font-weight: 500;
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #bb2d3b);
            border: none;
            padding: 0.75rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #bb2d3b, #dc3545);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }

        .card-title {
            color: white;
            font-weight: 700;
            text-align: center;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }

        .text-center a {
            color: #dc3545;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .text-center a:hover {
            color: #ff6b6b;
            text-decoration: underline;
        }

        .alert {
            border-radius: 8px;
            border: none;
        }

        .brand-text {
            color: #dc3545;
            font-weight: bold;
        }

        .info-box {
            background: rgba(220, 53, 69, 0.1);
            border-left: 4px solid #dc3545;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
    </style>
</head>

<body>
    <div class="forgot-container">
        <div class="card shadow-lg">
            <div class="card-body">
                <h2 class="card-title">
                    <i class="bi bi-key me-2"></i>
                    Forgot <span class="brand-text">Password</span>
                </h2>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="login.php" class="btn btn-outline-light">
                            <i class="bi bi-arrow-left me-2"></i>Back to Login
                        </a>
                    </div>
                <?php else: ?>
                    <div class="info-box">
                        <i class="bi bi-info-circle me-2"></i>
                        <span class="text-light">Enter your email address and we'll send you a link to reset your password.</span>
                    </div>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-secondary">
                                    <i class="bi bi-envelope text-light"></i>
                                </span>
                                <input type="email" class="form-control" name="email"
                                    placeholder="Enter your registered email" required>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" name="reset_password" class="btn btn-danger">
                                <i class="bi bi-send me-2"></i>Send Reset Link
                            </button>
                            <a href="login.php" class="btn btn-outline-light">
                                <i class="bi bi-arrow-left me-2"></i>Back to Login
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>