<?php
session_start();
include 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success_message = "";
$error_message = "";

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $country_id = !empty($_POST['country_id']) ? intval($_POST['country_id']) : NULL;
        $city_id = !empty($_POST['city_id']) ? intval($_POST['city_id']) : NULL;
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Invalid email format!";
        } else {
            $check_email_query = "SELECT user_id FROM users WHERE email = ? AND user_id != ?";
            $stmt = mysqli_prepare($conn, $check_email_query);
            mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
            mysqli_stmt_execute($stmt);
            $check_result = mysqli_stmt_get_result($stmt);
            
            if (mysqli_num_rows($check_result) > 0) {
                $error_message = "Email already exists!";
            } else {
                if ($country_id && $city_id) {
                    $validate_city_query = "SELECT city_id FROM cities WHERE city_id = ? AND country_id = ?";
                    $stmt = mysqli_prepare($conn, $validate_city_query);
                    mysqli_stmt_bind_param($stmt, "ii", $city_id, $country_id);
                    mysqli_stmt_execute($stmt);
                    $validate_result = mysqli_stmt_get_result($stmt);
                    
                    if (mysqli_num_rows($validate_result) == 0) {
                        $error_message = "Invalid city selected!";
                    }
                }
                
                if (empty($error_message)) {
                    $update_query = "UPDATE users SET 
                                    first_name = ?, 
                                    last_name = ?,
                                    email = ?,
                                    country_id = ?,
                                    city_id = ?
                                    WHERE user_id = ?";
                    
                    $stmt = mysqli_prepare($conn, $update_query);
                    mysqli_stmt_bind_param($stmt, "sssiii", $first_name, $last_name, $email, $country_id, $city_id, $user_id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $success_message = "Profile updated successfully!";
                        $stmt = mysqli_prepare($conn, $user_query);
                        mysqli_stmt_bind_param($stmt, "i", $user_id);
                        mysqli_stmt_execute($stmt);
                        $user_result = mysqli_stmt_get_result($stmt);
                        $user = mysqli_fetch_assoc($user_result);
                    } else {
                        $error_message = "Failed to update profile.";
                    }
                }
            }
        }
    }
}

$countries_query = "SELECT * FROM countries WHERE is_active = 1 ORDER BY country_name";
$countries_result = mysqli_query($conn, $countries_query);
$countries = [];
while ($row = mysqli_fetch_assoc($countries_result)) {
    $countries[] = $row;
}

$cities = [];
if ($user['country_id']) {
    $cities_query = "SELECT * FROM cities WHERE country_id = ? AND is_active = 1 ORDER BY city_name";
    $stmt = mysqli_prepare($conn, $cities_query);
    mysqli_stmt_bind_param($stmt, "i", $user['country_id']);
    mysqli_stmt_execute($stmt);
    $cities_result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($cities_result)) {
        $cities[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Gamex</title>
    <link href="assets/bootstrap/css/bootstrap.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4>Edit Profile</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($success_message): ?>
                            <div class="alert alert-success"><?php echo $success_message; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger"><?php echo $error_message; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">First Name</label>
                                    <input type="text" class="form-control" name="first_name" 
                                           value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" class="form-control" name="last_name" 
                                           value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Country</label>
                                <select class="form-control" name="country_id" id="country" required>
                                    <option value="">Select Country</option>
                                    <?php foreach ($countries as $country): ?>
                                        <option value="<?php echo $country['country_id']; ?>"
                                            <?php echo ($user['country_id'] == $country['country_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($country['country_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">City</label>
                                <select class="form-control" name="city_id" id="city" required>
                                    <option value="">Select City</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?php echo $city['city_id']; ?>"
                                            <?php echo ($user['city_id'] == $city['city_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($city['city_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                                <a href="profile.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        document.getElementById('country').addEventListener('change', function() {
            var countryId = this.value;
            var citySelect = document.getElementById('city');
            
            if (countryId) {
                citySelect.innerHTML = '<option value="">Loading cities...</option>';
                
                fetch('get_cities.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'country_id=' + encodeURIComponent(countryId)
                })
                .then(response => response.json())
                .then(data => {
                    citySelect.innerHTML = '';
                    
                    if (data.success && data.cities.length > 0) {
                        var defaultOption = document.createElement('option');
                        defaultOption.value = '';
                        defaultOption.textContent = 'Select City';
                        citySelect.appendChild(defaultOption);
                        
                        data.cities.forEach(city => {
                            var option = document.createElement('option');
                            option.value = city.city_id;
                            option.textContent = city.city_name;
                            citySelect.appendChild(option);
                        });
                    } else {
                        var errorOption = document.createElement('option');
                        errorOption.value = '';
                        errorOption.textContent = 'No cities available';
                        citySelect.appendChild(errorOption);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    citySelect.innerHTML = '<option value="">Error loading cities</option>';
                });
            } else {
                citySelect.innerHTML = '<option value="">Select Country First</option>';
            }
        });
    </script>
</body>
</html>