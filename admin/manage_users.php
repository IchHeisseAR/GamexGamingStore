<?php
session_start();
include '../includes/config.php';
include '../includes/functions.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../403.php");
    exit;
}

if (isset($_GET['toggle_admin'])) {
    $user_id = $_GET['toggle_admin'];

    $toggle_query = "UPDATE users SET is_admin = NOT is_admin WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $toggle_query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);

    header("Location: manage_users.php");
    exit;
}

$users_query = "SELECT user_id, first_name, last_name, email, date_of_birth, is_admin, created_at FROM users ORDER BY created_at DESC";
$users_result = mysqli_query($conn, $users_query);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Gamex</title>
    <link href="../assets/bootstrap/css/bootstrap.css" rel="stylesheet">
    <link href="../assets/bootstrap/icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        .btn-group-sm .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
    </style>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="text-light">Manage Users</h2>
        </div>

        <div class="card bg-dark text-light border-danger shadow-lg">
            <div class="card-header bg-danger bg-opacity-25 border-danger">
                <h5 class="mb-0">Users List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-dark table-hover table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Age</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($user = mysqli_fetch_assoc($users_result)):
                                $birth_date = new DateTime($user['date_of_birth']);
                                $today = new DateTime();
                                $age = $today->diff($birth_date)->y;
                            ?>
                                <tr>
                                    <td><?php echo $user['user_id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['first_name']) . ' ' . htmlspecialchars($user['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo $age; ?> years</td>
                                    <td>
                                        <?php if ($user['is_admin']): ?>
                                            <span class="badge bg-warning">Admin</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">User</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="edit_users.php?id=<?php echo $user['user_id']; ?>"
                                                class="btn btn-primary"
                                                title="Edit User">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </a>
                                            <a href="manage_users.php?toggle_admin=<?php echo $user['user_id']; ?>"
                                                class="btn btn-<?php echo $user['is_admin'] ? 'danger' : 'success'; ?>"
                                                onclick="return confirm('Are you sure you want to <?php echo $user['is_admin'] ? 'remove admin privileges from' : 'make admin for'; ?> this user?')">
                                                <?php echo $user['is_admin'] ? '<i class="bi bi-shield-slash"></i>' : '<i class="bi bi-shield-check"></i>'; ?>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>

</html>