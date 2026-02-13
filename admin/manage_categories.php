<?php
session_start();
include '../includes/config.php';
include '../includes/functions.php';


if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../403.php");
    exit;
}

if (isset($_POST['add_category'])) {
    $category_name = $_POST['category_name'];
    
    $insert_query = "INSERT INTO categories (category_name) VALUES (?)";
    $stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($stmt, "s", $category_name);
    mysqli_stmt_execute($stmt);
}

if (isset($_GET['toggle_status'])) {
    $category_id = $_GET['toggle_status'];
    
    $toggle_query = "UPDATE categories SET is_active = NOT is_active WHERE category_id = ?";
    $stmt = mysqli_prepare($conn, $toggle_query);
    mysqli_stmt_bind_param($stmt, "i", $category_id);
    mysqli_stmt_execute($stmt);
    
    header("Location: manage_categories.php");
    exit;
}

$categories_query = "SELECT * FROM categories ORDER BY category_name";
$categories_result = mysqli_query($conn, $categories_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Gamex</title>
    <link href="../assets/bootstrap/css/bootstrap.css" rel="stylesheet">

</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Add New Category</h5>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Category Name</label>
                                <input type="text" class="form-control" name="category_name" required>
                            </div>
                            <button type="submit" name="add_category" class="btn btn-success">Add Category</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <h2>Categories</h2>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                                        <tr>
                                            <td><?php echo $category['category_id']; ?></td>
                                            <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                                            <td>
                                                <?php if ($category['is_active']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="manage_categories.php?toggle_status=<?php echo $category['category_id']; ?>" 
                                                   class="btn btn-sm btn-<?php echo $category['is_active'] ? 'warning' : 'success'; ?>">
                                                    <?php echo $category['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>