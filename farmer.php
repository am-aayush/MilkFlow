<?php require 'header_inc.php'; 
// Get the farmer_code from the GET parameter
$farmer_code = isset($_GET['farmer_code']) ? intval($_GET['farmer_code']) : 0;

// Validate farmer_code
if ($farmer_code <= 0) {
    echo '<p>Invalid farmer code.</p>';
    exit;
}
// Get the farmer_code from the GET parameter
$farmer_code = isset($_GET['farmer_code']) ? intval($_GET['farmer_code']) : 0;

// Validate farmer_code
if ($farmer_code <= 0) {
    echo '<p>Invalid farmer code.</p>';
    exit;
}

// Check for success or error messages
$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';

// Fetch farmer details
$query = "SELECT * FROM farmer_data WHERE farmer_code = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $farmer_code);
$stmt->execute();
$result = $stmt->get_result();
$farmer = $result->fetch_assoc();
$stmt->close();

// Calculate total milk and revenue from csv_data
$query = "SELECT SUM(ltr) as total_milk, SUM(amount) as total_revenue FROM csv_data WHERE farmer_code = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $farmer_code);
$stmt->execute();
$result = $stmt->get_result();
$contributions = $result->fetch_assoc();
$total_milk = $contributions['total_milk'] ?? 0;
$total_revenue = $contributions['total_revenue'] ?? 0;
$stmt->close();

if (!$farmer) {
    echo '<p>Farmer not found.</p>';
    exit; 
}

// Set default image URL
$default_image = "uploads/avtaar.avif";
$profile_image = ($farmer['image'] === NULL || $farmer['image'] === '') ? $default_image : $farmer['image'];

