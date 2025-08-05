<?php require 'connection_inc.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <title>MilkFlow</title>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.11.2/css/all.css">
  <!-- Bootstrap core CSS -->
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <!-- Material Design Bootstrap -->
  <link rel="stylesheet" href="css/mdb.min.css">
  <!-- DataTables.net -->
  <link rel="stylesheet" type="text/css" href="css/addons/datatables.min.css">
  <link rel="stylesheet" href="css/addons/datatables-select.min.css">
  <!-- Your custom styles (optional) -->
  <style>
    #chart-conversion .percent::after { content: none; }
    input[type="number"]::-webkit-inner-spin-button,
    input[type="number"]::-webkit-outer-spin-button {
      -webkit-appearance: none;
      margin: 0;
    }
  </style>
</head>

<body class="fixed-sn black-skin">

  <!-- Main Navigation -->
  <header>

    <!-- Sidebar navigation -->
    <div id="slide-out" class="side-nav sn-bg-4 fixed">
      <ul class="custom-scrollbar">
        <!-- Logo -->
        <li class="logo-sn waves-effect py-3">
          <div class="text-center">
            <a href="#" class="pl-0"><img src="img/logo.png"></a>
          </div>
        </li>
        <!-- Search Form -->
        <li>
          <form class="search-form" role="search">
            <div class="md-form mt-0 waves-light">
              <input type="text" class="form-control py-2" placeholder="Search">
            </div>
          </form>
        </li>
        <!-- Side navigation links -->
        <li>
    <ul class="collapsible collapsible-accordion">
        <li><a href="index.php" class="collapsible-header waves-effect"><i class="w-fa fas fa-tachometer-alt"></i>Dashboard</a></li>
        <li><a href="viewfarmer.php" class="collapsible-header waves-effect"><i class="w-fa fas fa-user-friends"></i>View Farmer</a></li>   
        <li>
            <a class="collapsible-header waves-effect arrow-r"><i class="w-fa fas fa-database"></i>Data<i class="fas fa-angle-down rotate-icon"></i></a>
            <div class="collapsible-body">
                <ul><li><a href="upload.php" class="waves-effect">Upload Data</a></li></ul>
                <ul><li><a href="viewdata.php" class="waves-effect">View Data</a></li></ul>
            </div>
        </li>
        <li><a href="report.php" class="collapsible-header waves-effect"><i class="w-fa fas fa-chart-bar"></i>Report</a></li>        
        <li><a href="farmerreport.php" class="collapsible-header waves-effect"><i class="w-fa fas fa-file-alt"></i>Farmer Report</a></li>
        <li><a href="notifications.php" class="collapsible-header waves-effect"><i class="w-fa far fa-bell"></i>Notifications</a></li>
    </ul>
</li>
      </ul>
      <div class="sidenav-bg mask-strong"></div>
    </div>
    <!-- Sidebar navigation -->

    <!-- Navbar -->
    <nav class="navbar fixed-top navbar-expand-lg scrolling-navbar double-nav">
      <!-- SideNav slide-out button -->
      <div class="float-left">
        <a href="#" data-activates="slide-out" class="button-collapse"><i class="fas fa-bars"></i></a>
      </div>
      <!-- Breadcrumb -->
      <div class="breadcrumb-dn mr-auto">
        <a href="index.php"> <p>Milk Flow</p></a>
      </div>
      <div class="d-flex change-mode">
        <div class="ml-auto mb-0 mr-3 change-mode-wrapper">
          <button class="btn btn-outline-primary btn-sm" id="dark-mode">Change Mode</button>
        </div>

        <!-- Navbar links -->
        <ul class="nav navbar-nav nav-flex-icons ml-auto">
          <!-- Dropdown for Notifications -->
           <?php
// Handle dismissal
if (isset($_GET['dismiss'])) {
  $dismiss_id = (int)$_GET['dismiss']; // Cast to integer for safety
  $update_query = "UPDATE notifications SET dismissed = 1 WHERE id = ?";
  $stmt = mysqli_prepare($con, $update_query);
  mysqli_stmt_bind_param($stmt, "i", $dismiss_id);
  $success = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  
  if ($success) {
      // Redirect to the same page without query parameters
      header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
      exit;
  } else {
      echo "Error dismissing notification: " . mysqli_error($con);
      exit;
  }
}
// Generate Notifications (only if they don’t already exist)
$current_date = date('Y-m-d');
$seven_days_ago = date('Y-m-d', strtotime('-7 days'));
$three_days_ago = date('Y-m-d', strtotime('-3 days'));

