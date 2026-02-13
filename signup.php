<?php
session_start();
include 'includes/config.php';

$signup_error = "";

if (isset($_POST['signup'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $date_of_birth = $_POST['date_of_birth'];
    $country_id = isset($_POST['country_id']) ? intval($_POST['country_id']) : NULL;
    $city_id = isset($_POST['city_id']) ? intval($_POST['city_id']) : NULL;

    if ($country_id && $city_id) {
        $validate_query = "SELECT city_id FROM cities WHERE city_id = ? AND country_id = ?";
        $stmt = mysqli_prepare($conn, $validate_query);
        mysqli_stmt_bind_param($stmt, "ii", $city_id, $country_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) == 0) {
            $signup_error = "Invalid city selected for the chosen country!";
        }
    }

    if (empty($signup_error)) {
        $check_query = "SELECT user_id FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $signup_error = "Email already exists!";
            echo '<script>document.getElementById("email").classList.add("is-invalid");</script>';
        } else {
            $birth_date = new DateTime($date_of_birth);
            $today = new DateTime();
            $age = $today->diff($birth_date)->y;

            if ($age < 13) {
                $signup_error = "You must be at least 13 years old!";
                echo '<script>document.getElementById("date_of_birth").classList.add("is-invalid");</script>';
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $insert_query = "INSERT INTO users (email, password_hash, first_name, last_name, date_of_birth, country_id, city_id) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $insert_query);
                mysqli_stmt_bind_param($stmt, "sssssii", $email, $password_hash, $first_name, $last_name, $date_of_birth, $country_id, $city_id);

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: login.php?signup=success");
                    exit;
                } else {
                    $signup_error = "Signup failed! " . mysqli_error($conn);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Gamex</title>
    <link href="assets/bootstrap/css/bootstrap.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .signup-container {
            max-width: 400px;
            width: 100%;
        }
    </style>
</head>

<body>
    <div class="signup-container">
        <div class="card shadow-lg p-4">
            <div class="card-body">
                <h2 class="card-title text-center mb-4">Sign Up</h2>

                <?php if (!empty($signup_error)): ?>
                    <div class="alert alert-danger"><?php echo $signup_error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" id="email" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" id="password" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">First Name</label>
                        <input type="text" class="form-control" name="first_name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Last Name</label>
                        <input type="text" class="form-control" name="last_name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" class="form-control" name="date_of_birth" id="date_of_birth" required>
                        <div class="form-text">You must be at least 13 years old</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Country</label>
                        <select class="form-control" name="country_id" id="country" required>
                            <option value="">Select Country</option>
                            <?php
                            $country_query = "SELECT country_id, country_name FROM countries WHERE is_active = 1 ORDER BY country_name";
                            $country_result = mysqli_query($conn, $country_query);
                            while ($country = mysqli_fetch_assoc($country_result)) {
                                echo "<option value='{$country['country_id']}'>{$country['country_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">City</label>
                        <select class="form-control" name="city_id" id="city" required disabled>
                            <option value="">Select Country First</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" class="form-control" name="date_of_birth" id="date_of_birth" required>
                        <div class="form-text">You must be at least 13 years old</div>
                    </div>

                    <button type="submit" name="signup" class="btn btn-success w-100">Create Account</button>
                </form>

                <div class="text-center mt-3">
                    <a href="login.php">Already have an account? Login</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('date_of_birth').max = new Date().toISOString().split('T')[0];

        document.getElementById('country').addEventListener('change', function() {
            var citySelect = document.getElementById('city');
            var countryId = this.value;

            if (countryId) {
                citySelect.disabled = false;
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
                        if (data.length > 0) {
                            var defaultOption = document.createElement('option');
                            defaultOption.value = '';
                            defaultOption.textContent = 'Select City';
                            citySelect.appendChild(defaultOption);

                            data.forEach(function(city) {
                                var option = document.createElement('option');
                                option.value = city.city_id;
                                option.textContent = city.city_name;
                                citySelect.appendChild(option);
                            });
                        } else {
                            var noOption = document.createElement('option');
                            noOption.value = '';
                            noOption.textContent = 'No cities found';
                            citySelect.appendChild(noOption);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        citySelect.innerHTML = '<option value="">Error loading cities</option>';
                    });
            } else {
                citySelect.disabled = true;
                citySelect.innerHTML = '<option value="">Select Country First</option>';
            }
        });
    </script>
</body>

</html>