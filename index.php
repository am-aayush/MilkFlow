<?php
require 'header_inc.php';

// Helper function to calculate metrics for a given date range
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

// Calculate metrics for different periods
// Overall (all time)
$overall_metrics = calculateMetrics($con);
// Get current date dynamically
$current_date = new DateTime(); // Automatically uses the current date (e.g., 2025-04-02)

// Monthly (current month)
$month_start = $current_date->format('Y-m-01'); // First day of the month
$month_end = $current_date->format('Y-m-t');    // Last day of the month
$month_name = $current_date->format('F Y');     // Full month name and year (e.g., "April 2025")
$monthly_metrics = calculateMetrics($con, $month_start, $month_end);

// Weekly (current week: Monday–Sunday)
$current_date->modify('monday this week'); // Go to Monday of the current week
$week_start = $current_date->format('Y-m-d'); // Monday (e.g., "2025-03-31")
$week_start_display = $current_date->format('F j'); // For display (e.g., "March 31")
$current_date->modify('+6 days'); // Go to Sunday
$week_end = $current_date->format('Y-m-d'); // Sunday (e.g., "2025-04-06")
$week_end_display = $current_date->format('F j, Y'); // For display (e.g., "April 6, 2025")
$weekly_metrics = calculateMetrics($con, $week_start, $week_end);
?>

