<?php require 'header_inc.php';

// Get the farmer_code from the GET parameter
$farmer_code = isset($_GET['farmer_code']) ? intval($_GET['farmer_code']) : 0;

// Validate farmer_code
if ($farmer_code <= 0) {
    $error = "Invalid farmer code.";
    $redirect_url = "farmer.php?farmer_code=0&error=" . urlencode($error);
    echo "<script>
            setTimeout(function() {
                window.location.href = '$redirect_url';
            }, 2000);
          </script>";
    $error_message = $error;
}

// Fetch existing farmer data
$query = "SELECT * FROM farmer_data WHERE farmer_code = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $farmer_code);
$stmt->execute();
$result = $stmt->get_result();
$farmer = $result->fetch_assoc();
$stmt->close();

// If farmer doesn't exist, redirect back
if (!$farmer && !isset($error_message)) {
    $error = "Farmer not found.";
    $redirect_url = "farmer.php?farmer_code=$farmer_code&error=" . urlencode($error);
    echo "<script>
            setTimeout(function() {
                window.location.href = '$redirect_url';
            }, 2000);
          </script>";
    $error_message = $error;
}

// Set default image URL
$default_image = "uploads/avtaar.avif";
$profile_image = ($farmer['image'] === NULL || $farmer['image'] === '') ? $default_image : $farmer['image'];

// Handle image form submission (upload/delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['image_form']) && !isset($error_message)) {
    // Handle image deletion
    if (isset($_POST['delete_image'])) {
        $update_query = "UPDATE farmer_data SET image = NULL WHERE farmer_code = ?";
        $update_stmt = $con->prepare($update_query);
        $update_stmt->bind_param("i", $farmer_code);
        
        if ($update_stmt->execute()) {
            if ($farmer['image'] && file_exists($farmer['image'])) {
                unlink($farmer['image']);
            }
            $success = "Profile photo deleted successfully.";
            $redirect_url = "farmer.php?farmer_code=$farmer_code&success=" . urlencode($success);
            echo "<script>
                    setTimeout(function() {
                        window.location.href = '$redirect_url';
                    }, 2000);
                  </script>";
            $success_message = $success;
        } else {
            $error = "Error deleting profile photo: " . $update_stmt->error;
            $redirect_url = "farmer.php?farmer_code=$farmer_code&error=" . urlencode($error);
            echo "<script>
                    setTimeout(function() {
                        window.location.href = '$redirect_url';
                    }, 2000);
                  </script>";
            $error_message = $error;
        }
        $update_stmt->close();
    }
    // Handle image upload
    elseif (isset($_POST['upload_image']) && isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
    
        $file_name = $farmer_code . '_' . time() . '_' . basename($_FILES['profile_image']['name']);
        $target_file = $upload_dir . $file_name;
    
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = mime_content_type($_FILES['profile_image']['tmp_name']);
        if (!in_array($file_type, $allowed_types)) {
            $error = "Invalid file type. Only JPEG, PNG, and GIF are allowed.";
            $redirect_url = "farmer.php?farmer_code=$farmer_code&error=" . urlencode($error);
            echo "<script>
                    setTimeout(function() {
                        window.location.href = '$redirect_url';
                    }, 2000);
                  </script>";
            $error_message = $error;
        } else {
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
                if ($farmer['image'] && file_exists($farmer['image']) && $farmer['image'] !== $default_image) {
                    unlink($farmer['image']);
                }
                $update_query = "UPDATE farmer_data SET image = ? WHERE farmer_code = ?";
                $update_stmt = $con->prepare($update_query);
                $update_stmt->bind_param("si", $target_file, $farmer_code);
                
                if ($update_stmt->execute()) {
                    $success = "Profile photo updated successfully.";
                    $redirect_url = "farmer.php?farmer_code=$farmer_code&success=" . urlencode($success);
                    echo "<script>
                            setTimeout(function() {
                                window.location.href = '$redirect_url';
                            }, 2000);
                          </script>";
                    $success_message = $success;
                } else {
                    $error = "Error updating profile photo: " . $update_stmt->error;
                    $redirect_url = "farmer.php?farmer_code=$farmer_code&error=" . urlencode($error);
                    echo "<script>
                            setTimeout(function() {
                                window.location.href = '$redirect_url';
                            }, 2000);
                          </script>";
                    $error_message = $error;
                }
                $update_stmt->close();
            } else {
                $error = "Error uploading the image.";
                $redirect_url = "farmer.php?farmer_code=$farmer_code&error=" . urlencode($error);
                echo "<script>
                        setTimeout(function() {
                            window.location.href = '$redirect_url';
                        }, 2000);
                      </script>";
                $error_message = $error;
            }
        }
    }
}

