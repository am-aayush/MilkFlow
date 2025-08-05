<?php
// Database connection (adjust as per your setup)
$con = new mysqli("localhost", "root", "", "milkflow");
if ($con->connect_error) {
    echo json_encode(['error' => 'Connection failed: ' . $con->connect_error]);
    exit;
}

// Get the POST parameters
$month_year = isset($_POST['month_year']) ? $_POST['month_year'] : '';
$farmer_code = isset($_POST['farmer_code']) ? intval($_POST['farmer_code']) : 0;

// Validate inputs
if (empty($month_year) || $farmer_code <= 0) {
    echo json_encode(['error' => 'Invalid parameters']);
    exit;
}

// Debug: Log the received parameters
error_log("fetch_monthly_data.php - month_year: $month_year, farmer_code: $farmer_code");

// Get the farmer's name from farmer_data
$query = "SELECT name FROM farmer_data WHERE farmer_code = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $farmer_code);
$stmt->execute();
$result = $stmt->get_result();
$farmer_name = $result->fetch_assoc()['name'] ?? 'Unknown Farmer';
$stmt->close();

// Get the month name for display
$month_date = DateTime::createFromFormat('Y-m', $month_year);
$month_name = $month_date->format('F Y'); // e.g., March 2025

// Fetch daily records for the farmer in the specified month
$query = "SELECT id, 
                 DATE_FORMAT(date, '%d-%m-%Y') as date, 
                 sft, 
                 animal, 
                 fat, 
                 snf, 
                 wat, 
                 ltr, 
                 rate, 
                 amount 
          FROM csv_data 
          WHERE farmer_code = ? 
          AND DATE_FORMAT(date, '%Y-%m') = ?
          ORDER BY date ASC";
$stmt = $con->prepare($query);
$stmt->bind_param("is", $farmer_code, $month_year);
$stmt->execute();
$result = $stmt->get_result();

$records = [];
while ($row = $result->fetch_assoc()) {
    $records[] = [
        'id' => $row['id'],
        'date' => $row['date'],
        'sft' => $row['sft'],
        'animal' => $row['animal'],
        'fat' => number_format($row['fat'], 2),
        'snf' => number_format($row['snf'], 2),
        'wat' => number_format($row['wat'], 2),
        'ltr' => number_format($row['ltr'], 2),
        'rate' => number_format($row['rate'], 2),
        'amount' => number_format($row['amount'], 2)
    ];
}
$stmt->close();
$con->close();

// Debug: Log the number of records fetched
error_log("fetch_monthly_data.php - Number of records: " . count($records));

// Return the data as JSON
echo json_encode([
    'farmer_name' => $farmer_name,
    'month_name' => $month_name,
    'records' => $records
]);
?>