<!-- Main Navigation -->
<main>
    <div class="container-fluid">
        <!-------------Overall Data----->
        <div class="card card-cascade narrower mb-5">
            <!-- Card image -->
            <div class="view view-cascade gradient-card-header primary-color mb-0">
                <h3 class="h3-responsive mb-0 font-weight-bold">Overall Dashboard</h3>
            </div>

            <!-- Card content -->
            <div class="card-body card-body-cascade">
                <!-- Section: Intro -->
                <section class="mt-md-4 pt-md-1 mb-5 pb-2">
                    <!-- Grid row -->
                    <div class="row">
                        <!-- Grid column -->
                        <div class="col-xl-3 col-md-6 mb-xl-0 mb-4">
                            <!-- Card -->
                            <div class="card card-cascade cascading-admin-card">
                                <!-- Card Data -->
                                <div class="admin-up">
                                    <i class="fas fa-tint primary-color mr-3 z-depth-2"></i>
                                    <div class="data">
                                        <p class="text-uppercase">Milk Collected</p>
                                        <h4 class="font-weight-bold dark-grey-text"><?php echo number_format($overall_metrics['milk_collected'], 2); ?> L</h4>
                                    </div>
                                </div>
                                <!-- Card content -->
                                <div class="card-body card-body-cascade">
                                    <div class="progress mb-3">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <!--<p class="card-text">Better than last week (25%)</p>-->
                                </div>
                            </div>
                            <!-- Card -->
                        </div>
                        <!-- Grid column -->

                        <!-- Grid column -->
                        <div class="col-xl-3 col-md-6 mb-md-0 mb-4">
                            <!-- Card -->
                            <div class="card card-cascade cascading-admin-card">
                                <!-- Card Data -->
                                <div class="admin-up">
                                <i class="fas fa-coins light-blue lighten-1 mr-3 z-depth-2"></i>
                                    <div class="data">
                                        <p class="text-uppercase">Total Revenue</p>
                                        <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($overall_metrics['total_revenue'], 2); ?></h4>
                                    </div>
                                </div>
                                <!-- Card content -->
                                <div class="card-body card-body-cascade">
                                    <div class="progress mb-3">
                                        <div class="progress-bar red accent-2" role="progressbar" style="width: 75%" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <!---<p class="card-text">Worse than last week (75%)</p>--->
                                </div>
                            </div>
                            <!-- Card -->
                        </div>
                        <!-- Grid column -->

                        <!-- Grid column -->
                        <div class="col-xl-3 col-md-6 mb-4">
                            <!-- Card -->
                            <div class="card card-cascade cascading-admin-card">
                                <!-- Card Data -->
                                <div class="admin-up">
                                <i class="fas fa-balance-scale green accent-2 mr-3 z-depth-2"></i>
                                    <div class="data">
                                        <p class="text-uppercase">Profit/Loss <br> <small>(Net Received- Net given)</small> </p>
                                        <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($overall_metrics['profit_loss'], 2); ?></h4>
                                    </div>
                                </div>
                                <!-- Card content -->
                                <div class="card-body card-body-cascade">
                                    <div class="progress mb-3">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <!--<p class="card-text">Better than last week (25%)</p>-->
                                </div>
                            </div>
                            <!-- Card -->
                        </div>
                        <!-- Grid column -->

                        <!-- Grid column -->
                        <div class="col-xl-3 col-md-6 mb-0">
                            <!-- Card -->
                            <div class="card card-cascade cascading-admin-card">
                                <!-- Card Data -->
                                <div class="admin-up">
                                    <i class="fas fa-hand-holding-usd teal accent-2 mr-3 z-depth-2"></i>
                                    <div class="data">
                                        <p class="text-uppercase">Payment Received</p>
                                        <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($overall_metrics['payment_received'], 2); ?></h4>
                                    </div>
                                </div>
                                <!-- Card content -->
                                <div class="card-body card-body-cascade">
                                    <?php
                                    // Calculate progress percentage based on total revenue
                                    $total_revenue = $overall_metrics['total_revenue'] ?: 1; // Avoid division by zero
                                    $progress_percentage = ($total_revenue > 0) ? ($overall_metrics['payment_received'] / $total_revenue * 100) : 0;
                                    $progress_percentage = min(100, max(0, $progress_percentage)); // Ensure between 0 and 100
                                    ?>
                                    <div class="progress mb-3">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $progress_percentage; ?>%;" aria-valuenow="<?php echo $progress_percentage; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <small>Total Revenue: ₹<?php echo number_format($total_revenue, 2); ?></small>
                                </div>
                            </div>
                            <!-- Card -->
                        </div>
                        <!-- Grid column -->
                    </div>
                    <!-- Grid row -->

                    <div class="row">
                        <!-- Grid column -->
                        <div class="col-xl-3 col-md-6 mb-0">
                            <!-- Card -->
                            <div class="card card-cascade cascading-admin-card">
                                <!-- Card Data -->
                                <div class="admin-up">
                                <i class="fas fa-hourglass-half orange accent-2 mr-3 z-depth-2"></i>
                                    <div class="data">
                                        <p class="text-uppercase">Pending Payment</p>
                                        <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($overall_metrics['pending_payment'], 2); ?></h4>
                                    </div>
                                </div>
                                <!-- Card content -->
                                <div class="card-body card-body-cascade">
                                    <div class="progress mb-3">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <!--<p class="card-text">Better than last week (25%)</p>-->
                                </div>
                            </div>
                            <!-- Card -->
                        </div>
                        <!-- Grid column -->

                        <!-- Grid column -->
                        <div class="col-xl-3 col-md-6 mb-0">
                            <!-- Card -->
                            <div class="card card-cascade cascading-admin-card">
                                <!-- Card Data -->
                                <div class="admin-up">
                                <i class="fas fa-money-check-alt purple accent-2 mr-3 z-depth-2"></i>
                                    <div class="data">
                                        <p class="text-uppercase">Payout</p>
                                        <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($overall_metrics['payout'], 2); ?></h4>
                                    </div>
                                </div>
                                <!-- Card content -->
                                <div class="card-body card-body-cascade">
                                    <div class="progress mb-3">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <!--<p class="card-text">Better than last week (25%)</p>-->
                                </div>
                            </div>
                            <!-- Card -->
                        </div>
                        <!-- Grid column -->

                        <!-- Grid column -->
                        <div class="col-xl-3 col-md-6 mb-0">
                            <!-- Card -->
                            <div class="card card-cascade cascading-admin-card">
                                <!-- Card Data -->
                                <div class="admin-up">
                                <i class="fas fa-clock amber accent-2 mr-3 z-depth-2"></i>
                                    <div class="data">
                                        <p class="text-uppercase">Pending Payout</p>
                                        <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($overall_metrics['pending_payout'], 2); ?></h4>
                                    </div>
                                </div>
                                <!-- Card content -->
                                <div class="card-body card-body-cascade">
                                    <div class="progress mb-3">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <!--<p class="card-text">Better than last week (25%)</p>-->
                                </div>
                            </div>
                            <!-- Card -->
                        </div>
                        <!-- Grid column -->
                         <!-- Grid column -->
                          <div class="col-xl-3 col-md-6 mb-0">
                              <!-- Card -->
                              <div class="card card-cascade cascading-admin-card">
                                  <!-- Card Data -->
                                  <div class="admin-up">
                                  <i class="fas fa-chart-line cyan accent-2 mr-3 z-depth-2"></i>
                                      <div class="data">
                                          <p class="text-uppercase">Net Profit/Loss </p>
                                          <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($overall_metrics['net_profit_loss'], 2); ?></h4>
                                      </div>
                                  </div>
                                  <!-- Card content -->
                                  <div class="card-body card-body-cascade">
                                      <div class="progress mb-3">
                                          <div class="progress-bar bg-primary" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div>
                                      </div>
                                      <!--<p class="card-text">Better than last week (25%)</p>-->
                                  </div>
                              </div>
                              <!-- Card -->
                          </div>
                          <!-- Grid column -->
                    </div>
                    <!-- Grid row -->
                </section>
                <!-- Section: Intro -->
            </div>
        </div>

        <!----------Monthly Data ---------->
     <!---------------Monthly Data----------------->
