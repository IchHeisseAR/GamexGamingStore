<?php
session_start();
include '../includes/config.php';
include '../includes/functions.php';
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../403.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: manage_users.php");
    exit;
}

$user_id = $_GET['id'];

$user_query = "SELECT u.*, c.country_name, ci.city_name FROM users u
               LEFT JOIN countries c ON u.country_id = c.country_id
               LEFT JOIN cities ci ON u.city_id = ci.city_id
               WHERE u.user_id = ?";
$stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($user_result) === 0) {
    header("Location: manage_users.php");
    exit;
}

$user = mysqli_fetch_assoc($user_result);

$update_message = "";
$update_error = "";

if (isset($_POST['update_user'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $date_of_birth = $_POST['date_of_birth'];
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    $country_id = !empty($_POST['country_id']) ? intval($_POST['country_id']) : NULL;
    $city_id = !empty($_POST['city_id']) ? intval($_POST['city_id']) : NULL;

    $check_email_query = "SELECT user_id FROM users WHERE email = ? AND user_id != ?";
    $stmt = mysqli_prepare($conn, $check_email_query);
    mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
    mysqli_stmt_execute($stmt);
    $email_result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($email_result) > 0) {
        $update_error = "Email already exists for another user!";
    } else {
        $birth_date = new DateTime($date_of_birth);
        $today = new DateTime();
        $age = $today->diff($birth_date)->y;

        if ($age < 13) {
            $update_error = "User must be at least 13 years old!";
        } else {
            if ($country_id && $city_id) {
                $validate_city_query = "SELECT city_id FROM cities WHERE city_id = ? AND country_id = ?";
                $stmt = mysqli_prepare($conn, $validate_city_query);
                mysqli_stmt_bind_param($stmt, "ii", $city_id, $country_id);
                mysqli_stmt_execute($stmt);
                $validate_result = mysqli_stmt_get_result($stmt);
                
                if (mysqli_num_rows($validate_result) == 0) {
                    $update_error = "Invalid city selected for the chosen country!";
                }
            }
            
            if (empty($update_error)) {
                $update_query = "UPDATE users SET 
                                first_name = ?, 
                                last_name = ?, 
                                email = ?, 
                                date_of_birth = ?, 
                                is_admin = ?,
                                country_id = ?,
                                city_id = ?
                                WHERE user_id = ?";

                $stmt = mysqli_prepare($conn, $update_query);
                mysqli_stmt_bind_param($stmt, "ssssiiii", $first_name, $last_name, $email, $date_of_birth, $is_admin, $country_id, $city_id, $user_id);

                if (mysqli_stmt_execute($stmt)) {
                    $update_message = "User updated successfully!";
                    $user['first_name'] = $first_name;
                    $user['last_name'] = $last_name;
                    $user['email'] = $email;
                    $user['date_of_birth'] = $date_of_birth;
                    $user['is_admin'] = $is_admin;
                    $user['country_id'] = $country_id;
                    $user['city_id'] = $city_id;
                } else {
                    $update_error = "Error updating user: " . mysqli_error($conn);
                }
            }
        }
    }
}

$birth_date = new DateTime($user['date_of_birth']);
$today = new DateTime();
$age = $today->diff($birth_date)->y;

$countries_query = "SELECT * FROM countries WHERE is_active = 1 ORDER BY country_name";
$countries_result = mysqli_query($conn, $countries_query);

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
    <title>Edit User - Gamex Admin</title>
    <link href="../assets/bootstrap/css/bootstrap.css" rel="stylesheet">
    <link href="../assets/bootstrap/icons/bootstrap-icons.css" rel="stylesheet">
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="text-light">Edit User</h2>
            <a href="manage_users.php" class="btn btn-outline-light">
                <i class="bi bi-arrow-left me-1"></i> Back to Users
            </a>
        </div>

        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card bg-dark text-light border-danger shadow-lg">
                    <div class="card-header bg-danger bg-opacity-25 border-danger">
                        <h5 class="mb-0">Edit User Information</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($update_message): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php echo $update_message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($update_error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo $update_error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-danger bg-opacity-25 rounded-circle p-3 me-3">
                                    <i class="bi bi-person-circle fs-1"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h5>
                                    <p class="text-light mb-0">User ID: <?php echo $user['user_id']; ?> | Age: <?php echo $age; ?> years</p>
                                </div>
                            </div>
                            <p class="text-light mb-0">Member since: <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
                        </div>

                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">First Name</label>
                                    <input type="text" class="form-control bg-dark text-light border-danger"
                                        name="first_name"
                                        value="<?php echo htmlspecialchars($user['first_name']); ?>"
                                        required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" class="form-control bg-dark text-light border-danger"
                                        name="last_name"
                                        value="<?php echo htmlspecialchars($user['last_name']); ?>"
                                        required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control bg-dark text-light border-danger"
                                    name="email"
                                    value="<?php echo htmlspecialchars($user['email']); ?>"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" class="form-control bg-dark text-light border-danger"
                                    name="date_of_birth"
                                    value="<?php echo $user['date_of_birth']; ?>"
                                    required>
                                <div class="form-text text-light">User must be at least 13 years old</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Country</label>
                                <select class="form-control bg-dark text-light border-danger" name="country_id" id="country" required>
                                    <option value="">Select Country</option>
                                    <?php 
                                    mysqli_data_seek($countries_result, 0);
                                    while ($country = mysqli_fetch_assoc($countries_result)): ?>
                                        <option value="<?php echo $country['country_id']; ?>"
                                            <?php echo ($user['country_id'] == $country['country_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($country['country_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">City</label>
                                <select class="form-control bg-dark text-light border-danger" name="city_id" id="city" required>
                                    <option value="">Select City</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?php echo $city['city_id']; ?>"
                                            <?php echo ($user['city_id'] == $city['city_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($city['city_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input border-danger"
                                        type="checkbox"
                                        name="is_admin"
                                        id="is_admin"
                                        value="1"
                                        <?php echo $user['is_admin'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_admin">
                                        Administrator Privileges
                                    </label>
                                    <div class="form-text text-light">
                                        <?php echo $user['is_admin'] ?
                                            '<i class="bi bi-shield-check text-warning"></i> This user has admin access' :
                                            '<i class="bi bi-person text-secondary"></i> This is a regular user'; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="manage_users.php" class="btn btn-outline-light me-2">Cancel</a>
                                <button type="submit" name="update_user" class="btn btn-danger">
                                    <i class="bi bi-check-circle me-1"></i> Update User
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        const today = new Date();
        const maxDate = new Date(today.getFullYear() - 13, today.getMonth(), today.getDate());
        document.querySelector('input[name="date_of_birth"]').max = maxDate.toISOString().split('T')[0];
        
        document.getElementById('country').addEventListener('change', function() {
            var countryId = this.value;
            var citySelect = document.getElementById('city');
            
            if (countryId) {
                citySelect.innerHTML = '<option value="">Loading cities...</option>';
                
                fetch('../get_cities.php', {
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