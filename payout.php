<?php
require 'header_inc.php';

// Get the farmer_code from the GET parameter
$farmer_code = isset($_GET['farmer_code']) ? intval($_GET['farmer_code']) : 0;
// Validate farmer_code
if ($farmer_code <= 0) {
    echo '<p>Invalid farmer code.</p>';
    exit;
}
// Fetch farmer details
$query = "SELECT * FROM farmer_data WHERE farmer_code = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $farmer_code);
$stmt->execute();
$result = $stmt->get_result();
$farmer = $result->fetch_assoc();
$stmt->close();

if (!$farmer) {
    echo '<p>Farmer not found.</p>';
    exit;
}

// Calculate total revenue from csv_data
$query = "SELECT SUM(amount) as total_revenue FROM csv_data WHERE farmer_code = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $farmer_code);
$stmt->execute();
$result = $stmt->get_result();
$total_revenue = $result->fetch_assoc()['total_revenue'] ?? 0;
$stmt->close();

// Get total paid from payout table
$query = "SELECT SUM(paid) as total_paid FROM payout WHERE farmer_code = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $farmer_code);
$stmt->execute();
$result = $stmt->get_result();
$total_paid = $result->fetch_assoc()['total_paid'] ?? 0;
$stmt->close();

// Calculate balance due
$balance_due = $total_revenue - $total_paid;