// 1. Pending Payout Alerts (> ₹2000)
// Generate Notifications
$pending_query = "
    SELECT fd.farmer_code, fd.name, (SUM(c.amount) - COALESCE(SUM(p.paid), 0)) AS balance_due
    FROM csv_data c
    LEFT JOIN payout p ON c.farmer_code = p.farmer_code
    LEFT JOIN farmer_data fd ON c.farmer_code = fd.farmer_code
    GROUP BY c.farmer_code, fd.name
    HAVING balance_due > 2000";
$pending_result = mysqli_query($con, $pending_query);

if (!$pending_result) {
    echo "Query Error: " . mysqli_error($con);
    exit;
}

while ($row = mysqli_fetch_assoc($pending_result)) {
    $message = "Farmer {$row['farmer_code']} ({$row['name']}) has ₹" . number_format($row['balance_due'], 0) . " pending payout.";
    $escaped_message = mysqli_real_escape_string($con, $message);
    
    $check_query = "SELECT id FROM notifications WHERE type = 'pending_payout' AND message = '$escaped_message'";
    $check_result = mysqli_query($con, $check_query);
    
    if (mysqli_num_rows($check_result) == 0) {
        $insert_query = "INSERT INTO notifications (type, message, time, icon) 
                         VALUES ('pending_payout', '$escaped_message', 'Recent', 'fas fa-rupee-sign')";
        mysqli_query($con, $insert_query);
    }
}

// 2. New Payment Received (last 24 hours)
$current_date = date('Y-m-d');
$payin_query = "SELECT amount, date FROM payin WHERE date >= DATE_SUB('$current_date', INTERVAL 1 DAY)";
$payin_result = mysqli_query($con, $payin_query);

while ($row = mysqli_fetch_assoc($payin_result)) {
    $message = "New payment of ₹" . number_format(round($row['amount']), 0) . " received on {$row['date']}.";
    $escaped_message = mysqli_real_escape_string($con, $message);
    $time = (new DateTime($row['date']))->diff(new DateTime())->format('%h hours ago');

    $check_query = "SELECT COUNT(*) as count FROM notifications WHERE type = 'new_payment' AND message = '$escaped_message'";
    $check_result = mysqli_query($con, $check_query);
    $existing_count = mysqli_fetch_assoc($check_result)['count'];

    if ($existing_count == 0) {
        $insert_query = "INSERT INTO notifications (type, message, time, icon, dismissed) 
                         VALUES ('new_payment', '$escaped_message', '$time', 'far fa-money-bill-alt', 0)";
        mysqli_query($con, $insert_query);
    }
}

// 3. Milk Collection Anomalies (no submission in 3 days)
$three_days_ago = date('Y-m-d', strtotime('-3 days'));
$milk_query = "SELECT fd.farmer_code, fd.name 
               FROM farmer_data fd
               LEFT JOIN csv_data c ON fd.farmer_code = c.farmer_code AND c.date > '$three_days_ago'
               WHERE c.farmer_code IS NULL";
$milk_result = mysqli_query($con, $milk_query);

while ($row = mysqli_fetch_assoc($milk_result)) {
    $farmer_code = $row['farmer_code'];
    
    // Check if an active notification already exists for this farmer
    $check_query = "SELECT COUNT(*) as count FROM notifications 
                    WHERE type = 'milk_anomaly' AND farmer_code = '$farmer_code' AND dismissed = 0";
    $check_result = mysqli_query($con, $check_query);
    $existing_count = mysqli_fetch_assoc($check_result)['count'];

    if ($existing_count == 0) {
        // No active notification exists, create a new one
        $message = "Farmer {$row['farmer_code']} ({$row['name']}) hasn’t submitted milk since $three_days_ago.";
        $escaped_message = mysqli_real_escape_string($con, $message);

        $insert_query = "INSERT INTO notifications (type, message, time, icon, dismissed, farmer_code) 
                         VALUES ('milk_anomaly', '$escaped_message', '3 days', 'fas fa-tint', 0, '$farmer_code')";
        mysqli_query($con, $insert_query);
    }
}
// 4. Overdue Payments (> 7 days)
// 4. Overdue Payments (> 7 days)
$seven_days_ago = date('Y-m-d', strtotime('-7 days'));
$overdue_query = "SELECT c.farmer_code, fd.name, MAX(c.date) AS last_collection
                  FROM csv_data c
                  LEFT JOIN payout p ON c.farmer_code = p.farmer_code AND p.date >= c.date
                  LEFT JOIN farmer_data fd ON c.farmer_code = fd.farmer_code
                  WHERE c.date <= '$seven_days_ago' AND p.farmer_code IS NULL
                  GROUP BY c.farmer_code, fd.name";
