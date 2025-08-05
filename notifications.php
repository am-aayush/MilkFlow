<?php require 'header_inc.php'; ?>

<!-- Main layout -->
<main>
    <div class="container-fluid">
        <!-- Section: Notifications -->
        <section class="section card mb-5">
            <div class="card-body">
                <h4 class="mb-4">All Notifications</h4>
                <div class="table-responsive">
                    <!-- DataTable for Notifications -->
                    <table id="notificationsTable" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Type</th>
                                <th>Message</th>
                                <th>Time</th>
                                <th>Icon</th>
                                <th>Status</th>
                                <th>Created At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Fetch all notifications (active and dismissed)
                            $query = "SELECT id, type, message, time, icon, dismissed, created_at 
                                    FROM notifications 
                                    ORDER BY created_at DESC";
                            $result = mysqli_query($con, $query);

                            while ($row = mysqli_fetch_assoc($result)) {
                                $status = $row['dismissed'] == 1 ? 'Dismissed' : 'Active';
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['type']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['message']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['time']) . "</td>";
                                echo "<td><i class='" . htmlspecialchars($row['icon']) . "'></i></td>";
                                echo "<td>" . $status . "</td>";
                                echo "<td>" . htmlspecialchars($row['created_at']) . "</td>";
                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        <!-- Section: Notifications -->
    </div>
</main>
<!-- Main layout -->

<?php require 'footer_inc.php'; ?>