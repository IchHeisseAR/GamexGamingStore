<?php
include 'includes/config.php';

header('Content-Type: application/json');

if (isset($_POST['country_id'])) {
    $country_id = intval($_POST['country_id']);
    
    $query = "SELECT city_id, city_name FROM cities 
              WHERE country_id = ? AND is_active = 1 
              ORDER BY city_name";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $country_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $cities = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $cities[] = [
            'city_id' => $row['city_id'],
            'city_name' => $row['city_name']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'cities' => $cities
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'No country ID provided'
    ]);
}
?>  