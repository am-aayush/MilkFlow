<?php
require 'connection_inc.php'; // Establish $con
if (isset($_POST['get_summary'])) {
    $farmer_code = $_POST['farmer_code'];
    $from_date = $_POST['summary_from_date'];
    $to_date = $_POST['summary_to_date'];
    error_log("Summary Request: farmer_code=$farmer_code, from_date=$from_date, to_date=$to_date"); // Server-side debug
    $query = "SELECT SUM(amount) as total_amount FROM csv_data WHERE farmer_code = ? AND date BETWEEN ? AND ?";
    $stmt = $con->prepare($query);
    if ($stmt) {
        $stmt->bind_param("iss", $farmer_code, $from_date, $to_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $summary = $result->fetch_assoc();
        $total_amount = $summary['total_amount'] ?? 0;
        error_log("Query Result: total_amount=$total_amount"); // Log the result
        header('Content-Type: text/plain');
        echo $total_amount;
        exit;
    } else {
        error_log("Prepare failed: " . $con->error);
        header('Content-Type: text/plain');
        echo '0';
        exit;
    }
}
?>