$overdue_result = mysqli_query($con, $overdue_query);

while ($row = mysqli_fetch_assoc($overdue_result)) {
    $farmer_code = $row['farmer_code'];
    
    // Check if an active notification already exists for this farmer
    $check_query = "SELECT id FROM notifications 
                    WHERE type = 'overdue_payment' AND farmer_code = '$farmer_code' AND dismissed = 0";
    $check_result = mysqli_query($con, $check_query);
    $existing_notification = mysqli_fetch_assoc($check_result);

    $message = "Payment to Farmer {$row['farmer_code']} ({$row['name']}) overdue since {$row['last_collection']}.";
    $escaped_message = mysqli_real_escape_string($con, $message);
    $time = (new DateTime($row['last_collection']))->diff(new DateTime())->format('%d days ago');

    if ($existing_notification) {
        // Update the existing notification
        $notification_id = $existing_notification['id'];
        $update_query = "UPDATE notifications 
                         SET message = '$escaped_message', time = '$time', created_at = NOW()
                         WHERE id = $notification_id";
        mysqli_query($con, $update_query);
    } else {
        // Create a new notification
        $insert_query = "INSERT INTO notifications (type, message, time, icon, dismissed, farmer_code) 
                         VALUES ('overdue_payment', '$escaped_message', '$time', 'fas fa-exclamation-triangle', 0, '$farmer_code')";
        mysqli_query($con, $insert_query);
    }
}

// 5. Low Payment Received (last 7 days)
$revenue_query = "SELECT SUM(amount) AS total_revenue FROM csv_data WHERE date BETWEEN '$seven_days_ago' AND '$current_date'";
$revenue_result = mysqli_query($con, $revenue_query);
$revenue_row = mysqli_fetch_assoc($revenue_result);
$total_revenue = round($revenue_row['total_revenue'] ?? 0);

$payin_total_query = "SELECT SUM(amount) AS total_received FROM payin WHERE date BETWEEN '$seven_days_ago' AND '$current_date'";
$payin_total_result = mysqli_query($con, $payin_total_query);
$payin_total_row = mysqli_fetch_assoc($payin_total_result);
$total_received = round($payin_total_row['total_received'] ?? 0);

if ($total_received < $total_revenue * 0.5) {
    $message = "Only ₹" . number_format($total_received, 0) . " received against ₹" . number_format($total_revenue, 0) . " revenue (last 7 days).";
    $escaped_message = mysqli_real_escape_string($con, $message);

    $check_query = "SELECT COUNT(*) as count FROM notifications WHERE type = 'low_payment' AND message = '$escaped_message'";
    $check_result = mysqli_query($con, $check_query);
    $existing_count = mysqli_fetch_assoc($check_result)['count'];

    if ($existing_count == 0) {
        $insert_query = "INSERT INTO notifications (type, message, time, icon, dismissed) 
                         VALUES ('low_payment', '$escaped_message', 'Recent', 'fas fa-exclamation-circle', 0)";
        mysqli_query($con, $insert_query);
    }
}

// 6. Advance Payment Warning (last 24 hours)
$advance_query = "SELECT farmer_code, paid, date, balance_after_payment 
                  FROM payout 
                  WHERE balance_after_payment < 0 AND date >= DATE_SUB('$current_date', INTERVAL 1 DAY)";
$advance_result = mysqli_query($con, $advance_query);

