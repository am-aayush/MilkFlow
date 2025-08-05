<?php require 'header_inc.php'; ?>


<main>
    <div class="container-fluid">

        <!-- Gird column -->

          <h5 class="my-4 dark-grey-text font-weight-bold">Material DataTable</h5>

          <div class="card">
            <div class="card-body" >
              <div class="table-responsive">                
            <table id="dtMaterialDesignExample1" class="table table-striped" cellspacing="0" width="100%">
                  <thead>
                      <tr>
                          <th>F-Code
                          </th>
                          <th>Date
                          </th>
                          <th>Shift
                          </th>
                          <th>Animal
                          </th>
                          <th>FAT%
                          </th>
                          <th>SNF%
                          </th>
                          <th>WAT
                          </th>
                          <th>Qty
                          </th>
                          <th>Rate
                          </th>
                          <th>Amount
                          </th>
                          <th>Action
                          </th>
                      </tr>
                  </thead>

                    <tbody>
                        <?php 
                    
                            $sql="SELECT * from csv_data order by id DESC ";
                              $res=mysqli_query($con,$sql);
                            if (mysqli_num_rows($res)>0) {
                              while ($row = mysqli_fetch_assoc($res)) { ?>
                    
                        <tr>
                          <td><?php echo $row['farmer_code']; ?></td>
                          <td><?php echo (new DateTime($row['date']))->format('d-M-Y'); ?></td>
                          <td>
                              <?php echo ($row['sft'] == 'M') ? "Morning" : (($row['sft'] == 'E') ? "Evening" : $row['sft']); ?>
                          </td>
                          <td><?php echo $row['animal']; ?></td>
                          <td><?php echo $row['fat']; ?>%</td>
                          <td><?php echo $row['snf'];?>%</td>
                          <td><?php echo $row['wat']; ?></td>
                          <td><?php echo $row['ltr']; ?> ltr</td>
                          <td><?php echo $row['rate'];?></td>
                          <td><?php echo $row['amount']; ?></td>
                          <td><a href="managedata.php?id=<?php echo $row['id']; ?>">
                            <button class="btn btn-sm btn-secondary waves-effect waves-light">Edit Data</button></a>
                          </td>
                        </tr>
                          
                        <?php } }else{ echo "No record found"; } ?>
                    </tbody>

              </table>   
              
              </div>
            </div>
          </div>
  
    <!-- Section: Docs link -->
  </main>
  <!-- Main layout -->


<?php require 'footer_inc.php' ?>
