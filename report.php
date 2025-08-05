<?php
require 'header_inc.php' ;



// Initialize variables
$from_date = isset($_POST['from_date']) ? $_POST['from_date'] : '';
$to_date = isset($_POST['to_date']) ? $_POST['to_date'] : '';
$total_milk = 0;
$total_revenue = 0;
$total_payout = 0;
$payment_received = 0;
$pending_payout = 0;
$net_balance = 0;

// PHP Logic Section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($from_date) && !empty($to_date)) {
    // Query for Total Milk Collected and Total Revenue from csv_data
    $milk_query = "SELECT SUM(ltr) AS total_milk, SUM(amount) AS total_revenue 
                   FROM csv_data 
                   WHERE date BETWEEN '$from_date' AND '$to_date'";
    $milk_result = $con->query($milk_query);
    if ($milk_result->num_rows > 0) {
        $milk_row = $milk_result->fetch_assoc();
        $total_milk = $milk_row['total_milk'] ?? 0;
        $total_revenue = round($milk_row['total_revenue'] ?? 0);
    }

    // Query for Total Payout from payout table
    $payout_query = "SELECT SUM(paid) AS total_payout 
                     FROM payout 
                     WHERE date BETWEEN '$from_date' AND '$to_date'";
    $payout_result = $con->query($payout_query);
    $payout_row = $payout_result->fetch_assoc();
    $total_payout = round($payout_row['total_payout'] ?? 0);

    // Query for Payment Received from payin table (match collection period)
    $payin_query = "SELECT amount, date, from_date, to_date 
                    FROM payin 
                    WHERE (from_date <= '$to_date' AND to_date >= '$from_date')";
    $payin_result = $con->query($payin_query);
    $payment_received = 0;
    $payment_details = [];
    if ($payin_result->num_rows > 0) {
        while ($row = $payin_result->fetch_assoc()) {
            // Check if payment's period fully covers the report period
            if ($row['from_date'] <= $from_date && $row['to_date'] >= $to_date) {
                $payment_received += round($row['amount']);
            }
            // Store all overlapping payments for display
            $payment_details[] = [
                'amount' => round($row['amount']),
                'date' => $row['date'],
                'from_date' => $row['from_date'],
                'to_date' => $row['to_date'],
                'is_exact' => ($row['from_date'] <= $from_date && $row['to_date'] >= $to_date)
            ];
        }
    }

    // Calculate Pending Payout and Net Balance
    $pending_payout = $total_revenue - $total_payout;
    $net_balance = $payment_received - $total_payout;
}
?>

    <main>
        <div class="container-fluid mb-5">
            <section>
                <div class="col-md-12">
                    <h5 class="my-4 dark-grey-text font-weight-bold">Financial Report</h5>

                    <!-- Date Range Form -->
                    <div class="card">
                        <div class="card-body">
                            <form action="" method="POST">
                                <div class="form-row">
                                    <div class="form-group col-md-4">
                                        <label for="from_date">From Date</label>
                                        <input type="date" class="form-control" id="from_date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label for="to_date">To Date</label>
                                        <input type="date" class="form-control" id="to_date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                                    </div>
                                    <div class="form-group col-md-4 align-self-end">
                                        <button type="submit" class="btn btn-primary btn-rounded waves-effect waves-light">Generate Report</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

<!-- Report Metrics and History Section -->
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($from_date) && !empty($to_date)) { ?>
    <div class="card">
        <div class="card-body">
        <h6 class="card-title"><strong> Report from </strong><?php echo (new DateTime($from_date))->format('d F Y'); ?><strong> to </strong> <?php echo (new DateTime($to_date))->format('d F Y'); ?></h6>
            <div class="row">
                <div class="col-md-4">
                    <div class="metric-box bg-milk">
                        <h5><i class="fas fa-tint"></i> Total Milk Collected</h5>
                        <p><?php echo number_format($total_milk, 2); ?> L</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-box bg-revenue">
                        <h5><i class="fas fa-rupee-sign"></i> Total Revenue</h5>
                        <p>₹<?php echo number_format($total_revenue, 0); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-box bg-payout">
                        <h5><i class="fas fa-rupee-sign"></i> Total Payout</h5>
                        <p>₹<?php echo number_format($total_payout, 0); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-box bg-payin">
                        <h5><i class="fas fa-rupee-sign"></i> Payment Received</h5>
                        <p>₹<?php echo number_format($payment_received, 0); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-box bg-pending">
                        <h5><i class="fas fa-rupee-sign"></i> Pending Payout</h5>
                        <p>₹<?php echo number_format($pending_payout, 0); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-box bg-net">
                        <h5><i class="fas fa-rupee-sign"></i> Net Balance</h5>
                        <p>₹<?php echo number_format($net_balance, 0); ?></p>
                    </div>
                </div>
            </div>

            <!-- Payment Received History -->
            <h6 class="mt-4">Payment Received Details</h6>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Payment Received (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($payment_details)) { ?>
                        <?php foreach ($payment_details as $detail) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($detail['date']); ?></td>
                                <td>
                                    ₹<?php echo number_format($detail['amount'], 0); ?>
                                    <?php if (!$detail['is_exact']) { ?>
                                        (for <?php echo htmlspecialchars($detail['from_date']); ?> to <?php echo htmlspecialchars($detail['to_date']); ?>)
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="2">No payments received for this period.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
<?php } ?>
                </div>
            </section>
        </div>
    </main>


<?php
require 'footer_inc.php';
$con->close();
?>