?>
  <!-- Main layout -->
  <main>  <?php if ($success) { ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php } ?>
        <?php if ($error) { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>
    <div class="container-fluid">

  

      <!-- Section: Profile -->
      <section>

        <!-- Grid row -->
        <div class="row mt-5">

          <!-- Grid column -->
          <div class="col-lg-4 col-md-12">

            <!-- Section: Basic Info -->
            <section class="card profile-card mb-4 text-center">
              <div class="avatar z-depth-1-half">
                <img src="<?php echo htmlspecialchars($profile_image); ?>" alt="" class="img-fluid">
              </div>
              <!-- Card content -->
              <div class="card-body">
    <!-- Title -->
    <h4 class="card-title"><strong><?php echo $farmer_code; ?> - <?php echo htmlspecialchars($farmer['name'] ?? 'Unknown Farmer'); ?></strong></h4>              
    <p class="dark-grey-text"><?php echo htmlspecialchars($farmer['address'] ?? 'N/A'); ?></p>
    <ul class="list-unstyled text-left">
        <li>
            <p><strong> Name:</strong> <?php echo htmlspecialchars($farmer['name'] ?? 'N/A'); ?></p>
        </li>
        <hr class="m-1">
        <li>
            <p><strong>Branch: </strong> <?php echo htmlspecialchars($farmer['branch'] ?? 'N/A'); ?></p>
        </li>
        <hr class="m-1">
        <li>
            <p><strong> Code:</strong> <?php echo htmlspecialchars($farmer['ifsc'] ?? 'N/A'); ?></p>
        </li>
        <hr class="m-1">
        <li>
            <p><strong>A/C No: </strong> <?php echo htmlspecialchars($farmer['ac_no'] ?? 'N/A'); ?></p>
        </li>
        <hr class="m-1">
        <li>
            <p><strong>Mobile Number: </strong> <?php echo htmlspecialchars($farmer['mobile'] ?? 'N/A'); ?></p>
        </li>                  
    </ul>
    <a href="managefarmer.php?farmer_code=<?php echo $farmer_code; ?>"><button type="button" class="btn btn-info btn-rounded btn-md waves-effect waves-light">Edit<i class="fas fa-edit ml-2"></i></button></a>
    <a href="payout.php?farmer_code=<?php echo $farmer_code; ?>"><button type="button" class="btn btn-danger btn-rounded btn-md waves-effect waves-light">Pay<i class="far fa-money-bill-alt ml-2"></i></button></a>
</div>
            </section>
            <!-- Section: Basic Info -->

            <!-- Section: Experience -->
            <section class="card mb-4">
              <div class="card-body">
                  <h5 class="text-center mb-4"><strong><?php echo htmlspecialchars($farmer['name'] ?? 'Unknown Farmer'); ?> Contributions</strong></h5>
                  <ul class="list-unstyled pt-4">
                      <li>
                          <p><strong>Total Milk</strong> <span class="badge badge-primary pull-right"><?php echo number_format($total_milk ?? 0, 2); ?> Ltr</span></p>
                      </li>
                      <hr>
                      <li>
                          <p><strong>Total Revenue</strong> <span class="badge badge-primary pull-right"><?php echo number_format($total_revenue ?? 0, 2); ?></span></p>
                      </li>
                      <hr>               
                  </ul>
              </div>
          </section>
            <!-- Section: Experience -->

          </div>
          <!-- Grid column -->

          <!-- Grid column -->
          <div class="col-lg-8 col-md-12 text-center">

            <!-- Heading -->
            <div class="text-center mt-3 mb-5">

              <h4><strong><?php echo htmlspecialchars($farmer['name'] ?? 'N/A'); ?>'s Dashboard</strong></h4>         

            </div>
            <!-- Heading -->

                  <!-- Card row -->
                <div class="d-flex flex-wrap">
                      <?php
                        // Get the farmer_code from the GET parameter
                      $farmer_code = isset($_GET['farmer_code']) ? intval($_GET['farmer_code']) : 0;

                        // Validate farmer_code
                        if ($farmer_code <= 0) {
                            echo '<p>Invalid farmer code.</p>';
                            exit;
                        }

                        // Pagination settings
                        $cards_per_page = 6;
                        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
                        $offset = ($page - 1) * $cards_per_page;

                        // Get the total number of records for pagination
                        $count_query = "SELECT COUNT(DISTINCT DATE_FORMAT(date, '%Y-%m')) as total_months 
                                        FROM csv_data 
                                        WHERE farmer_code = ?";
                        $count_stmt = $con->prepare($count_query);
                        $count_stmt->bind_param("i", $farmer_code);
                        $count_stmt->execute();
                        $count_result = $count_stmt->get_result();
                        $total_months = $count_result->fetch_assoc()['total_months'] ?? 0;
                        $count_stmt->close();

                        $total_pages = max(1, ceil($total_months / $cards_per_page));

                        // Query to group csv_data by month and year for the specific farmer, with pagination
                        $query = "SELECT 
                                    DATE_FORMAT(date, '%Y-%m') as month_year, 
                                    DATE_FORMAT(date, '%M %Y') as month_name, 
                                    AVG(fat) as avg_fat, 
                                    AVG(snf) as avg_snf, 
                                    ROUND(SUM(ltr), 2) as total_ltr, 
                                    SUM(amount) as total_revenue
                                  FROM csv_data 
                                  WHERE farmer_code = ?
                                  GROUP BY DATE_FORMAT(date, '%Y-%m')
                                  ORDER BY DATE_FORMAT(date, '%Y-%m') DESC
                                  LIMIT ? OFFSET ?";
                        $stmt = $con->prepare($query);
                        $stmt->bind_param("iii", $farmer_code, $cards_per_page, $offset);
                        $stmt->execute();
                        $result = $stmt->get_result();

                          // Get the total_payout for this farmer from farmer_data
                          $payout_query = "SELECT total_payout FROM farmer_data WHERE farmer_code = ?";
                          $payout_stmt = $con->prepare($payout_query);
                          $payout_stmt->bind_param("i", $farmer_code);
                          $payout_stmt->execute();
                          $payout_result = $payout_stmt->get_result();
                          $total_payout = $payout_result->fetch_assoc()['total_payout'] ?? 0;
                          $total_payout = number_format($total_payout, 2);

                          ?>
                        <div class="row">
                                <?php
                                if ($result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()) {
                                        $month_year = $row['month_year'];
                                        $month_name = $row['month_name'];
                                        $avg_fat = number_format($row['avg_fat'], 2);
                                        $avg_snf = number_format($row['avg_snf'], 2);
                                        $total_ltr = number_format($row['total_ltr'], 2);
                                        $total_revenue = number_format($row['total_revenue'], 2);
                                        $balance = number_format($row['total_revenue'] - $total_payout, 2);
                                ?>
                          <!-- Card -->
                              <div class="col-12 col-md-6 mb-4 text-center">
                                  <div class="card card-cascade narrower card-ecommerce" style="width: 300px; display: inline-block;">
                                      <!-- Card image -->
                                      <div class="view view-cascade bg-primary overlay">
                                          <span class="min-chart my-3" id="chart-conversion" data-percent="<?php echo $total_ltr; ?>"><span class="percent"></span></span>
                                          <div class="mask"></div>
                                      </div>
                                      <!-- Card content -->
                                      <div class="card-body card-body-cascade pb-0">
                                          <!-- Title -->
                                          <h4 class="card-title"><?php echo $month_name; ?></h4>
                                          <ul class="list-unstyled text-left">
                                              <li>
                                                  <p>Avg Fat: <?php echo $avg_fat; ?></p>
                                              </li>
                                              <li>
                                                  <p>Avg SNF: <?php echo $avg_snf; ?></p>
                                              </li>
                                              <li>
                                                  <p>Total: <?php echo $total_ltr; ?> Ltr</p>
                                              </li>
                                          </ul>
                                      </div>
                                      <!-- Card footer -->
                                      <div class="card-footer links-light">
                                          <span class="float-left">
                                              <span>Total Given: <?php echo $total_payout; ?></span>                  
                                          </span>
                                          <span class="float-right">
                                              <span class="waves-effect">Amount: <?php echo $balance; ?></span>
                                          </span>
                                      </div>
                                      <button type="button" class="btn btn-indigo waves-effect waves-light" data-toggle="modal" data-target="#centralModalFluidSuccessDemo" data-month-year="<?php echo $month_year; ?>" data-farmer-code="<?php echo $farmer_code; ?>">View Detail</button>
                                  </div>
                              </div>
                          <!-- Card -->  
                                <?php
                                    }
                                } else {
                                    echo '<p>No data available for this farmer.</p>';
                                }
                                $stmt->close();
                                $payout_stmt->close();
                                ?>
                        </div>
                  <!-- Card row -->
                  <!-- Pagination -->
                </div>
                <div>
                      <nav class="my-4 d-flex justify-content-center">
                          <ul class="pagination pagination-circle pg-blue mb-0">
                              <!-- First -->
                              <li class="page-item <?php echo $page == 1 ? 'disabled' : ''; ?> clearfix d-none d-md-block">
                                  <a class="page-link" href="<?php echo $page == 1 ? '#' : "farmer.php?farmer_code=$farmer_code&page=1"; ?>">First</a>
                              </li>
                              <!-- Arrow left -->
                              <li class="page-item <?php echo $page == 1 ? 'disabled' : ''; ?>">
                                  <a class="page-link" href="<?php echo $page == 1 ? '#' : "farmer.php?farmer_code=$farmer_code&page=" . ($page - 1); ?>" aria-label="Previous">
                                      <span aria-hidden="true">«</span>
                                      <span class="sr-only">Previous</span>
                                  </a>
                              </li>
                              <!-- Numbers -->
                              <?php
                              $start_page = max(1, $page - 2);
                              $end_page = min($total_pages, $page + 2);
                              for ($i = $start_page; $i <= $end_page; $i++) {
                                  echo '<li class="page-item ' . ($i == $page ? 'active' : '') . '">';
                                  echo '<a class="page-link" href="farmer.php?farmer_code=' . $farmer_code . '&page=' . $i . '">' . $i . '</a>';
                                  echo '</li>';
                              }
                              ?>
                              <!-- Arrow right -->
                              <li class="page-item <?php echo $page == $total_pages ? 'disabled' : ''; ?>">
                                  <a class="page-link" href="<?php echo $page == $total_pages ? '#' : "farmer.php?farmer_code=$farmer_code&page=" . ($page + 1); ?>" aria-label="Next">
                                      <span aria-hidden="true">»</span>
                                      <span class="sr-only">Next</span>
                                  </a>
                              </li>
                              <!-- Last -->
                              <li class="page-item <?php echo $page == $total_pages ? 'disabled' : ''; ?> clearfix d-none d-md-block">
                                  <a class="page-link" href="<?php echo $page == $total_pages ? '#' : "farmer.php?farmer_code=$farmer_code&page=$total_pages"; ?>">Last</a>
                              </li>
                          </ul>
                      </nav>
                      <!-- Pagination -->
                  <!-- Pagination -->
                </div>
                <!-- Grid column -->
        </div>
        <!--------- Grid row ------->
        
        <!-- Central Modal Fluid Success -->
        <div class="modal fade" id="centralModalFluidSuccessDemo" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fluid modal-notify modal-success" role="document">
        <!-- Content -->
        <div class="modal-content">
            <!-- Header -->
            <div class="modal-header">
                <p class="heading lead" id="modal-title">FarmerName's Month Name Data</p>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true" class="white-text">×</span>
                </button>
            </div>

            <!-- Body -->
            <div class="modal-body table-responsive">
                <table id="dtModalTable" class="table table-striped w-100 text-center" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Shift</th>
                            <th>Animal</th>
                            <th>FAT</th>
                            <th>SNF</th>
                            <th>WAT</th>
                            <th>Ltr</th>
                            <th>Rate</th>
                            <th>Amount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="modal-table-body">
                        <!-- Data will be populated dynamically -->
                    </tbody>
                </table>
            </div>

            <!-- Footer -->
            <div class="modal-footer">            
                <a type="button" class="btn btn-outline-success waves-effect" data-dismiss="modal">No, thanks</a>
            </div>
        </div>
        <!-- Content -->
    </div>
</div>
        <!-- Central Modal Fluid Success -->


     </section>
      <!-- Section: Profile -->

    </div>
  </main>
  <!-- Main layout -->

 <?php require 'footer_inc.php' ?>