<div class="card card-cascade narrower mb-5 mt-5">
    <!-- Card image -->
    <div class="view view-cascade gradient-card-header default-color mb-0" id="monthly-header">
        <?php
        $current_date = new DateTime(); // Current date (e.g., 2025-04-12)
        $year = $current_date->format('Y');
        $month = $current_date->format('m');

        // Format the month for display
        $display_date = new DateTime("$year-$month-01");
        $month_display = $display_date->format('F Y');
        $is_future_month = $display_date > $current_date;
        ?>
        <h3 class="h3-responsive mb-0 font-weight-bold">Monthly Dashboard (<?php echo $month_display; ?>)</h3>
        <!-- Arrows -->
        <div class="arrow-container">
            <i class="fas fa-arrow-left" id="monthly-left-arrow" style="position: absolute; bottom: 5px; left: 10px; cursor: pointer;"></i>
            <i class="fas fa-arrow-right" id="monthly-right-arrow" style="position: absolute; bottom: 5px; right: 10px; cursor: pointer; <?php echo $is_future_month ? 'opacity: 0.5; pointer-events: none;' : ''; ?>"></i>
        </div>
    </div>

    <!-- Card content -->
    <div class="card-body card-body-cascade" id="monthly-content">
        <?php
        // Calculate initial monthly metrics
        $start_date = sprintf('%04d-%02d-01', $year, $month);
        $end_date = sprintf('%04d-%02d-%02d', $year, $month, $display_date->format('t'));
        $monthly_metrics = calculateMetrics($con, $start_date, $end_date); // Reuse or adjust as needed

        // Default to 0 if metrics are not set
        $monthly_metrics = $monthly_metrics ?: [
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
        <section class="mt-md-4 pt-md-1 mb-5 pb-2">
            <div class="row">
                <div class="col-xl-3 col-md-6 mb-xl-0 mb-4">
                    <div class="card card-cascade cascading-admin-card">
                        <div class="admin-up">
                            <i class="fas fa-tint primary-color mr-3 z-depth-2"></i>
                            <div class="data">
                                <p class="text-uppercase">Milk Collected</p>
                                <h4 class="font-weight-bold dark-grey-text"><?php echo number_format($monthly_metrics['milk_collected'], 2); ?> L</h4>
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
                                <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($monthly_metrics['total_revenue'], 2); ?></h4>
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
                                <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($monthly_metrics['profit_loss'], 2); ?></h4>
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
                                <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($monthly_metrics['payment_received'], 2); ?></h4>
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
                                <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($monthly_metrics['pending_payment'], 2); ?></h4>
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
                                <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($monthly_metrics['payout'], 2); ?></h4>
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
                                <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($monthly_metrics['pending_payout'], 2); ?></h4>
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
                                <h4 class="font-weight-bold dark-grey-text">₹<?php echo number_format($monthly_metrics['net_profit_loss'], 2); ?></h4>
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
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const monthlyLeftArrow = document.getElementById('monthly-left-arrow');
        const monthlyRightArrow = document.getElementById('monthly-right-arrow');
        const monthlyHeader = document.getElementById('monthly-header');
        const monthlyContent = document.getElementById('monthly-content');
        let currentMonth = <?php echo $month; ?>;
        let currentYear = <?php echo $year; ?>;
        const currentDate = new Date(<?php echo strtotime($current_date->format('Y-m-d')) * 1000; ?>);
        const initialMonth = <?php echo $month; ?>;
        const initialYear = <?php echo $year; ?>;

        function updateMonthlyPeriod(month, year) {
            const display_date = new Date(year, month - 1, 1); // month is 1-based in DateTime, 0-based in JS Date
            const month_display = display_date.toLocaleString('en-US', { month: 'long', year: 'numeric' });
            const lastDay = new Date(year, month, 0).getDate();
            const startDate = `${year}-${String(month).padStart(2, '0')}-01`;
            const endDate = `${year}-${String(month).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
            const endDisplayDate = new Date(endDate);

            monthlyHeader.querySelector('h3').textContent = `Monthly Dashboard (${month_display})`;

            // AJAX call to update monthly cards
            fetch('get_monthly_metrics.php?start=' + startDate + '&end=' + endDate)
                .then(response => response.text())
                .then(html => {
                    monthlyContent.innerHTML = html;
                })
                .catch(error => console.error('Error fetching monthly data:', error));

            // Update arrow states
            const isFutureMonth = endDisplayDate > currentDate;
            monthlyRightArrow.style.opacity = isFutureMonth ? '0.5' : '1';
            monthlyRightArrow.style.pointerEvents = isFutureMonth ? 'none' : 'auto';
        }

        monthlyLeftArrow.addEventListener('click', function() {
            let newMonth = currentMonth - 1;
            let newYear = currentYear;
            if (newMonth === 0) {
                newMonth = 12;
                newYear = currentYear - 1;
            }
            currentMonth = newMonth;
            currentYear = newYear;
            updateMonthlyPeriod(currentMonth, currentYear);
        });

        monthlyRightArrow.addEventListener('click', function() {
            if (currentMonth < 12 || (currentMonth === 12 && currentYear < initialYear) || (currentMonth === initialMonth && currentYear <= initialYear)) {
                let newMonth = currentMonth + 1;
                let newYear = currentYear;
                if (newMonth > 12) {
                    newMonth = 1;
                    newYear = currentYear + 1;
                }
                currentMonth = newMonth;
                currentYear = newYear;
                updateMonthlyPeriod(currentMonth, currentYear);
            } else if (currentMonth === initialMonth && currentYear === initialYear) {
                // Loop back to current month if already at or beyond initial month
                currentMonth = initialMonth;
                currentYear = initialYear;
                updateMonthlyPeriod(currentMonth, currentYear);
            }
        });

        // Initial call to set up the monthly section
        updateMonthlyPeriod(currentMonth, currentYear);
    });
</script>
<style>
    .arrow-container {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        display: flex;
        justify-content: space-between;
        padding: 0 10px;
    }
    .fas {
        font-size: 20px;
        color: #fff;
    }
</style>
       
                    <!---------------Periodic Data----------------->
                <div class="card card-cascade narrower mb-5">
                        <!-- Card image -->
                        <div class="view view-cascade gradient-card-header default-color mb-0" id="periodic-header">
                            <?php
                                    $current_date = new DateTime(); // Current date (e.g., 2025-04-12)
                                    $year = $current_date->format('Y');
                                    $month = $current_date->format('m');
                                    $day = $current_date->format('d');
                                    $days_in_month = $current_date->format('t');

                                    // Determine the current 5-day period based on the current day
                                    $periods = [
                                        [1, 5],
                                        [6, 10],
                                        [11, 15],
                                        [16, 20],
                                        [21, 25],
                                        [26, $days_in_month]
                                    ];
                                    $current_period_index = 0;
                                    $start_day = 1;
                                    $end_day = 5;

                                    // Check for initial period or use current day
                                    foreach ($periods as $index => $period) {
                                        if ($day >= $period[0] && $day <= $period[1]) {
                                            $current_period_index = $index;
                                            $start_day = $period[0];
                                            $end_day = $period[1];
                                            break;
                                        }
                                    }
                                    $start_date = sprintf('%04d-%02d-%02d', $year, $month, $start_day);
                                    $end_date = sprintf('%04d-%02d-%02d', $year, $month, $end_day);

                                        // Format the period for display
                                        $start_display_date = new DateTime($start_date);
                                        $end_display_date = new DateTime($end_date);
                                        $start_display = $start_display_date->format('j F');
                                        $end_display = $end_display_date->format('j F, Y');
                                        $is_future_period = $end_display_date > $current_date;
                                        ?>
                            <h3 class="h3-responsive mb-0 font-weight-bold">Periodic Dashboard (<?php echo $start_display . ' - ' . $end_display; ?>)</h3>
                            <!-- Arrows -->
                            <div class="arrow-container">
                                <i class="fas fa-arrow-left" id="left-arrow" style="position: absolute; bottom: 5px; left: 10px; cursor: pointer;"></i>
                                <i class="fas fa-arrow-right" id="right-arrow" style="position: absolute; bottom: 5px; right: 10px; cursor: pointer; <?php echo $is_future_period ? 'opacity: 0.5; pointer-events: none;' : ''; ?>"></i>
                            </div>
                        </div>

                        <!-- Card content -->
                        <div class="card-body card-body-cascade" id="card-content">
                            <?php
                            // Calculate initial metrics
                            $period_metrics = calculateMetrics($con, $start_date, $end_date);

                            // Default to 0 if metrics are not set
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
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const leftArrow = document.getElementById('left-arrow');
                        const rightArrow = document.getElementById('right-arrow');
                        const header = document.getElementById('periodic-header');
                        const cardContent = document.getElementById('card-content');
                        let currentPeriodIndex = <?php echo $current_period_index; ?>;
                        const initialPeriods = <?php echo json_encode($periods); ?>;
                        let periods = [...initialPeriods]; // Create a copy to modify
                        let currentMonth = <?php echo $month; ?>;
                        let currentYear = <?php echo $year; ?>;
                        const currentDay = <?php echo $day; ?>;
                        const daysInMonth = <?php echo $days_in_month; ?>;
                        const currentDate = new Date(<?php echo strtotime($current_date->format('Y-m-d')) * 1000; ?>);
                        const initialMonth = <?php echo $month; ?>; // Store initial month for reference
                        const initialYear = <?php echo $year; ?>; // Store initial year for reference

                        function updatePeriod(index, direction) {
                            const originalIndex = index;
                            if (index < 0) {
                                // Move to previous month
                                let newMonth = currentMonth - 1;
                                let newYear = currentYear;
                                if (newMonth === 0) {
                                    newMonth = 12;
                                    newYear = currentYear - 1;
                                }
                                currentMonth = newMonth;
                                currentYear = newYear;
                                const prevDaysInMonth = new Date(currentYear, currentMonth, 0).getDate();
                                periods = [[1, 5], [6, 10], [11, 15], [16, 20], [21, 25], [26, prevDaysInMonth]];
                                index = periods.length - 1; // Start at 26-31 of previous month
                            } else if (index >= periods.length) {
                                // Move to next month or loop back to current month's start
                                if (currentMonth < initialMonth || (currentMonth === initialMonth && currentYear < initialYear)) {
                                    currentMonth = currentMonth + 1 === 13 ? 1 : currentMonth + 1;
                                    currentYear = currentMonth === 1 ? currentYear + 1 : currentYear;
                                    const nextDaysInMonth = new Date(currentYear, currentMonth, 0).getDate();
                                    periods = [[1, 5], [6, 10], [11, 15], [16, 20], [21, 25], [26, nextDaysInMonth]];
                                    index = 0; // Start at 1-5 of next month
                                } else {
                                    // Loop back to current month's first period if already in or beyond initial month
                                    currentMonth = initialMonth;
                                    currentYear = initialYear;
                                    periods = [...initialPeriods];
                                    index = 0; // Back to 1-5 of current month (April)
                                }
                            }
                            currentPeriodIndex = index;

                            const startDay = periods[currentPeriodIndex][0];
                            const endDay = periods[currentPeriodIndex][1];
                            const startDate = `${currentYear}-${String(currentMonth).padStart(2, '0')}-${String(startDay).padStart(2, '0')}`;
                            const endDate = `${currentYear}-${String(currentMonth).padStart(2, '0')}-${String(endDay).padStart(2, '0')}`;
                            const startDisplayDate = new Date(startDate);
                            const endDisplayDate = new Date(endDate);
                            const startDisplay = startDisplayDate.getDate() + ' ' + new Intl.DateTimeFormat('en-US', { month: 'long' }).format(startDisplayDate);
                            const endDisplay = endDisplayDate.getDate() + ' ' + new Intl.DateTimeFormat('en-US', { month: 'long' }).format(endDisplayDate) + ', ' + currentYear;

                            header.querySelector('h3').textContent = `Periodic Dashboard (${startDisplay} - ${endDisplay})`;

                            // AJAX call to update cards
                            fetch('get_period_metrics.php?start=' + startDate + '&end=' + endDate)
                                .then(response => response.text())
                                .then(html => {
                                    cardContent.innerHTML = html;
                                })
                                .catch(error => console.error('Error fetching data:', error));

                            // Update arrow states
                            const isFuturePeriod = endDisplayDate > currentDate;
                            rightArrow.style.opacity = isFuturePeriod ? '0.5' : '1';
                            rightArrow.style.pointerEvents = isFuturePeriod ? 'none' : 'auto';
                        }

                        leftArrow.addEventListener('click', function() {
                            updatePeriod(currentPeriodIndex - 1, 'left');
                        });

                        rightArrow.addEventListener('click', function() {
                            if (currentPeriodIndex < periods.length - 1 || (currentPeriodIndex === periods.length - 1 && currentMonth < initialMonth)) {
                                updatePeriod(currentPeriodIndex + 1, 'right');
                            }
                        });
                    });
                </script>
                <style>
                    .arrow-container {
                        position: absolute;
                        bottom: 0;
                        left: 0;
                        right: 0;
                        display: flex;
                        justify-content: space-between;
                        padding: 0 10px;
                    }
                    .fas {
                        font-size: 20px;
                        color: #fff;
                    }
                </style>
        </div>
    </main>

<?php require 'footer_inc.php'; ?>