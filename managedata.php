<?php require 'header_inc.php';

// Get the record ID from the GET parameter
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Validate ID
if ($id <= 0) {
    echo '<p>Invalid record ID.</p>';
    exit;
}

// Fetch the record from csv_data
$query = "SELECT * FROM csv_data WHERE id = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$record = $result->fetch_assoc();
$stmt->close();

if (!$record) {
    echo '<p>Record not found.</p>';
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $date = $_POST['date'];
    $sft = isset($_POST['sft']) && $_POST['sft'] === 'M' ? 'M' : 'E';
    $animal = $_POST['animal'];
    $fat = floatval($_POST['fat']);
    $snf = floatval($_POST['snf']);
    $wat = floatval($_POST['wat']);
    $ltr = floatval($_POST['ltr']);
    $rate = floatval($_POST['rate']);
    $amount = floatval($_POST['amount']);
    
    $update_query = "UPDATE csv_data SET date = ?, sft = ?, animal = ?, fat = ?, snf = ?, wat = ?, ltr = ?, rate = ?, amount = ? WHERE id = ?";
    $update_stmt = $con->prepare($update_query);
    $update_stmt->bind_param("sssddddddi", $date, $sft, $animal, $fat, $snf, $wat, $ltr, $rate, $amount, $id);
    
    if ($update_stmt->execute()) {
        $success = "Record updated successfully.";
        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'viewdata.php';
        ?>
        <script>
            alert('<?php echo addslashes($success); ?>');
            window.location.href = '<?php echo $referer; ?>?success=<?php echo urlencode($success); ?>';
        </script>
        <?php
        exit;
    } else {
        $error = "Error updating record: " . $update_stmt->error;
    }
    $update_stmt->close();
}
?>
        

<main>
    <div class="container-fluid mb-5">

      <!-- Section: Basic examples -->
      <section>
      <?php if (isset($error)) { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>
        <!-- Gird column -->
        <div class="col-md-12">

          <h5 class="my-4 dark-grey-text font-weight-bold">Edit Collection Data</h5>

          <div class="card">
            <div class="card-body">
       

        <form method="POST">
            <div class="row">
                <div class="col-md-4 mb-4">    
                    <div class="md-form md-outline">
                        <label for="farmer_code">F-Code</label>
                        <input class="form-control" name="farmer_code" id="farmer_code" type="number" value="<?php echo htmlspecialchars($record['farmer_code']); ?>" disabled required>
                    </div> 
                </div>
                <div class="col-md-4 mb-4">
                    <div class="md-form md-outline">
                        <label for="date"></label>
                        <input class="form-control" name="date" id="date" type="date" value="<?php echo htmlspecialchars($record['date']); ?>" required>
                    </div> 
                </div>
                <div class="col-md-4 mb-4">
                    <div class="md-form md-outline">
                        <table>
                        <tr class="align-top">
                                <td><span style="font-size: medium;">Shift</span></td>
                                <td>
                                    <fieldset class="form-check mb-2">
                                        <input class="form-check-input" name="sft" type="radio" id="radio1" value="M" <?php echo $record['sft'] === 'M' ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="radio1">Morning</label>
                                    </fieldset>
                                    <fieldset class="form-check mb-0">
                                        <input class="form-check-input" name="sft" type="radio" id="radio2" value="E" <?php echo $record['sft'] === 'E' ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="radio2">Evening</label>
                                    </fieldset>
                                </td>
                            </tr>
                        </table>
                    </div> 
                </div>
                <div class="col-md-4 mb-4">
                    <div class="md-form md-outline">
                        <label for="animal">Animal</label>
                        <input class="form-control" type="text" name="animal" id="animal" value="<?php echo htmlspecialchars($record['animal']); ?>" required>
                    </div> 
                </div>
                <div class="col-md-4 mb-4">
                    <div class="md-form md-outline">
                        <label for="fat">FAT</label>
                        <input class="form-control" type="number" step="0.1" name="fat" id="fat" value="<?php echo htmlspecialchars($record['fat']); ?>" required>                    
                    </div> 
                </div>
                <div class="col-md-4 mb-4">
                    <div class="md-form md-outline">
                        <label for="snf">SNF</label>
                        <input class="form-control" type="number" step="0.1" name="snf" id="snf" value="<?php echo htmlspecialchars($record['snf']); ?>" required>
                    </div> 
                </div>
                <div class="col-md-4 mb-4">
                    <div class="md-form md-outline">
                        <label for="wat">WAT</label>
                        <input class="form-control" type="number" step="0.01" name="wat" id="wat" value="<?php echo htmlspecialchars($record['wat']); ?>" required>                    
                    </div> 
                </div>
                <div class="col-md-4 mb-4">
                    <div class="md-form md-outline">
                        <label for="ltr">QTY</label>
                        <input class="form-control" type="number" step="0.01" name="ltr" id="ltr" value="<?php echo htmlspecialchars($record['ltr']); ?>" required>
                    </div> 
                </div>
                <div class="col-md-4 mb-4">
                    <div class="md-form md-outline">
                        <label for="rate">Rate</label>
                        <input class="form-control" type="number" step="0.01" name="rate" id="rate" value="<?php echo htmlspecialchars($record['rate']); ?>" required>
                    </div> 
                </div>
                <div class="col-md-4 mb-4">
                    <div class="md-form md-outline">
                        <label for="amount">Amount</label>
                        <input class="form-control" type="number" step="0.01" name="amount" id="amount" value="<?php echo htmlspecialchars($record['amount']); ?>" required>
                    </div> 
                </div>
            </div>  
            <div class="float-right">
                <button type="submit" name="submit" class="btn btn-primary">Submit</button>
            </div>
        </form>

            </div>
          </div>

        </div>
        <!-- Gird column -->

      </section>
      <!-- Section: Basic examples -->

    </div>


    </section>
    <!-- Section: Docs link -->
  </main>
  <!-- Main layout -->



<?php
//ob_end_flush(); // Flush output buffer
require 'footer_inc.php' ?>
