<?php
session_start();
include 'includes/config.php';

$message = "";
$error = "";
$show_form = false;

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    $query = "SELECT user_id, reset_token_expiry FROM users WHERE reset_token = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $user_id = $user['user_id'];
        
        $now = date('Y-m-d H:i:s');
        if ($user['reset_token_expiry'] > $now) {
            $show_form = true;
            
            if (isset($_POST['new_password'])) {
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                if (strlen($new_password) < 6) {
                    $error = "Password must be at least 6 characters long.";
                } elseif ($new_password !== $confirm_password) {
                    $error = "Passwords do not match.";
                } else {
                    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $update_query = "UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expiry = NULL WHERE user_id = ?";
                    $stmt = mysqli_prepare($conn, $update_query);
                    mysqli_stmt_bind_param($stmt, "si", $password_hash, $user_id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $message = "Password has been reset successfully! You can now login with your new password.";
                        $show_form = false;
                    } else {
                        $error = "Error resetting password. Please try again.";
                    }
                }
            }
        } else {
            $error = "Reset link has expired. Please request a new one.";
        }
    } else {
        $error = "Invalid reset token.";
    }
} else {
    $error = "No reset token provided.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Gamex</title>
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
        .reset-container {
            max-width: 450px;
            width: 100%;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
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
            border-color: #28a745;
            color: white;
            box-shadow: 0 0 0 0.25rem rgba(40, 167, 69, 0.25);
        }
        .form-label {
            color: #ccc;
            font-weight: 500;
        }
        .btn-success {
            background: linear-gradient(135deg, #28a745, #218838);
            border: none;
            padding: 0.75rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-success:hover {
            background: linear-gradient(135deg, #218838, #28a745);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        .card-title {
            color: white;
            font-weight: 700;
            text-align: center;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }
        .alert {
            border-radius: 8px;
            border: none;
        }
        .brand-text {
            color: #28a745;
            font-weight: bold;
        }
        .info-box {
            background: rgba(40, 167, 69, 0.1);
            border-left: 4px solid #28a745;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        .password-strength {
            margin-top: 0.5rem;
            font-size: 0.875rem;
        }
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="card shadow-lg">
            <div class="card-body">
                <h2 class="card-title">
                    <i class="bi bi-shield-lock me-2"></i>
                    Reset <span class="brand-text">Password</span>
                </h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="forgot_password.php" class="btn btn-outline-light">
                            <i class="bi bi-arrow-left me-2"></i>Request New Reset Link
                        </a>
                    </div>
                <?php elseif ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="login.php" class="btn btn-success">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Go to Login
                        </a>
                    </div>
                <?php elseif ($show_form): ?>
                    <div class="info-box">
                        <i class="bi bi-info-circle me-2"></i>
                        <span class="text-light">Create a new password for your account.</span>
                    </div>
                    
                    <form method="POST" id="resetForm">
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-secondary">
                                    <i class="bi bi-lock text-light"></i>
                                </span>
                                <input type="password" class="form-control" name="new_password" 
                                       id="new_password" placeholder="Enter new password" required
                                       onkeyup="checkPasswordStrength(this.value)">
                            </div>
                            <div class="password-strength" id="passwordStrength"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-secondary">
                                    <i class="bi bi-lock-fill text-light"></i>
                                </span>
                                <input type="password" class="form-control" name="confirm_password" 
                                       id="confirm_password" placeholder="Confirm new password" required
                                       onkeyup="checkPasswordMatch()">
                            </div>
                            <div class="password-strength" id="passwordMatch"></div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-circle me-2"></i>Reset Password
                            </button>
                            <a href="login.php" class="btn btn-outline-light">
                                <i class="bi bi-x-circle me-2"></i>Cancel
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function checkPasswordStrength(password) {
            const strengthText = document.getElementById('passwordStrength');
            let strength = '';
            let className = '';
            
            if (password.length === 0) {
                strength = '';
            } else if (password.length < 6) {
                strength = 'Weak (min. 6 characters)';
                className = 'strength-weak';
            } else if (password.length < 8) {
                strength = 'Medium';
                className = 'strength-medium';
            } else if (/[A-Z]/.test(password) && /[0-9]/.test(password) && /[^A-Za-z0-9]/.test(password)) {
                strength = 'Strong ✓';
                className = 'strength-strong';
            } else if (password.length >= 8) {
                strength = 'Good';
                className = 'strength-medium';
            }
            
            strengthText.innerHTML = strength;
            strengthText.className = 'password-strength ' + className;
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('new_password').value;
            const confirm = document.getElementById('confirm_password').value;
            const matchText = document.getElementById('passwordMatch');
            
            if (confirm.length === 0) {
                matchText.innerHTML = '';
            } else if (password === confirm) {
                matchText.innerHTML = 'Passwords match ✓';
                matchText.className = 'password-strength strength-strong';
            } else {
                matchText.innerHTML = 'Passwords do not match';
                matchText.className = 'password-strength strength-weak';
            }
        }
    </script>
</body>
</html>