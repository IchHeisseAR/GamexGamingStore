<?php
session_start();
include '../includes/config.php';


$login_error = "";

if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE email = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        
        if (!$user['is_admin']) {
            $login_error = "Access denied. Admin privileges required.";
            echo '<script>document.getElementById("email").classList.add("is-invalid");</script>';
        } elseif (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['is_admin'] = true;
            
            header("Location: index.php");
            exit;
        } else {
            $login_error = "Invalid password!";
            echo '<script>document.getElementById("password").classList.add("is-invalid");</script>';
        }
    } else {
        $login_error = "Email not found!";
        echo '<script>document.getElementById("email").classList.add("is-invalid");</script>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Gamex</title>
    <link href="../assets/bootstrap/css/bootstrap.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .admin-login-container {
            max-width: 400px;
            width: 100%;
        }
        .admin-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .admin-header {
            background: linear-gradient(135deg, #343a40 0%, #495057 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
        }
    </style>
</head>
<body>
    <div class="admin-login-container">
        <div class="card admin-card">
            <div class="card-header admin-header text-center py-4">
                <h3 class="mb-0">🛡️ Admin Panel</h3>
                <p class="mb-0 mt-2 opacity-75">Gamex Administration</p>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($login_error)): ?>
                    <div class="alert alert-danger"><?php echo $login_error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" id="email" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" id="password" required>
                    </div>
                    
                    <button type="submit" name="login" class="btn btn-dark w-100 py-2">Admin Login</button>
                </form>
                
                <div class="text-center mt-3">
                    <a href="../login.php" class="text-muted">← Back to User Login</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('email').addEventListener('input', function() {
            this.classList.remove('is-invalid');
        });
        document.getElementById('password').addEventListener('input', function() {
            this.classList.remove('is-invalid');
        });
    </script>
</body>
</html>