while ($row = mysqli_fetch_assoc($advance_result)) {
    // Convert balance_after_payment from paise to rupees (if stored in paise)
    $balance_in_rupees = $row['balance_after_payment']; // e.g., -50 paise = -0.50 rupees
    
    // Only trigger notification if the advance is more than ₹1 (100 paise)
    if (abs($balance_in_rupees) >= 1) {
        $message = "₹" . number_format(abs($balance_in_rupees), 2) . " advance paid to Farmer {$row['farmer_code']} on {$row['date']}.";
        $escaped_message = mysqli_real_escape_string($con, $message);
        $time = (new DateTime($row['date']))->diff(new DateTime())->format('%h hours ago');

        $check_query = "SELECT COUNT(*) as count FROM notifications WHERE type = 'advance_payment' AND message = '$escaped_message'";
        $check_result = mysqli_query($con, $check_query);
        $existing_count = mysqli_fetch_assoc($check_result)['count'];

        if ($existing_count == 0) {
            $insert_query = "INSERT INTO notifications (type, message, time, icon, dismissed) 
                             VALUES ('advance_payment', '$escaped_message', '$time', 'fas fa-arrow-up', 0)";
            mysqli_query($con, $insert_query);
        }
    }
}

// Fetch active notifications
$notifications_query = "SELECT id, message, time, icon FROM notifications WHERE dismissed = 0 ORDER BY created_at DESC";
$notifications_result = mysqli_query($con, $notifications_query);
$notifications = [];
while ($row = mysqli_fetch_assoc($notifications_result)) {
    $notifications[] = $row;
}
$notification_count = count($notifications);
?>

<!-- HTML for Notification Dropdown -->
<li class="nav-item dropdown notifications-nav">
    <a class="nav-link dropdown-toggle waves-effect" id="navbarDropdownMenuLink" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <span class="badge red"><?php echo $notification_count; ?></span>
        <i class="fas fa-bell"></i>
        <span class="d-none d-md-inline-block">Notifications</span>
    </a>
    <div class="dropdown-menu dropdown-primary" aria-labelledby="navbarDropdownMenuLink" style="max-height: 400px; overflow-y: auto; width: 350px;">
        <?php if ($notification_count > 0) { ?>
            <?php foreach ($notifications as $notif) { ?>
                <a class="dropdown-item" href="?dismiss=<?php echo $notif['id']; ?>" style="white-space: normal; padding: 10px;">
                    <i class="<?php echo $notif['icon']; ?> mr-2" aria-hidden="true"></i>
                    <span style="display: inline-block; width: 80%;"><?php echo htmlspecialchars($notif['message']); ?></span>
                    <span class="float-right" style="width: 20%; text-align: right;">
                        <i class="far fa-clock" aria-hidden="true"></i> <?php echo $notif['time']; ?>
                    </span>
                </a>
            <?php } ?>
        <?php } else { ?>
            <a class="dropdown-item" href="#">No new notifications</a>
        <?php } ?>
    </div>
</li>
          <li class="nav-item">
            <a href="payin.php" class="nav-link waves-effect">
              <i class="fas fa-hand-holding-usd"></i> <span class="clearfix d-none d-sm-inline-block">Received</span></a>
          </li>
          <li class="nav-item">
          <span class="clearfix" data-toggle="modal" data-target="#modalLoginAvatarDemo">
            <a href="#" class="nav-link waves-effect"> <i class="fas fa-wallet"></i> Pay  </a>         
           </span>
          </li>
        </ul>
        <!-- Navbar links -->
      </div>
    </nav>
    <!-- Navbar -->
  </header>
  <!-- Main Navigation -->

  <!-- Modal Form Login with Avatar Demo -->
  <div class="modal fade" id="modalLoginAvatarDemo" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog cascading-modal modal-avatar modal-sm" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <img src="uploads/payment.jpeg" class="rounded-circle img-fluid">
        </div>
        <div class="modal-body text-center mb-1">
          <h5 class="mt-1 mb-2">Payment</h5>
          <div class="md-form ml-0 mr-0">
            <input type="number" id="form1" class="form-control ml-0" required>
            <label for="form1" class="ml-0">Enter Farmer Code</label>
          </div>
          <div class="text-center mt-4">
            <a id="payoutLink" href="payout.php?farmer_code="><button type="button" class="btn btn-cyan mt-1" onclick="redirectToPayout()">Go<i class="fas fa-sign-in-alt ml-1"></i></button></a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Modal Form Login with Avatar Demo -->

  <script>
    function redirectToPayout() {
      const farmerCode = document.getElementById('form1').value;
      if (farmerCode === '' || farmerCode <= 0) {
        alert('Please enter a valid farmer code.');
        return;
      }
      const payoutLink = document.getElementById('payoutLink');
      payoutLink.href = `payout.php?farmer_code=${farmerCode}`;
      window.location.href = payoutLink.href;
    }
  </script>

            </div>
            <!-- Content -->
          </div>
        </div>
        <!-- Modal Form Login with Avatar Demo -->