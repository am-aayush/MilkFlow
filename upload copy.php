<?php


$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if a file was uploaded
if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
    $file = $_FILES['csv_file']['tmp_name'];
    // Validate file extension
    $allowed_extensions = ['csv'];
    $file_extension = pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION);
    if (!in_array($file_extension, $allowed_extensions)) {
        die("Error: Only CSV files are allowed.");
    }
    // Open the CSV file
    if (($handle = fopen($file, "r")) !== FALSE) {
        // Skip the header row (first row)
        $header = fgetcsv($handle, 1000, ",");

    // Prepare the SQL statement for insertion
    $stmt = $conn->prepare("INSERT INTO csv_data (date, sft, farmer_code, animal, fat, snf, clr, wat, ltr, rate, amount, date_added) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssisdddddddd", $date, $sft, $farmer_code, $animal, $fat, $snf, $clr, $wat, $ltr, $rate, $amount, $date_added);

    // Prepare a statement to check for existing records (only check date, sft, farmer_code)
    $check_stmt = $conn->prepare("SELECT COUNT(*) FROM csv_data WHERE date = ? AND sft = ? AND farmer_code = ?");
    $check_stmt->bind_param("ssi", $date, $sft, $farmer_code);

    // Loop through each row of the CSV
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
    // Assign values from the CSV row (skip STATION at index 0)
    $date = date('Y-m-d', strtotime($data[1])); // DATE (index 1)
    $sft = $data[2];                            // SFT (index 2)
    $farmer_code = intval($data[3]);            // Farmer_Code (index 3)
    $animal = $data[4];                         // Animal (index 4)
    $fat = floatval($data[5]);                  // FAT (index 5)
    $snf = floatval($data[6]);                  // SNF (index 6)
    $clr = floatval($data[7]);                  // CLR (index 7)
    $wat = floatval($data[8]);                  // WAT (index 8)
    $ltr = floatval($data[9]);                  // LTR (index 9)
    $rate = floatval($data[10]);                // RATE (index 10)
    $amount = floatval($data[11]);              // AMOUNT (index 11)
    $date_added = date('Y-m-d H:i:s');          // Current date and time

    // Log the values being checked
    echo "Checking for duplicate with: date=$date, sft=$sft, farmer_code=$farmer_code<br>";

    // Check if the record already exists (based on date, sft, farmer_code)
    $check_stmt->execute();
    $check_stmt->bind_result($count);
    $check_stmt->fetch();
    $check_stmt->free_result();

    // Log the result of the check
    echo "Found $count matching records<br>";

    // If no matching record exists, insert the new data
    if ($count == 0) {
        echo "Inserting new record: date=$date, sft=$sft, farmer_code=$farmer_code, animal=$animal, fat=$fat, snf=$snf, clr=$clr, wat=$wat, ltr=$ltr, rate=$rate, amount=$amount, date_added=$date_added<br>";
        $stmt->execute();
    } else {
        echo "Skipping duplicate record: date=$date, sft=$sft, farmer_code=$farmer_code<br>";
    }
}

// Close the check statement
$check_stmt->close();
        // Close the file and statement
        fclose($handle);
        $stmt->close();

        echo "CSV data has been successfully uploaded and inserted into the database!";
    } else {
        echo "Error: Unable to open the CSV file.";
    }
} else {
    echo "Error: No file uploaded or there was an error uploading the file.";
}

// Close the database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload CSV File</title>
</head>
<body>
    <h2>Upload CSV File</h2>
    <form action="" method="POST" enctype="multipart/form-data">
        <label for="csv_file">Select CSV File:</label>
        <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
        <br><br>
        <input type="submit" value="Upload">
    </form>

    <br /><br /> <hr />

    <?php
// display_data.php

$conn = new mysqli('localhost', 'root', '', 'milkflow');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$result = $conn->query("SELECT * FROM csv_data");

if ($result->num_rows > 0) {
    echo "<table border='1'>
            <tr>
                <th>ID</th>
                <th>Date</th>
                <th>SFT</th>
                <th>Farmer Code</th>
                <th>Animal</th>
                <th>FAT</th>
                <th>SNF</th>
                <th>CLR</th>
                <th>WAT</th>
                <th>LTR</th>
                <th>Rate</th>
                <th>Amount</th>
            </tr>";

    while ($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['date']}</td>
                <td>{$row['sft']}</td>
                <td>{$row['farmer_code']}</td>
                <td>{$row['animal']}</td>
                <td>{$row['fat']}</td>
                <td>{$row['snf']}</td>
                <td>{$row['clr']}</td>
                <td>{$row['wat']}</td>
                <td>{$row['ltr']}</td>
                <td>{$row['rate']}</td>
                <td>{$row['amount']}</td>
              </tr>";
    }
    echo "</table>";
} else {
    echo "No data found.";
}

$conn->close();
?>

</body>
</html>