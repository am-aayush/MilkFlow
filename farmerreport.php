<?php require 'header_inc.php'; ?>

<!-- Main layout -->
<main>
    <div class="container-fluid">
        <!-- Section: Farmer Report -->
        <section class="section card mb-5">
            <div class="card-body">
                <h4 class="mb-4">Farmer-Specific Report</h4>

                <!-- Farmer Code Search and Date Range Form -->
                <form method="POST" action="">
                    <div class="row">
                        <!-- Farmer Code Search with Dropdown -->
                        <div class="col-md-4">
                            <div class="md-form">
                                <input type="text" id="farmerCode" name="farmer_code" class="form-control" autocomplete="off" required>
                                <label for="farmerCode">Farmer Code</label>
                                <div id="farmerDropdown" class="dropdown-menu" style="width: 100%; max-height: 200px; overflow-y: auto;"></div>
                            </div>
                        </div>
                        <!-- From Date -->
                        <div class="col-md-4">
                            <div class="md-form">
                                <input type="date" id="fromDate" name="from_date" class="form-control" required>
                                <label for="fromDate">From Date</label>
                            </div>
                        </div>
                        <!-- To Date -->
                        <div class="col-md-4">
                            <div class="md-form">
                                <input type="date" id="toDate" name="to_date" class="form-control" required>
                                <label for="toDate">To Date</label>
                            </div>
                        </div>
                    </div>
                    <div class="text-center mt-3">
                        <button type="submit" class="btn btn-primary">Generate Report</button>
                    </div>
                </form>

                <!-- Report Section -->
                <?php
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $farmer_code = mysqli_real_escape_string($con, $_POST['farmer_code']);
                    $from_date = mysqli_real_escape_string($con, $_POST['from_date']);
                    $to_date = mysqli_real_escape_string($con, $_POST['to_date']);

                    // Validate dates
                    if (strtotime($from_date) > strtotime($to_date)) {
                        echo '<div class="alert alert-danger text-center">From Date cannot be greater than To Date.</div>';
                    } else {
                        // Fetch farmer details
                        $farmer_query = "SELECT name FROM farmer_data WHERE farmer_code = '$farmer_code'";
                        $farmer_result = mysqli_query($con, $farmer_query);
                        $farmer = mysqli_fetch_assoc($farmer_result);
                        $farmer_name = $farmer && !empty($farmer['name']) ? htmlspecialchars($farmer['name']) : 'unknown';

                        if (!$farmer) {
                            echo '<div class="alert alert-warning text-center">No farmer found with code: ' . htmlspecialchars($farmer_code) . '</div>';
                        } else {
                            ?>
                            <h5 class="mt-4">Report for Farmer: <?php echo htmlspecialchars($farmer_code) . ' - ' . $farmer_name; ?></h5>
                            <p>Date Range: <?php echo (new DateTime($from_date))->format('d-M-Y') . ' to ' . (new DateTime($to_date))->format('d-M-Y'); ?></p>
                            <!-- Milk Collection Data -->
                            <h6 class="mt-4">Milk Collection Data</h6>
                            <table id="milkCollectionTable" class="table table-striped table-bordered" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount (₹)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                                    $milk_query = "SELECT date, amount, sft 
                                                    FROM csv_data 
                                                    WHERE farmer_code = '$farmer_code' 
                                                    AND date BETWEEN '$from_date' AND '$to_date'";
                                    $milk_result = mysqli_query($con, $milk_query);
                                    $total_milk_amount = 0;
                                    
                                    while ($row = mysqli_fetch_assoc($milk_result)) {
                                        $amount = round($row['amount']);
                                        $total_milk_amount += $amount;
                                        $shift = !empty($row['sft']) ? htmlspecialchars($row['sft']) : 'Unknown';
                                        echo "<tr>";
                                        echo "<td>" . (new DateTime($row['date']))->format('d-M-Y') . " (" . $shift . ")</td>";
                                        echo "<td>₹" . number_format($amount, 0) . "</td>";
                                        echo "</tr>";
                                    }
                                    ?>
                                    <tr>
                                        <td><strong>Total</strong></td>
                                        <td><strong>₹<?php echo number_format($total_milk_amount, 0); ?></strong></td>
                                    </tr>
                                </tbody>
                            </table>

                            <!-- Payout Data -->
                            <h6 class="mt-4">Payout Data</h6>
                            <table id="payoutTable" class="table table-striped table-bordered" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Paid Amount (₹)</th>
                                        <th>Balance After Payment (₹)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $payout_query = "SELECT date, paid, balance_after_payment 
                                                     FROM payout 
                                                     WHERE farmer_code = '$farmer_code' 
                                                     AND date BETWEEN '$from_date' AND '$to_date'";
                                    $payout_result = mysqli_query($con, $payout_query);
                                    $total_paid = 0;

                                    while ($row = mysqli_fetch_assoc($payout_result)) {
                                        $paid = round($row['paid']);
                                        $balance = round($row['balance_after_payment']);
                                        $total_paid += $paid;
                                        echo "<tr>";
                                        echo "<td>" . (new DateTime($row['date']))->format('d-M-Y') . "</td>";
                                        echo "<td>₹" . number_format($paid, 0) . "</td>";
                                        echo "<td>₹" . number_format($balance, 0) . "</td>";
                                        echo "</tr>";
                                    }
                                    ?>
                                    <tr>
                                        <td><strong>Total</strong></td>
                                        <td><strong>₹<?php echo number_format($total_paid, 0); ?></strong></td>
                                        <td></td>
                                    </tr>
                                </tbody>
                            </table>

                            <!-- Summary Metrics -->
                            <h6 class="mt-4">Summary</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-body">
                                            <h5 class="card-title">Total Milk Amount</h5>
                                            <p class="card-text">₹<?php echo number_format($total_milk_amount, 0); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-body">
                                            <h5 class="card-title">Total Paid</h5>
                                            <p class="card-text">₹<?php echo number_format($total_paid, 0); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-body">
                                            <h5 class="card-title">Pending Balance</h5>
                                            <?php
                                            $pending_balance = $total_milk_amount - $total_paid;
                                            ?>
                                            <p class="card-text">₹<?php echo number_format($pending_balance, 0); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php
                        }
                    }
                }
                ?>
            </div>
        </section>
        <!-- Section: Farmer Report -->
    </div>
</main>
<!-- Main layout -->



<?php require 'footer_inc.php' ?>