// Handle payment form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['edit_id']) && isset($_POST['amount'])) {
    $amount = floatval($_POST['amount']);
    $date = isset($_POST['payment_date']) && !empty($_POST['payment_date']) ? $_POST['payment_date'] : date('Y-m-d');
    $payment_type = isset($_POST['payment_type']) ? $_POST['payment_type'] : 'daily';
    $from_date = '';
    $to_date = '';

    // Debug: Log the received POST data
    error_log("Raw POST Data: " . print_r($_POST, true));

    // Set from_date and to_date based on payment type
    if ($payment_type === 'daily') {
        $from_date = isset($_POST['date_daily']) && !empty($_POST['date_daily']) ? $_POST['date_daily'] : '';
        $to_date = $from_date; // For Daily, to_date matches from_date
        if (empty($from_date)) {
            $error = "Please select a date for Daily payment.";
        }
    } elseif ($payment_type === 'periodic') {
        $from_date = isset($_POST['from_date']) && !empty($_POST['from_date']) ? $_POST['from_date'] : '';
        $to_date = isset($_POST['to_date']) && !empty($_POST['to_date']) ? $_POST['to_date'] : '';
        if (empty($from_date) || empty($to_date)) {
            $error = "Please select both From Date and To Date for Periodic payment.";
        } elseif ($from_date > $to_date) {
            $error = "From date cannot be after To date.";
        }
    }

    // Additional debug after processing
    error_log("Processed - Payment Type: $payment_type, From Date: $from_date, To Date: $to_date, Payment Date: $date");

    if ($amount <= 0) {
        $error = "Please enter a valid amount.";
    } elseif (!isset($error) && ($payment_type === 'periodic' || $payment_type === 'daily')) {
        // Calculate total revenue up to today (already calculated as $total_revenue)
        $total_balance = $total_revenue;

        // Calculate total paid up to the payment date (before the current payment)
        $query = "SELECT SUM(paid) as total_paid FROM payout WHERE farmer_code = ? AND date <= ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("is", $farmer_code, $date);
        $stmt->execute();
        $result = $stmt->get_result();
        $total_paid = $result->fetch_assoc()['total_paid'] ?? 0;
        $stmt->close();

        // Calculate balance remaining at the time of payment (before the current payment)
        $balance_remaining = $total_balance - $total_paid;

        // Calculate balance after the current payment
        $balance_after_payment = $total_balance - ($total_paid + $amount);

        // Insert payment record into payout table
        $query = "INSERT INTO payout (farmer_code, paid, date, total_balance, balance_remaining, balance_after_payment, from_date, to_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $con->prepare($query);
        $stmt->bind_param("idsddsss", $farmer_code, $amount, $date, $total_balance, $balance_remaining, $balance_after_payment, $from_date, $to_date);
        if ($stmt->execute()) {
            $success = $amount > $balance_due 
                ? "Payment of $amount recorded successfully (including " . number_format($amount - $balance_due, 2) . " in advance)." 
                : "Payment of $amount recorded successfully.";
            echo "<script>alert('$success'); window.location.href='payout.php?farmer_code=$farmer_code&success=" . urlencode($success) . "';</script>";
            exit;
        } else {
            $error = "Error recording payment: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle edit mode
$edit_id = isset($_GET['edit_id']) ? intval($_GET['edit_id']) : 0;
$edit_record = null;
$edit_payment_type = 'daily'; // Default to daily

if ($edit_id > 0) {
    $query = "SELECT * FROM payout WHERE id = ? AND farmer_code = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("ii", $edit_id, $farmer_code);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_record = $result->fetch_assoc();
    $stmt->close();

    // Determine payment type based on from_date and to_date
    if ($edit_record && $edit_record['from_date'] !== $edit_record['to_date']) {
        $edit_payment_type = 'periodic';
    }

    // Debug: Log edit attempt
    error_log("Edit attempt for edit_id: $edit_id, farmer_code: $farmer_code, Record: " . print_r($edit_record, true));
}

if ($edit_id > 0 && !$edit_record) {
    $error = "Record not found for the selected farmer.";
}

// Handle form submission for edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $edit_id = intval($_POST['edit_id']);
    $paid = floatval($_POST['paid']);
    $date = $_POST['date'];
    $payment_type = isset($_POST['payment_type']) ? $_POST['payment_type'] : 'daily';
    $from_date = '';
    $to_date = '';

    // Debug: Log edit submission
    error_log("Edit submission - edit_id: $edit_id, paid: $paid, date: $date, payment_type: $payment_type, from_date: $from_date, to_date: $to_date");

    // Set from_date and to_date based on payment type
    if ($payment_type === 'daily') {
        $from_date = isset($_POST['date_daily']) && !empty($_POST['date_daily']) ? $_POST['date_daily'] : '';
        $to_date = $from_date; // For Daily, to_date matches from_date
        if (empty($from_date)) {
            $error = "Please select a date for Daily payment.";
        }
    } elseif ($payment_type === 'periodic') {
        $from_date = isset($_POST['from_date']) && !empty($_POST['from_date']) ? $_POST['from_date'] : '';
        $to_date = isset($_POST['to_date']) && !empty($_POST['to_date']) ? $_POST['to_date'] : '';
        if (empty($from_date) || empty($to_date)) {
            $error = "Please select both From Date and To Date for Periodic payment.";
        } elseif ($from_date > $to_date) {
            $error = "From date cannot be after To date.";
        }
    }

    if ($paid <= 0) {
        $error = "Please enter a valid amount.";
    } elseif (!isset($error)) {
        $query = "UPDATE payout SET paid = ?, date = ?, from_date = ?, to_date = ? WHERE id = ? AND farmer_code = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("dssssi", $paid, $date, $from_date, $to_date, $edit_id, $farmer_code);
        if ($stmt->execute()) {
            $success = "Record updated successfully.";
            echo "<script>alert('$success'); window.location.href='payout.php?farmer_code=$farmer_code';</script>";
            exit;
        } else {
            $error = "Error updating record: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch payment history
$query = "SELECT * FROM payout WHERE farmer_code = ? ORDER BY date DESC";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $farmer_code);
$stmt->execute();
$result = $stmt->get_result();
$payments = [];
while ($row = $result->fetch_assoc()) {
    $payments[] = $row;
}
$stmt->close();
?>
<main>
    <div class="container-fluid">
        <?php if (isset($success)) { ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php } ?>
        <?php if (isset($error)) { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>
        <div class="card">
            <div class="card-body">
                <!-- Title -->
                <h4 class="card-title"><strong>Payout</strong></h4> 

            <div class="row">
                <div class="col-md-6">
                    <div>Farmer code: <?php echo htmlspecialchars($farmer_code); ?></div>
                    <div>Farmer Name: <?php echo htmlspecialchars($farmer['name'] ?? 'Unknown Farmer'); ?></div>
                    <div>Total Amount: <?php echo number_format($total_revenue, 2); ?></div>
                    <div>Total Amount (rounded): <?php echo number_format(round($total_revenue), 0); ?></div>
                    <div>Total Paid: <?php echo number_format(round($total_paid), 0); ?></div>
                    <div>Balance Due: <?php echo number_format(round($balance_due), 0); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Revenue Summary</h5>
                            <form id="summaryForm" target="summaryIframe" method="POST" action="summary_calc.php">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="md-form">
                                            <input type="date" name="summary_from_date" class="form-control" required>
                                            <label>From Date</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">                                
                                        <div class="md-form">
                                            <input type="date" name="summary_to_date" class="form-control" required>
                                            <label>To Date</label>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="farmer_code" value="<?php echo htmlspecialchars($farmer_code); ?>">
                                <button type="submit" class="btn purple-gradient btn-rounded waves-effect waves-light float-right" name="get_summary" onclick="submitSummary()">Get Summary</button>
                            </form>
                            <div id="milkSummaryResult" class="mt-2" style="display: none;">Total Milk Amount: <span id="totalAmount">0</span></div>
                            <iframe name="summaryIframe" id="summaryIframe" style="display: none;"></iframe>
                            <script>
                                function submitSummary() {
                                    const iframe = document.getElementById('summaryIframe');
                                    iframe.onload = function() {
                                        const response = iframe.contentDocument.body.textContent.trim();
                                        console.log('Iframe response:', response); // Debug log
                                        const totalAmount = parseFloat(response) || 0;
                                        document.getElementById('totalAmount').textContent = number_format(round(totalAmount), 0);
                                        document.getElementById('milkSummaryResult').style.display = 'block';
                                    };
                                    return true; // Allow form submission to the iframe
                                }

                                // Polyfill for number_format and round
                                function number_format(number, decimals) {
                                    return number.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
                                }
                                function round(number) {
                                    return Math.round(number);
                                }
                            </script>
                                  

                        </div>
                    </div>
                </div>
            </div>
                <hr><h5>Pay</h5><hr>


                <?php if (!$edit_id) { ?>
                    <!-- Payment Form (hidden when editing) -->
                    <form action="" method="POST" enctype="multipart/form-data" onsubmit="return confirmAdvancePayment(<?php echo round($balance_due); ?>)">
                        <div class="row">  
                            <div class="col-md-6"> 
                                <div class="md-form">            
                                    <input type="number" step="1" id="amount" name="amount" class="form-control" oninput="checkAdvance(<?php echo round($balance_due); ?>)" required>
                                    <label for="amount" class="">Enter Amount to Pay</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="md-form">
                                    <input type="date" id="payment_date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                    <label for="payment_date" class="">Payment Date</label>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Type Section -->
                        <div id="paymentTypeSection" class="md-form mt-4" style="display: block;">
                            <div><h5 class="font-weight-bold" style="color: #333;">Payment Type</h5></div>
                            <div class="row">
                                <div class="col-md-4">
                                    <input class="form-check-input" type="radio" id="daily" name="payment_type" value="daily" onchange="toggleDateFields()">
                                    <label class="form-check-label" for="daily" style="font-size: 1em; color: #444; margin-right: 20px;">Daily</label>
                                </div>
                                <div class="col-md-4">     
                                    <input class="form-check-input" type="radio" id="periodic" name="payment_type" value="periodic" onchange="toggleDateFields()">
                                    <label class="form-check-label" for="periodic" style="font-size: 1em; color: #444;">Periodic</label>
                                </div>
                            </div>
                            <br>
                            <div id="dailyRow" style="display: none; margin-top: 10px;">
                                <div style="display: flex; gap: 10px;">
                                    <div class="md-form" style="flex: 1;">
                                        <input type="date" id="daily_date" name="date_daily" class="form-control">
                                        <label for="daily_date" class="">Date</label>
                                    </div>
                                    <div style="flex: 1;"></div> <!-- Blank column -->
                                </div>
                            </div>
                            <div id="periodicRow" style="display: none; margin-top: 10px;">
                                <div style="display: flex; gap: 10px;">
                                    <div class="md-form" style="flex: 1;">
                                        <input type="date" id="from_date_periodic" name="from_date" class="form-control">
                                        <label for="from_date_periodic" class="">From Date</label>
                                    </div>
                                    <div class="md-form" style="flex: 1;">
                                        <input type="date" id="to_date_periodic" name="to_date" class="form-control">
                                        <label for="to_date_periodic" class="">To Date</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Advance Payment Section -->
                        <div id="advanceSection" class="mt-4" style="display: none;"></div>

                        <div class="float-right">
                            <button type="submit" class="btn purple-gradient btn-rounded waves-effect waves-light">Pay</button>
                        </div>
                    </form>
                <?php } ?>
                <?php if ($edit_id > 0 && $edit_record) { ?>
                    <!-- Edit Form (shown when editing) -->
                    <div class="card mt-4">
                        <div class="card-body">
                            <h4 class="card-title">Edit Payment Record</h4>
                            <form action="" method="POST" onsubmit="">
                                <input type="hidden" name="edit_id" value="<?php echo $edit_id; ?>">
                                <div class="md-form">
                                    <input type="number" step="1" name="paid" class="form-control" value="<?php echo htmlspecialchars($edit_record['paid']); ?>" onchange="checkEditAdvance(<?php echo round($balance_due); ?>)" required>
                                    <label>Amount Paid</label>
                                </div>
                                <div class="md-form">
                                    <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($edit_record['date'] ? (new DateTime($edit_record['date']))->format('Y-m-d') : ''); ?>" required>
                                    <label>Payment Date</label>
                                </div>

                                <!-- Payment Type Section for Edit -->
                                <div id="editPaymentTypeSection" class="md-form mt-4" style="display: <?php echo ($edit_record['payment_type'] !== 'advance') ? 'block' : 'none'; ?>;">
                                    <div><h5 class="font-weight-bold" style="color: #333;">Payment Type</h5></div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <input class="form-check-input" type="radio" id="edit_daily" name="payment_type" value="daily" onchange="toggleEditDateFields()" <?php echo $edit_payment_type === 'daily' ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="edit_daily" style="font-size: 1em; color: #444; margin-right: 20px;">Daily</label>
                                        </div>
                                        <div class="col-md-4">     
                                            <input class="form-check-input" type="radio" id="edit_periodic" name="payment_type" value="periodic" onchange="toggleEditDateFields()" <?php echo $edit_payment_type === 'periodic' ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="edit_periodic" style="font-size: 1em; color: #444;">Periodic</label>
                                        </div>
                                    </div>
                                    <br>
                                    <div id="edit_dailyRow" style="display: <?php echo $edit_payment_type === 'daily' ? 'block' : 'none'; ?>; margin-top: 10px;">
                                        <div style="display: flex; gap: 10px;">
                                            <div class="md-form" style="flex: 1;">
                                                <input type="date" id="edit_daily_date" name="date_daily" class="form-control" value="<?php echo htmlspecialchars($edit_record['from_date'] ? (new DateTime($edit_record['from_date']))->format('Y-m-d') : ''); ?>">
                                                <label for="edit_daily_date" class="">Date</label>
                                            </div>
                                            <div style="flex: 1;"></div> <!-- Blank column -->
                                        </div>
                                    </div>
                                    <div id="edit_periodicRow" style="display: <?php echo $edit_payment_type === 'periodic' ? 'block' : 'none'; ?>; margin-top: 10px;">
                                        <div style="display: flex; gap: 10px;">
                                            <div class="md-form" style="flex: 1;">
                                                <input type="date" id="edit_from_date_periodic" name="from_date" class="form-control" value="<?php echo htmlspecialchars($edit_record['from_date'] ? (new DateTime($edit_record['from_date']))->format('Y-m-d') : ''); ?>">
                                                <label for="edit_from_date_periodic" class="">From Date</label>
                                            </div>
                                            <div class="md-form" style="flex: 1;">
                                                <input type="date" id="edit_to_date_periodic" name="to_date" class="form-control" value="<?php echo htmlspecialchars($edit_record['to_date'] ? (new DateTime($edit_record['to_date']))->format('Y-m-d') : ''); ?>">
                                                <label for="edit_to_date_periodic" class="">To Date</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Advance Payment Section for Edit -->
                              
                                <button type="submit" class="btn purple-gradient btn-rounded waves-effect waves-light">Update</button>
                                <a href="?farmer_code=<?php echo $farmer_code; ?>" class="btn btn-secondary">Cancel</a>
                            </form>
                        </div>
                    </div>
                <?php } ?>

        <script>
            function confirmAdvancePayment(balanceDue) {
                const amount = parseInt(document.getElementById('amount')?.value || 0);
                if (amount > balanceDue) {
                    return confirm(`You're paying ${number_format(amount - balanceDue, 0)} in advance. Do you want to proceed?`);
                }
                return true;
            }

            function checkAdvance(balanceDue) {
                const amount = parseInt(document.getElementById('amount')?.value || 0);
                const paymentTypeSection = document.getElementById('paymentTypeSection');
                const advanceSection = document.getElementById('advanceSection');

                // Ensure elements are found
                if (!paymentTypeSection || !advanceSection) {
                    console.error('Required sections not found in DOM');
                    return;
                }

                if (amount > balanceDue && amount > 0) {
                    const advanceAmount = amount - balanceDue;
                    paymentTypeSection.style.display = 'none'; // Hide payment type section
                    advanceSection.style.display = 'block'; // Show advance section
                    advanceSection.innerHTML = `<p>You're paying Rs.${number_format(advanceAmount, 0)} in advance.</p>`;
                } else {
                    paymentTypeSection.style.display = 'block'; // Show payment type section
                    advanceSection.style.display = 'none'; // Hide advance section
                    advanceSection.innerHTML = '';
                }
            }


            function toggleDateFields() {
                const dailyRadio = document.getElementById('daily');
                const periodicRadio = document.getElementById('periodic');
                const dailyRow = document.getElementById('dailyRow');
                const periodicRow = document.getElementById('periodicRow');
                const dailyDate = document.getElementById('daily_date');
                const fromDatePeriodic = document.getElementById('from_date_periodic');
                const toDatePeriodic = document.getElementById('to_date_periodic');

                if (dailyRadio.checked) {
                    dailyRow.style.display = 'block';
                    periodicRow.style.display = 'none';
                    dailyDate.required = true;
                    fromDatePeriodic.required = false;
                    toDatePeriodic.required = false;
                } else if (periodicRadio.checked) {
                    dailyRow.style.display = 'none';
                    periodicRow.style.display = 'block';
                    dailyDate.required = false;
                    fromDatePeriodic.required = true;
                    toDatePeriodic.required = true;
                } else {
                    dailyRow.style.display = 'none';
                    periodicRow.style.display = 'none';
                    dailyDate.required = false;
                    fromDatePeriodic.required = false;
                    toDatePeriodic.required = false;
                }
            }
            function toggleEditDateFields() {
                const dailyRadio = document.getElementById('edit_daily');
                const periodicRadio = document.getElementById('edit_periodic');
                const dailyRow = document.getElementById('edit_dailyRow');
                const periodicRow = document.getElementById('edit_periodicRow');
                const dailyDate = document.getElementById('edit_daily_date');
                const fromDatePeriodic = document.getElementById('edit_from_date_periodic');
                const toDatePeriodic = document.getElementById('edit_to_date_periodic');
                const paymentDate = document.querySelector('input[name="date"]');

                if (dailyRadio.checked) {
                    dailyRow.style.display = 'block';
                    periodicRow.style.display = 'none';
                    dailyDate.required = true;
                    fromDatePeriodic.required = false;
                    toDatePeriodic.required = false;
                    if (!dailyDate.value && paymentDate.value) {
                        dailyDate.value = paymentDate.value;
                    }
                } else if (periodicRadio.checked) {
                    dailyRow.style.display = 'none';
                    periodicRow.style.display = 'block';
                    dailyDate.required = false;
                    fromDatePeriodic.required = true;
                    toDatePeriodic.required = true;
                }
            }
            function validateAndConfirm(form, message) {
                const dailyRadio = document.getElementById('edit_daily');
                const periodicRadio = document.getElementById('edit_periodic');
                const dailyDate = document.getElementById('edit_daily_date');
                const fromDatePeriodic = document.getElementById('edit_from_date_periodic');
                const toDatePeriodic = document.getElementById('edit_to_date_periodic');

                if (dailyRadio.checked && !dailyDate.value) {
                    alert('Please select a date for Daily payment.');
                    dailyDate.focus();
                    return false;
                } else if (periodicRadio.checked && (!fromDatePeriodic.value || !toDatePeriodic.value)) {
                    alert('Please select both From Date and To Date for Periodic payment.');
                    if (!fromDatePeriodic.value) fromDatePeriodic.focus();
                    else toDatePeriodic.focus();
                    return false;
                } else if (periodicRadio.checked && fromDatePeriodic.value && toDatePeriodic.value && fromDatePeriodic.value > toDatePeriodic.value) {
                    alert('From date cannot be after To date.');
                    fromDatePeriodic.focus();
                    return false;
                }
                return confirm(message);
            }

            // Initialize on page load
            document.addEventListener('DOMContentLoaded', function() {
                checkAdvance(<?php echo round($balance_due); ?>);
                toggleDateFields();
                if (document.getElementById('edit_daily')) {
                    checkEditAdvance(<?php echo round($balance_due); ?>);
                    toggleEditDateFields();
                }
            });
            // Polyfill for number_format
            function number_format(number, decimals) {
                return number.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
            }

            // Initialize on page load
            document.addEventListener('DOMContentLoaded', function() {
                checkAdvance(<?php echo round($balance_due); ?>);
            });
        </script> 
<br /><br /><hr>
<h4 class="mt-4 card-title">History</h4>
            <div class="table-responsive">
                <table class="table table-striped" id="uploadSummaryTable">
                    <!-- Table head -->
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Amount Paid</th>
                            <th>Total Amount at Time</th>
                            <th>Balance Remaining at Time</th>
                            <th>Balance After Payment</th>
                            <th>From Date</th>
                            <th>To Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>           
                        <?php if (count($payments) > 0) { ?>
                            <?php foreach ($payments as $index => $payment) { ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <?php 
                                        $paymentDate = new DateTime($payment['date']);
                                        echo $paymentDate->format('d-M-y');
                                        ?>
                                    </td>
                                    <td><?php echo number_format(round($payment['paid']), 0); ?></td>
                                    <td><?php echo number_format(round($payment['total_balance']), 0); ?></td>
                                    <td><?php echo number_format(round($payment['balance_remaining']), 0); ?></td>
                                    <td>
                                        <?php 
                                        $balance_after_payment = round($payment['balance_after_payment']);
                                        echo number_format($balance_after_payment, 0); 
                                        if ($balance_after_payment < 0) {
                                            echo " (in advance)";
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $fromDate = trim($payment['from_date']);
                                        echo ($fromDate && $fromDate !== '00' && $fromDate !== '0000-00-00') ? (new DateTime($fromDate))->format('d-M-y') : 'NA';
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $toDate = trim($payment['to_date']);
                                        echo ($toDate && $toDate !== '00' && $toDate !== '0000-00-00') ? (new DateTime($toDate))->format('d-M-y') : 'NA';
                                        ?>
                                    </td>
                                    <td>
                                        <a href="?farmer_code=<?php echo $farmer_code; ?>&edit_id=<?php echo $payment['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <a href="?farmer_code=<?php echo $farmer_code; ?>&delete_id=<?php echo $payment['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this record?');">Delete</a>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="9">No payment history available.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                    <!-- Table body -->
                </table>
            </div>
<?php
// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $query = "DELETE FROM payout WHERE id = ? AND farmer_code = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("ii", $delete_id, $farmer_code);
    if ($stmt->execute()) {
        $success = "Record deleted successfully.";
        echo "<script>alert('$success'); window.location.href='payout.php?farmer_code=$farmer_code';</script>";
        exit;
    } else {
        $error = "Error deleting record: " . $stmt->error;
    }
    $stmt->close();
}
?>
            </div>
        </div>
    </div>
</main>
<?php require 'footer_inc.php'; ?>
