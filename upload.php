<?php require 'header_inc.php'; 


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
// Prepare the SQL statement for insertion into csv_data
$stmt = $con->prepare("INSERT INTO csv_data (date, sft, farmer_code, animal, fat, snf, clr, wat, ltr, rate, amount, date_added) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
$stmt->bind_param("ssisddddddd", $date, $sft, $farmer_code, $animal, $fat, $snf, $clr, $wat, $ltr, $rate, $amount);

// Prepare a statement to check for existing records in csv_data (only check date, sft, farmer_code)
$check_stmt = $con->prepare("SELECT COUNT(*) FROM csv_data WHERE date = ? AND sft = ? AND farmer_code = ?");
$check_stmt->bind_param("ssi", $date, $sft, $farmer_code);

// Prepare a statement to check if farmer_code exists in farmer_data
$farmer_check_stmt = $con->prepare("SELECT COUNT(*) FROM farmer_data WHERE farmer_code = ?");
$farmer_check_stmt->bind_param("i", $farmer_code);

// Prepare a statement to insert new farmer_code into farmer_data
$farmer_insert_stmt = $con->prepare("INSERT INTO farmer_data (farmer_code) VALUES (?)");
$farmer_insert_stmt->bind_param("i", $farmer_code);

// Loop through each row of the CSV
while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
    // Assign values from the CSV row (skip STATION at index 0)
    // Parse the date explicitly as DD-MM-YY and interpret YY as 20YY

  //  var_dump($data[1]); // Check what format PHP is reading
    //die();
    
     // Parse the date explicitly as DD-MM-YY and interpret YY as 20YY
    // $date_obj = DateTime::createFromFormat('d-m-y', $data[1]); // Parse as DD-MM-YY
   //  $date = $date_obj->format('Y-m-d'); // Convert to YYYY-MM-DD for database (e.g., 2025-03-18) this is both lines 
    

   $date_str = trim($data[1]); // Ensure no spaces

// Check if the year part is 2 digits or 4 digits
if (preg_match('/^\d{2}-\d{2}-\d{2}$/', $date_str)) {
    // Format: DD-MM-YY (2-digit year)
    $date_obj = DateTime::createFromFormat('d-m-y', $date_str);
} elseif (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date_str)) {
    // Format: DD-MM-YYYY (4-digit year)
    $date_obj = DateTime::createFromFormat('d-m-Y', $date_str);
} else {
    die("Invalid date format: " . $date_str);
}

// Check if parsing was successful
if ($date_obj) {
    $date = $date_obj->format('Y-m-d'); // Convert to YYYY-MM-DD for database
} else {
    print_r(DateTime::getLastErrors());
    die("Error parsing date: " . $date_str);
}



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

    // Check if the farmer_code exists in farmer_data
    $farmer_check_stmt->execute();
    $farmer_check_stmt->bind_result($farmer_count);
    $farmer_check_stmt->fetch();
    $farmer_check_stmt->free_result();

    // If farmer_code doesn't exist, insert it into farmer_data
    if ($farmer_count == 0) {
        echo "Adding new farmer_code $farmer_code to farmer_data<br>";
        if (!$farmer_insert_stmt->execute()) {
            echo "Error inserting farmer_code: " . $farmer_insert_stmt->error . "<br>";
        }
    }

    // Log the values being checked for csv_data
    //echo "Checking for duplicate with: date=$date, sft=$sft, farmer_code=$farmer_code<br>";

            // Check if the record already exists in csv_data (based on date, sft, farmer_code with different fat or snf)
            $check_stmt->execute();
            $check_stmt->bind_result($count);
            $check_stmt->fetch();
            $check_stmt->free_result();

            // Fetch existing record to compare fat and snf
            if ($count > 0) {
                $query_existing = "SELECT fat, snf , ltr , rate FROM csv_data WHERE date = ? AND sft = ? AND farmer_code = ?";
                $existing_stmt = $con->prepare($query_existing);
                $existing_stmt->bind_param("ssi", $date, $sft, $farmer_code);
                $existing_stmt->execute();
                $existing_result = $existing_stmt->get_result();
                $existing_data = $existing_result->fetch_assoc();
                $existing_stmt->close();

                if ($existing_data && ($existing_data['fat'] != $fat || $existing_data['snf'] != $snf)) {
                    $count = 0; // Allow insertion if fat or snf differs
                }

            }

            // If no matching record or different fat/snf, insert the new data into csv_data
            if ($count == 0) {
                if (!$stmt->execute()) {
                    echo "Error inserting record: " . $stmt->error . "<br>";
                }
            } else {
                    // echo "Skipping duplicate record: date=$date, sft=$sft, farmer_code=$farmer_code<br>";
            }

}

