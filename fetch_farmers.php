<?php
require 'connection_inc.php';

if (isset($_POST['query'])) {
    $query = mysqli_real_escape_string($con, $_POST['query']);
    $sql = "SELECT farmer_code, name 
            FROM farmer_data 
            WHERE farmer_code LIKE '$query%' 
            LIMIT 10";
    $result = mysqli_query($con, $sql);

    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $farmer_code = htmlspecialchars($row['farmer_code']);
            $name = !empty($row['name']) ? htmlspecialchars($row['name']) : 'unknown';
            echo '<a class="dropdown-item" href="#" data-code="' . $farmer_code . '">' . $farmer_code . ' - ' . $name . '</a>';
        }
    } else {
        echo '<a class="dropdown-item" href="#">No data</a>';
    }
}

mysqli_close($con);
?>