// Handle account details form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['account_form']) && !isset($error_message)) {
    $name = $_POST['name'] ?? '';
    $mobile = $_POST['mobile'] ?? '';
    $aadhaar = $_POST['aadhaar'] ?? '';
    $bank_name = $_POST['bank_name'] ?? '';
    $branch = $_POST['branch'] ?? '';
    $ifsc = $_POST['ifsc'] ?? '';
    $ac_no = $_POST['ac_no'] ?? '';
    $address = $_POST['address'] ?? '';

    $update_query = "UPDATE farmer_data SET 
                     name = ?, 
                     mobile = ?, 
                     aadhaar = ?, 
                     bank_name = ?, 
                     branch = ?, 
                     ifsc = ?, 
                     ac_no = ?, 
                     address = ? 
                     WHERE farmer_code = ?";
    $update_stmt = $con->prepare($update_query);
    $update_stmt->bind_param("ssssssssi", $name, $mobile, $aadhaar, $bank_name, $branch, $ifsc, $ac_no, $address, $farmer_code);
    
    if ($update_stmt->execute()) {
        $success = "Farmer details updated successfully.";
        $redirect_url = "farmer.php?farmer_code=$farmer_code&success=" . urlencode($success);
        echo "<script>
                setTimeout(function() {
                    window.location.href = '$redirect_url';
                }, 2000);
              </script>";
        $success_message = $success;
    } else {
        $error = "Error updating farmer details: " . $update_stmt->error;
        $redirect_url = "farmer.php?farmer_code=$farmer_code&error=" . urlencode($error);
        echo "<script>
                setTimeout(function() {
                    window.location.href = '$redirect_url';
                }, 2000);
              </script>";
        $error_message = $error;
    }
    $update_stmt->close();
}

