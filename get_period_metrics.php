<?php
include 'connection_inc.php'; // Adjust path to your database config
function calculateMetrics($con, $startDate = null, $endDate = null) {
    $metrics = [
        'milk_collected' => 0,
        'total_revenue' => 0,
        'payment_received' => 0,
        'pending_payment' => 0,
        'payout' => 0,
        'pending_payout' => 0,
        'profit_loss' => 0
    ];

    // Build date condition for queries
    $dateCondition = '';
    $bindParams = [];
    $bindTypes = '';
    if ($startDate && $endDate) {
        $dateCondition = ' WHERE date BETWEEN ? AND ?';
        $bindParams = [$startDate, $endDate];
        $bindTypes = 'ss';
    }

    // Milk Collected (sum of ltr from csv_data)
    $query = "SELECT SUM(ltr) as milk_collected FROM csv_data" . $dateCondition;
    $stmt = $con->prepare($query);
    if ($bindParams) {
        $stmt->bind_param($bindTypes, ...$bindParams);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $metrics['milk_collected'] = $result->fetch_assoc()['milk_collected'] ?? 0;
    $stmt->close();

    // Total Revenue (sum of amount from csv_data)
    $query = "SELECT SUM(amount) as total_revenue FROM csv_data" . $dateCondition;
    $stmt = $con->prepare($query);
    if ($bindParams) {
        $stmt->bind_param($bindTypes, ...$bindParams);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $metrics['total_revenue'] = $result->fetch_assoc()['total_revenue'] ?? 0;
    $stmt->close();

 // Payment Received (sum of amount from payin)
if ($startDate && $endDate) {
    // For monthly/periodic: sum amounts where the month's range overlaps with from_date to to_date
    $query = "SELECT SUM(p.amount) as payment_received 
              FROM payin p 
              WHERE ? BETWEEN p.from_date AND p.to_date 
              OR ? BETWEEN p.from_date AND p.to_date 
              OR (p.from_date BETWEEN ? AND ? AND p.to_date BETWEEN ? AND ?)";
    $stmt = $con->prepare($query);
    $stmt->bind_param("ssssss", $startDate, $endDate, $startDate, $endDate, $startDate, $endDate);
} else {
    // For overall: sum all amounts without date filtering
    $query = "SELECT SUM(amount) as payment_received FROM payin";
    $stmt = $con->prepare($query);
}
$stmt->execute();
$result = $stmt->get_result();
$metrics['payment_received'] = $result->fetch_assoc()['payment_received'] ?? 0;
$stmt->close();

    // Pending Payment (Total Revenue - Payment Received)
    $metrics['pending_payment'] = $metrics['total_revenue'] - $metrics['payment_received'];

    // Payout (sum of paid from payout)
    $query = "SELECT SUM(paid) as payout FROM payout" . $dateCondition;
    $stmt = $con->prepare($query);
    if ($bindParams) {
        $stmt->bind_param($bindTypes, ...$bindParams);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $metrics['payout'] = $result->fetch_assoc()['payout'] ?? 0;
    $stmt->close();

    // Pending Payout (Total Revenue - Payout)
    $metrics['pending_payout'] = $metrics['total_revenue'] - $metrics['payout'];

    // Profit/Loss (Payment Received - Payout)
    $metrics['profit_loss'] = $metrics['payment_received'] - $metrics['payout'];
// Net Profit/Loss (Total Payment Received for the period - Total Revenue for the same period where payment is received)
    $metrics['net_profit_loss'] = 0;
    $metrics['net_profit_loss_display'] = '';
    if ($startDate && $endDate) {
    // Get payments received within the specified period and their date ranges
    $query = "SELECT amount, from_date, to_date FROM payin WHERE (from_date <= ? AND to_date >= ?)";
    $stmt = $con->prepare($query);
    $stmt->bind_param("ss", $endDate, $startDate);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $total_payment_received = 0;
    $total_revenue_for_paid_periods = 0;
    $total_revenue_for_paid_periods_owner = 0;
    
    while ($row = $result->fetch_assoc()) {
        $payment_amount = floatval($row['amount']);
        $from_date = $row['from_date'];
        $to_date = $row['to_date'];
        
        // Calculate revenue for the period covered by this payment (excluding farmer_code 50)
        $query_revenue = "SELECT SUM(amount) as total FROM csv_data WHERE date BETWEEN ? AND ? AND date BETWEEN ? AND ? AND farmer_code != 50";
        $stmt_revenue = $con->prepare($query_revenue);
        $stmt_revenue->bind_param("ssss", $from_date, $to_date, $startDate, $endDate);
        $stmt_revenue->execute();
        $revenue_result = $stmt_revenue->get_result();
        $revenue = $revenue_result->fetch_assoc()['total'] ?? 0;
        $stmt_revenue->close();
        
        // Calculate revenue for farmer_code 50 for the same period
        $query_revenue_owner = "SELECT SUM(amount) as total FROM csv_data WHERE date BETWEEN ? AND ? AND date BETWEEN ? AND ? AND farmer_code = 50";
        $stmt_revenue_owner = $con->prepare($query_revenue_owner);
        $stmt_revenue_owner->bind_param("ssss", $from_date, $to_date, $startDate, $endDate);
        $stmt_revenue_owner->execute();
        $revenue_result_owner = $stmt_revenue_owner->get_result();
        $revenue_owner = $revenue_result_owner->fetch_assoc()['total'] ?? 0;
        $stmt_revenue_owner->close();
        
        $total_payment_received += $payment_amount;
        $total_revenue_for_paid_periods += floatval($revenue);
        $total_revenue_for_paid_periods_owner += floatval($revenue_owner);
    }
    $stmt->close();
    
    $net_profit_without_owner = $total_payment_received - $total_revenue_for_paid_periods;
    $net_profit_owner = $total_payment_received - ($total_revenue_for_paid_periods + $total_revenue_for_paid_periods_owner);
    $metrics['net_profit_loss'] = $net_profit_owner;
    $metrics['net_profit_loss_display'] = "₹" . number_format($net_profit_without_owner, 2) . " + ₹" . number_format($total_revenue_for_paid_periods_owner, 2) . " (Your Profit) = ₹" . number_format($net_profit_owner, 2);
} else {
    // For Overall: Consider all payments
    $query = "SELECT amount, from_date, to_date FROM payin";
    $stmt = $con->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $total_payment_received = 0;
    $total_revenue_for_paid_periods = 0;
    $total_revenue_for_paid_periods_owner = 0;
    
    while ($row = $result->fetch_assoc()) {
        $payment_amount = floatval($row['amount']);
        $from_date = $row['from_date'];
        $to_date = $row['to_date'];
        
        // Calculate revenue for the period covered by this payment (excluding farmer_code 50)
        $query_revenue = "SELECT SUM(amount) as total FROM csv_data WHERE date BETWEEN ? AND ? AND farmer_code != 50";
        $stmt_revenue = $con->prepare($query_revenue);
        $stmt_revenue->bind_param("ss", $from_date, $to_date);
        $stmt_revenue->execute();
        $revenue_result = $stmt_revenue->get_result();
        $revenue = $revenue_result->fetch_assoc()['total'] ?? 0;
        $stmt_revenue->close();
        
        // Calculate revenue for farmer_code 50 for the same period
        $query_revenue_owner = "SELECT SUM(amount) as total FROM csv_data WHERE date BETWEEN ? AND ? AND farmer_code = 50";
        $stmt_revenue_owner = $con->prepare($query_revenue_owner);
        $stmt_revenue_owner->bind_param("ss", $from_date, $to_date);
        $stmt_revenue_owner->execute();
        $revenue_result_owner = $stmt_revenue_owner->get_result();
        $revenue_owner = $revenue_result_owner->fetch_assoc()['total'] ?? 0;
        $stmt_revenue_owner->close();
        
        $total_payment_received += $payment_amount;
        $total_revenue_for_paid_periods += floatval($revenue);
        $total_revenue_for_paid_periods_owner += floatval($revenue_owner);
    }
    $stmt->close();
    
    $net_profit_without_owner = $total_payment_received - $total_revenue_for_paid_periods;
    $net_profit_owner = $total_payment_received - ($total_revenue_for_paid_periods + $total_revenue_for_paid_periods_owner);
    $metrics['net_profit_loss'] = $net_profit_owner;
    $metrics['net_profit_loss_display'] = "₹" . number_format($net_profit_without_owner, 2) . " + ₹" . number_format($total_revenue_for_paid_periods_owner, 2) . " (Your Profit) = ₹" . number_format($net_profit_owner, 2);
}
    return $metrics;
}

$start_date = $_GET['start'] ?? date('Y-m-d', strtotime('-4 days'));
$end_date = $_GET['end'] ?? date('Y-m-d');

$period_metrics = calculateMetrics($con, $start_date, $end_date);

$period_metrics = $period_metrics ?: [
    'milk_collected' => 0,
    'total_revenue' => 0,
    'profit_loss' => 0,
    'payment_received' => 0,
    'pending_payment' => 0,
    'payout' => 0,
    'pending_payout' => 0,
    'net_profit_loss' => 0
];
?>
<div class="card-body card-body-cascade">
    <section class="mt-md-4 pt-md-1 mb-5 pb-2">
        <div class="row">
            <div class="col-xl-3 col-md-6 mb-xl-0 mb-4">
                <div class="card card-cascade cascading-admin-card">
                    <div class="admin-up">
                        <i class="fas fa-tint primary-color mr-3 z-depth-2"></i>
                        <div class="data">
                            <p class="text-uppercase">Milk Collected</p>
                            <h4 class="font-weight-bold dark-grey-text"><?php echo number_format($period_metrics['milk_collected'], 2); ?> L</h4>
                        </div>
                    </div>
                    <div class="card-body card-body-cascade">
                        <div class="progress mb-3">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-md-0 mb-4">
                <div class="card card-cascade cascading-admin-card">
                    <div class="admin-up">
                        <i class="fas fa-coins light-blue lighten-1 mr-3 z-depth-2"></i>
                        <div class="data">
                            <p class="text-uppercase">Total Revenue</p>
                            <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($period_metrics['total_revenue'], 2); ?></h4>
                        </div>
                    </div>
                    <div class="card-body card-body-cascade">
                        <div class="progress mb-3">
                            <div class="progress-bar red accent-2" role="progressbar" style="width: 75%" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card card-cascade cascading-admin-card">
                    <div class="admin-up">
                        <i class="fas fa-balance-scale green accent-2 mr-3 z-depth-2"></i>
                        <div class="data">
                            <p class="text-uppercase">Profit/Loss</p>
                            <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($period_metrics['profit_loss'], 2); ?></h4>
                        </div>
                    </div>
                    <div class="card-body card-body-cascade">
                        <div class="progress mb-3">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-0">
                <div class="card card-cascade cascading-admin-card">
                    <div class="admin-up">
                        <i class="fas fa-hand-holding-usd teal accent-2 mr-3 z-depth-2"></i>
                        <div class="data">
                            <p class="text-uppercase">Payment Received</p>
                            <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($period_metrics['payment_received'], 2); ?></h4>
                        </div>
                    </div>
                    <div class="card-body card-body-cascade">
                        <div class="progress mb-3">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-3 col-md-6 mb-0">
                <div class="card card-cascade cascading-admin-card">
                    <div class="admin-up">
                        <i class="fas fa-hourglass-half orange accent-2 mr-3 z-depth-2"></i>
                        <div class="data">
                            <p class="text-uppercase">Pending Payment</p>
                            <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($period_metrics['pending_payment'], 2); ?></h4>
                        </div>
                    </div>
                    <div class="card-body card-body-cascade">
                        <div class="progress mb-3">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-0">
                <div class="card card-cascade cascading-admin-card">
                    <div class="admin-up">
                        <i class="fas fa-money-check-alt purple accent-2 mr-3 z-depth-2"></i>
                        <div class="data">
                            <p class="text-uppercase">Payout</p>
                            <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($period_metrics['payout'], 2); ?></h4>
                        </div>
                    </div>
                    <div class="card-body card-body-cascade">
                        <div class="progress mb-3">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-0">
                <div class="card card-cascade cascading-admin-card">
                    <div class="admin-up">
                        <i class="fas fa-clock amber accent-2 mr-3 z-depth-2"></i>
                        <div class="data">
                            <p class="text-uppercase">Pending Payout</p>
                            <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($period_metrics['pending_payout'], 2); ?></h4>
                        </div>
                    </div>
                    <div class="card-body card-body-cascade">
                        <div class="progress mb-3">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-0">
                <div class="card card-cascade cascading-admin-card">
                    <div class="admin-up">
                        <i class="fas fa-chart-line cyan accent-2 mr-3 z-depth-2"></i>
                        <div class="data">
                            <p class="text-uppercase">Net Profit/Loss</p>
                            <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($period_metrics['net_profit_loss'], 2); ?></h4>
                        </div>
                    </div>
                    <div class="card-body card-body-cascade">
                        <div class="progress mb-3">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>