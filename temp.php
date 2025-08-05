<?php
require 'connection_inc.php';

// Step 1: Find all active overdue_payment notifications and group by farmer_code
$query = "SELECT farmer_code, id, created_at 
          FROM notifications 
          WHERE type = 'overdue_payment' AND dismissed = 0 
          ORDER BY farmer_code, created_at DESC";
$result = mysqli_query($con, $query);

if (!$result) {
    echo "Error fetching notifications: " . mysqli_error($con);
    exit;
}

$current_farmer_code = null;
$keep_id = null;
$updated_count = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $farmer_code = $row['farmer_code'];
    $notification_id = $row['id'];

    // If this is a new farmer_code, keep the first (most recent) notification
    if ($farmer_code !== $current_farmer_code) {
        $current_farmer_code = $farmer_code;
        $keep_id = $notification_id;
        echo "Keeping notification ID $keep_id for farmer $farmer_code<br>";
    } else {
        // For subsequent notifications for the same farmer, mark as dismissed
        if ($notification_id != $keep_id) {
            $delete_query = "DELETE FROM notifications WHERE id = $notification_id";
            $delete_result = mysqli_query($con, $delete_query);
            if ($delete_result) {
                $updated_count++;
                echo "Deleted notification ID $notification_id for farmer $farmer_code<br>";
            } else {
                echo "Failed to delete notification ID $notification_id: " . mysqli_error($con) . "<br>";
            }
        }
    }
}

echo "Total notifications marked as dismissed: $updated_count<br>";

mysqli_close($con);
?>