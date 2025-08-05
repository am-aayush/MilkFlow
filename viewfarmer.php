<?php require 'header_inc.php'; ?>


  <!-- Main layout  -->
  <main>
    <div class="container-fluid mb-5">

      <!-- Section: Basic examples -->
      <section>

        <!-- Gird column -->
        <div class="col-md-12">

          <h5 class="my-4 dark-grey-text font-weight-bold">View Farmers</h5>

          <div class="card">
            <div class="card-body">
              <div class="table-responsive">
            <table id="dtMaterialDesignExample" class="table table-striped " cellspacing="0" width="100%">
    <thead>
        <tr>
            <th>F-Code</th>
            <th>Name</th>
            <th>Total Milk(in Ltr)</th>
            <th>Total Revenue</th>
            <th>Total Payout</th>
            <th>Balance</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php
        // Step 1: Get milk and revenue from csv_data
        $query = "SELECT farmer_code, 
                         SUM(ltr) AS total_milk, 
                         SUM(amount) AS total_revenue 
                  FROM csv_data 
                  GROUP BY farmer_code 
                  ORDER BY farmer_code ASC";
        $result = $con->query($query);

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $farmer_code = $row['farmer_code'];
                $total_milk = number_format($row['total_milk'], 2); // Keep 2 decimals for liters
                $total_revenue = number_format($row['total_revenue'], 2); // Round to whole Rupees

                // Step 2: Get farmer name from farmer_data
                $name_query = "SELECT name FROM farmer_data WHERE farmer_code = '$farmer_code'";
                $name_result = $con->query($name_query);
                $name = ($name_result->num_rows > 0) ? $name_result->fetch_assoc()['name'] : 'Unknown';

                // Step 3: Get total payout from payout table
                $payout_query = "SELECT SUM(paid) AS total_payout FROM payout WHERE farmer_code = '$farmer_code'";
                $payout_result = $con->query($payout_query);
                $payout_row = $payout_result->fetch_assoc(); // Fetch the row once
                $total_payout = ($payout_result->num_rows > 0 && $payout_row['total_payout'] !== null) 
                                ? number_format(round($payout_row['total_payout']), 0) // Round to whole Rupees
                                : '0';

                // Step 4: Calculate balance
                $balance = number_format(round($row['total_revenue']) - round($payout_row['total_payout'] ?? 0), 0); // Round both before subtracting
        ?> 
                <tr>
                    <td><?php echo htmlspecialchars($farmer_code); ?></td>
                    <td><?php echo htmlspecialchars($name); ?></td>
                    <td><?php echo $total_milk; ?></td>
                    <td><?php echo $total_revenue; ?></td>
                    <td><?php echo $total_payout; ?></td>
                    <td><?php echo $balance; ?></td>
                    <td><a href="farmer.php?farmer_code=<?php echo $farmer_code; ?>"><button class="btn btn-sm btn-secondary waves-effect waves-light">View Detail</button></a></td>
                </tr>
        <?php
            }
        } else {
        ?>
            <tr>
                <td colspan="7">No records found.</td>
            </tr>
        <?php
        }
        ?>
    </tbody>
</table>
              </div>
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

  <?php require 'footer_inc.php' ?>
 