$con->close();
?>



  <!-- Main layout -->
  <main>
    <div class="container-fluid">

      <!-- Section: Edit Account -->
      <section class="section">
      <?php if (isset($success_message)) { ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?> Redirecting back in 2 seconds...</div>
        <?php } ?>
        <?php if (isset($error_message)) { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?> Redirecting back in 2 seconds...</div>
        <?php } ?>

        <?php if (!isset($success_message) && !isset($error_message)) { ?>

        <!-- First row -->
        <div class="row">
           

          <!-- First column -->
          <div class="col-lg-4 mb-4"> 
            <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="image_form" value="1">
            <!-- Card -->
             <div class="card card-cascade narrower">

                <!-- Card image -->
                <div class="view view-cascade gradient-card-header mdb-color lighten-3">
                    <h5 class="mb-0 font-weight-bold">Edit Photo</h5>
                </div>
                <!-- Card image -->

                <!-- Card content -->
                <div class="card-body card-body-cascade text-center">
                <img src="<?php echo htmlspecialchars($profile_image); ?>" alt="User Photo" class="z-depth-1 mb-3 mx-auto img-fluid profile-img" />
                    <div class="row flex-center">
                    <input type="file" name="profile_image" id="profile_image" class="custom-file-input" accept="image/*">
                    <button type="button" class="btn btn-success btn-rounded btn-sm" onclick="document.getElementById('profile_image').click();">Upload New Photo</button>
                    <button type="submit" name="delete_image" class="btn btn-danger btn-rounded btn-sm">Delete</button>
    <button type="submit" name="upload_image" class="btn btn-info btn-rounded btn-sm">Submit Photo</button>
                    </div>
                </div>              

                <!-- Card content -->
               </div>
            </form>
            <!-- Card -->

          </div>
          <!-- First column -->

          <!-- Second column -->
          <div class="col-lg-8 mb-4">
          <form method="POST">
             <input type="hidden" name="account_form" value="1">
            <!-- Card -->
            <div class="card card-cascade narrower">

              <!-- Card image -->
              <div class="view view-cascade gradient-card-header mdb-color lighten-3">
                <h5 class="mb-0 font-weight-bold">Edit Account</h5>
              </div>
              <!-- Card image -->

              <!-- Card content -->
              <div class="card-body card-body-cascade text-center">

                <!-- Edit Form -->
                   
            <!-- First row -->
            <div class="row">
                <!-- First column -->
                <div class="col-md-6">
                    <div class="md-form mb-0">
                        <input type="text" id="farmer_code" name="farmer_code" class="form-control validate" value="<?php echo $farmer_code; ?>" disabled>
                        <label for="farmer_code" data-error="wrong" data-success="right">Farmer Code</label>
                    </div>
                </div>
                <!-- Second column -->
                <div class="col-md-6">
                    <div class="md-form mb-0">
                        <input type="text" id="name" name="name" class="form-control validate" value="<?php echo htmlspecialchars($farmer['name'] ?? ''); ?>">
                        <label for="name" data-error="wrong" data-success="right">Name</label>
                    </div>
                </div>
            </div>
            <!-- First row -->

            <!-- Third row -->
            <div class="row">
                <!-- First column -->
                <div class="col-md-6">
                    <div class="md-form mb-0">
                        <input type="number" id="mobile" name="mobile" class="form-control validate" value="<?php echo htmlspecialchars($farmer['mobile'] ?? ''); ?>">
                        <label for="mobile">Mobile No</label>
                    </div>
                </div>
                <!-- Second column -->
                <div class="col-md-6">
                    <div class="md-form mb-0">
                        <input type="number" id="aadhaar" name="aadhaar" class="form-control validate" value="<?php echo htmlspecialchars($farmer['aadhaar'] ?? ''); ?>">
                        <label for="aadhaar">Aadhaar No</label>
                    </div>
                </div>
            </div>
            <!-- Third row -->

            <!-- First row -->
            <div class="row">
                <!-- First column -->
                <div class="col-md-6">
                    <div class="md-form mb-0">
                        <input type="text" id="bank_name" name="bank_name" class="form-control validate" value="<?php echo htmlspecialchars($farmer['bank_name'] ?? ''); ?>">
                        <label for="bank_name" data-error="wrong" data-success="right">Bank Name</label>
                    </div>
                </div>
                <!-- Second column -->
                <div class="col-md-6">
                    <div class="md-form mb-0">
                        <input type="text" id="branch" name="branch" class="form-control validate" value="<?php echo htmlspecialchars($farmer['branch'] ?? ''); ?>">
                        <label for="branch" data-error="wrong" data-success="right">Branch</label>
                    </div>
                </div>
            </div>
            <!-- First row -->

            <!-- Second row -->
            <div class="row">
                <!-- First column -->
                <div class="col-md-6">
                    <div class="md-form mb-0">
                        <input type="text" id="ifsc" name="ifsc" class="form-control validate" value="<?php echo htmlspecialchars($farmer['ifsc'] ?? ''); ?>">
                        <label for="ifsc">IFSC Code</label>
                    </div>
                </div>
                <!-- Second column -->
                <div class="col-md-6">
                    <div class="md-form mb-0">
                        <input type="number" id="ac_no" name="ac_no" class="form-control validate" value="<?php echo htmlspecialchars($farmer['ac_no'] ?? ''); ?>">
                        <label for="ac_no" data-error="wrong" data-success="right">Account Number</label>
                    </div>
                </div>
            </div>
            <!-- Second row -->

            <!-- Fourth row -->
            <div class="row">
                <!-- First column -->
                <div class="col-md-12">
                    <div class="md-form mb-0">
                        <textarea type="text" id="address" name="address" class="md-textarea form-control" rows="3"><?php echo htmlspecialchars($farmer['address'] ?? ''); ?></textarea>
                        <label for="address">Address</label>
                    </div>
                </div>
            </div>
            <!-- Fourth row -->

            <!-- Fifth row -->
            <div class="row">
                <div class="col-md-12 text-center my-4">
                    <input type="submit" value="Update Account" class="btn btn-info btn-rounded">
                </div>
            </div>
            <!-- Fifth row -->
            </form>
    
                <!-- Edit Form -->

        </div>
              <!-- Card content -->

            </div>
            <!-- Card -->

          </div>
          <!-- Second column -->

        </div>
        <!-- First row -->
            <?php } ?>
      </section>
      <!-- Section: Edit Account -->
            
    </div>

  </main>
  <!-- Main layout -->
  <?php require 'footer_inc.php' ?>
