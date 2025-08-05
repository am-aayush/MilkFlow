<?php
require 'header_inc.php';

// Initialize variables for totals
$overall_total = 0;
$this_month_total = 0;
$this_week_total = 0;
$success = '';
$error = '';

// Calculate totals for Payment Received
// Overall (all time)
$query = "SELECT SUM(amount) as total FROM payin";
$stmt = $con->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
$overall_total = round($result->fetch_assoc()['total'] ?? 0);
$stmt->close();

// This Month (March 2025)
$month_start = '2025-03-01';
$month_end = '2025-03-31';
$query = "SELECT SUM(amount) as total FROM payin WHERE date BETWEEN ? AND ?";
$stmt = $con->prepare($query);
$stmt->bind_param("ss", $month_start, $month_end);
$stmt->execute();
$result = $stmt->get_result();
$this_month_total = round($result->fetch_assoc()['total'] ?? 0);
$stmt->close();

// This Week (March 17–23, 2025, assuming Monday–Sunday week)
$week_start = '2025-03-17';
$week_end = '2025-03-23';
$query = "SELECT SUM(amount) as total FROM payin WHERE date BETWEEN ? AND ?";
$stmt = $con->prepare($query);
$stmt->bind_param("ss", $week_start, $week_end);
$stmt->execute();
$result = $stmt->get_result();
$this_week_total = round($result->fetch_assoc()['total'] ?? 0);
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['amount'])) {
    $amount = round(floatval($_POST['amount'])); // Round to whole Rupees
    $date = isset($_POST['payment_date']) && !empty($_POST['payment_date']) ? $_POST['payment_date'] : date('Y-m-d');
    $from_date = $_POST['from_date'];
    $to_date = $_POST['to_date'];

    if ($amount <= 0) {
        $error = "Please enter a valid amount.";
    } elseif (empty($from_date) || empty($to_date)) {
        $error = "Please specify the payment period (From Date and To Date).";
    } else {
        // Insert payment received record into payin table
        $query = "INSERT INTO payin (amount, date, from_date, to_date) VALUES (?, ?, ?, ?)";
        $stmt = $con->prepare($query);
        $stmt->bind_param("dsss", $amount, $date, $from_date, $to_date);
        if ($stmt->execute()) {
            $success = "Payment of ₹" . number_format($amount, 0) . " recorded successfully.";
            echo "<script>alert('$success'); window.location.href='payin.php?success=" . urlencode($success) . "';</script>";
            exit;
        } else {
            $error = "Error recording payment: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch payment history
$payments = [];
$query = "SELECT date, amount, from_date, to_date FROM payin ORDER BY date DESC";
$stmt = $con->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $payments[] = $row;
}
$stmt->close();
?>

<main>
    <div class="container-fluid">       
        <div class="card">
            <div class="card-body">
                <!-- Title -->
                <h4 class="card-title"><strong>Payment Received</strong></h4> 

                <div>Overall: ₹<?php echo number_format($overall_total, 0); ?></div>
                <div>This Month: ₹<?php echo number_format($this_month_total, 0); ?></div>
                <div>This Week: ₹<?php echo number_format($this_week_total, 0); ?></div>
               
                <hr>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="row">
                    <div class="col-md-8">
                        <div class="md-form">            
                            <input type="number" step="1" id="form1" name="amount" class="form-control" required>
                            <label for="form1" class="">Enter Received Amount</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="md-form">
                            <input type="date" id="payment_date" name="payment_date" class="form-control">
                            <label for="payment_date" class="">Received Date</label>
                        </div>
                    </div>
                    </div>
                    <h6><strong>For Time period </strong></h6>
                    <div class="row">
                    <div class="col-md-6">
                        <div class="md-form">
                            <input type="date" id="from_date" name="from_date" class="form-control" required>
                            <label for="from_date" class="">From Date</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="md-form">
                            <input type="date" id="to_date" name="to_date" class="form-control" required>
                            <label for="to_date" class="">To Date</label>
                        </div>
                    </div>
                    </div>
                        <div class="float-right">
                            <button type="submit" class="btn purple-gradient btn-rounded waves-effect waves-light">Enter</button>
                        </div>
                </form>      
                <br /><br /><hr>
                <h4 class="mt-4 card-title">History</h4>
                <div class="table-responsive">
                <table class="table table-striped" id="uploadSummaryTable">
                    <!-- Table head -->
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Amount Received Date</th>
                            <th>From Date</th>
                            <th>To Date</th>                                   
                            <th>Total Amount</th>                              
                            <th>Received Amount</th>                                                             
                            <th>Profit/Loss</th>        
                        </tr>
                    </thead>
                    <tbody>           
                        <?php if (count($payments) > 0) { ?>
                            <?php foreach ($payments as $index => $payment) { ?>
                                <?php
                                    $from_date = $payment['from_date'];
                                    $to_date = $payment['to_date'];
                                    $query_revenue = "SELECT SUM(amount) as total FROM csv_data WHERE date BETWEEN ? AND ?";
                                    $stmt_revenue = $con->prepare($query_revenue);
                                    $stmt_revenue->bind_param("ss", $from_date, $to_date);
                                    $stmt_revenue->execute();
                                    $revenue_result = $stmt_revenue->get_result();
                                    $total_revenue = $revenue_result->fetch_assoc()['total'] ?? 0;
                                    $stmt_revenue->close();
                                    $profit_loss = floatval($payment['amount']) - floatval($total_revenue);
                                ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo date("j-M-Y", strtotime($payment['date'])); ?></td>   
                                    <td><?php echo date("j-M-Y", strtotime($payment['from_date'])); ?></td>
                                    <td><?php echo date("j-M-Y", strtotime($payment['to_date'])); ?></td>                                                                   
                                    <td>₹<?php echo number_format($total_revenue, 2); ?></td>                                   
                                    <td>₹<?php echo number_format($payment['amount'], 2); ?></td>
                                    
                                    <td>
                                        ₹<?php echo number_format(abs($profit_loss), 2); ?>
                                        <?php if ($profit_loss < 0): ?>
                                            <span style="color: red;">(loss)</span>
                                        <?php elseif ($profit_loss > 0): ?>
                                            <span style="color: green;">(profit)</span>
                                        <?php endif; ?>
                                    </td>


                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="4">No payment history available.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                    <!-- Table body -->
                </table>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require 'footer_inc.php'; ?>