// Close the statements
$farmer_check_stmt->close();
$farmer_insert_stmt->close();
$check_stmt->close();

        // Close the file and statement
        fclose($handle);
        $stmt->close();

        ?><script> alert("CSV data has been successfully uploaded and inserted into the database!");</script> <?php
    } else {
        echo "Error: Unable to open the CSV file.";
    }
} else {
    echo "Error: No file uploaded or there was an error uploading the file.";
}


?>



<main>
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <!-- Title -->
                <h4 class="card-title"><strong>Upload Data</strong></h4>  

                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="md-form">
                        <div class="file-field">
                            <div class="btn btn-primary btn-sm float-left waves-effect waves-light">
                            <span>Choose file</span>
                            <input type="file" name="csv_file" id="fileInput">
                            </div>
                            <div class="file-path-wrapper">
                            <input class="file-path validate" style="font-weight:300;" type="text" placeholder="Upload your file">
                            </div>
                        </div>
                    </div>
                    <div class="float-right">
                        <button type="submit" class="btn purple-gradient btn-rounded waves-effect waves-light">Upload</button>
                    </div>
              </form>            
                 <br /><br /><hr>
                 <h4 class="mt-4 card-title">History</h5>
            
       <div class="table-responsive">
<table class="table table-striped" id="uploadSummaryTable">
    <!-- Table head -->
    <thead>
        <tr>
            <th>#</th>
            <th>Uploaded on</th>
            <th>From Date</th>
            <th>To Date</th>
            <th>No of Records</th>
            <th>Action</th>
        </tr>
    </thead>
    <!-- Table head -->

    <!-- Table body -->
    <!-- Table body -->
<tbody>
    <?php
    $query = "SELECT date_added as upload_datetime, 
             MIN(date) as from_date, 
             MAX(date) as to_date, 
             COUNT(*) as record_count 
      FROM csv_data 
      GROUP BY date_added 
      ORDER BY date_added DESC";
    $result = $con->query($query);

    if ($result->num_rows > 0) {
        $row_number = 1;
        while ($row = $result->fetch_assoc()) {
            $upload_datetime = (new DateTime($row['upload_datetime']))->format('Y-m-d H:i:s');
            $from_date = (new DateTime($row['from_date']))->format('d/m/y');
            $to_date = (new DateTime($row['to_date']))->format('d/m/y');
            $record_count = $row['record_count'];
    ?>
            <tr>
                <th scope="row"><?php echo $row_number; ?></th>
                <td><?php echo $upload_datetime; ?></td>
                <td><?php echo $from_date; ?></td>
                <td><?php echo $to_date; ?></td>
                <td><?php echo $record_count; ?></td>
                <td>
                    <a href="?delete=<?php echo urlencode($upload_datetime); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this batch uploaded on <?php echo $upload_datetime; ?>?')">Delete</a>
                </td>
            </tr>
    <?php
            $row_number++;
        }
    } else {
    ?>
        <tr>
            <td colspan="6">No records found.</td>
        </tr>
    <?php
    }
    ?>
</tbody>
<!-- Table body -->

<?php
// Handle delete request
if (isset($_GET['delete'])) {
    $delete_datetime = urldecode($_GET['delete']);
    $delete_query = "DELETE FROM csv_data WHERE date_added = ?";
    $delete_stmt = $con->prepare($delete_query);
    $delete_stmt->bind_param("s", $delete_datetime);
    if ($delete_stmt->execute()) {
        echo "<script>alert('Batch uploaded on $delete_datetime has been deleted successfully!'); window.location.href = upload.php;</script>";
    } else {
        echo "<script>alert('Error deleting batch uploaded on $delete_datetime.');</script>";
    }
    $delete_stmt->close();
}
?>
    <!-- Table body -->
</table>
       </div>




            </div>
    </div>
</main>


<?php require 'footer_inc.php' ?>
