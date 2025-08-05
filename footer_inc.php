 <!-- Footer -->
 <footer class="page-footer pt-0 mt-5">

<!-- Copyright -->
<div class="footer-copyright py-3 text-center">
  <div class="container-fluid">
    © 2019 Copyright: <a href="#" target="_blank"> Aayush</a>

  </div>
</div>
<!-- Copyright -->

</footer>
<!-- Footer -->

<!-- SCRIPTS -->
<!-- JQuery -->
<script src="js/jquery-3.4.1.min.js"></script>
<!-- Bootstrap tooltips -->
<script type="text/javascript" src="js/popper.min.js"></script>
<!-- Bootstrap core JavaScript -->
<script type="text/javascript" src="js/bootstrap.js"></script>
<!-- MDB core JavaScript -->
<script type="text/javascript" src="js/mdb.min.js"></script>
<!-- Custom scripts -->
 <!-- DataTables  -->
<script type="text/javascript" src="js/addons/datatables.min.js"></script>
<!-- DataTables Select  -->
<script type="text/javascript" src="js/addons/datatables-select.min.js"></script>
<!-- Custom scripts -->
<script>
$(document).ready(function() {
    // Initialize DataTable for #dtMaterialDesignExample
    $('#dtMaterialDesignExample').DataTable({
        "order": [] // Disable initial sorting
    });
    $('#dtMaterialDesignExample1').DataTable({
        "order": [] // Disable initial sorting
    });
    // Initialize DataTable for #dt-material-checkbox
    $('#dt-material-checkbox').DataTable({
        "order": [], // Disable initial sorting
        columnDefs: [{
            orderable: false,
            className: 'select-checkbox',
            targets: 0
        }],
        select: {
            style: 'os',
            selector: 'td:first-child'
        }
    });

    // Your existing styling adjustments
    $('#dtMaterialDesignExample_wrapper, #dt-material-checkbox_wrapper').find('label').each(function () {
        $(this).parent().append($(this).children());
    });
    $('#dtMaterialDesignExample_wrapper .dataTables_filter, #dt-material-checkbox_wrapper .dataTables_filter').find(
        'input').each(function () {
        $('input').attr("placeholder", "Search F-Code");
        $('input').removeClass('form-control-sm');
    });
    $('#dtMaterialDesignExample_wrapper .dataTables_length, #dt-material-checkbox_wrapper .dataTables_length').addClass(
        'd-flex flex-row');
    $('#dtMaterialDesignExample_wrapper .dataTables_filter, #dt-material-checkbox_wrapper .dataTables_filter').addClass(
        'md-form');
    $('#dtMaterialDesignExample_wrapper select, #dt-material-checkbox_wrapper select').removeClass(
        'custom-select custom-select-sm form-control form-control-sm');
    $('#dtMaterialDesignExample_wrapper select, #dt-material-checkbox_wrapper select').addClass('mdb-select');
    $('#dtMaterialDesignExample_wrapper .mdb-select, #dt-material-checkbox_wrapper .mdb-select').materialSelect();
    $('#dtMaterialDesignExample_wrapper .dataTables_filter, #dt-material-checkbox_wrapper .dataTables_filter').find(
        'label').remove();

    // Add custom search behavior for #dtMaterialDesignExample
    var table = $('#dtMaterialDesignExample').DataTable();
    var searchInput = $('#dtMaterialDesignExample_wrapper .dataTables_filter input');
    searchInput.off('keyup.DT search.DT input.DT paste.DT');
    searchInput.on('keyup', function() {
        table
            .column(0) // Target the second column (adjust the index as needed)
            .search(this.value)
            .draw();
    });
});
</script>
<script>
// SideNav Initialization
$(".button-collapse").sideNav();

var container = document.querySelector('.custom-scrollbar');
var ps = new PerfectScrollbar(container, {
  wheelSpeed: 2,
  wheelPropagation: true,
  minScrollbarLength: 20
});
$(document).ready(function() {
    $('#fileInput').on('change', function() {
        const fileName = $(this).prop('files')[0].name;
        $(this).closest('.file-field').find('.file-path').val(fileName);
    });
});
</script>

<script>
$(function () {
  $('#dark-mode').on('click', function (e) {

    e.preventDefault();

    $('footer, .card').toggleClass('dark-card-admin');
    $('body, .navbar').toggleClass('white-skin navy-blue-skin');
    $(this).toggleClass('white text-dark btn-outline-black');
    $('body').toggleClass('dark-bg-admin');
    $('h6, .card, p, td, th, i, li a, h4, input, label').not(
      '#slide-out i, #slide-out a, .dropdown-item i, .dropdown-item').toggleClass('text-white');
    $('.btn-dash').toggleClass('grey blue').toggleClass('lighten-3 darken-3');
    $('.gradient-card-header').toggleClass('white black lighten-4');
    $('.list-panel a').toggleClass('navy-blue-bg-a text-white').toggleClass('list-group-border');

  });
});

$('.min-chart#chart-conversion').easyPieChart({
barColor: "#9e9e9e",
onStep: function (from, to, percent) {
    var exactValue = $(this.el).data('percent');
    $(this.el).find('.percent').text(exactValue + " ltr");
}
});
</script>
<!-- Initialize DataTables -->
<script>
$(document).ready(function() {
    $('#uploadSummaryTable').DataTable({
        "order": [] // Disable initial sorting
    });
    $('#notificationsTable').DataTable({
            "order": [], // Disable initial sorting
            "pageLength": 10 // Set default number of rows per page
        });

        
        // Material Select Initialization for DataTables
        $('#notificationsTable_wrapper .dataTables_length select').addClass('mdb-select');
        $('#notificationsTable_wrapper .dataTables_length select').materialSelect();

        
// Initialize DataTables for Milk Collection and Payout tables
$('#milkCollectionTable').DataTable({
    "order": [], // Disable initial sorting
    "pageLength": 10 // Set default number of rows per page
});

$('#payoutTable').DataTable({
    "order": [], // Disable initial sorting
    "pageLength": 10 // Set default number of rows per page
});

// Material Select Initialization for DataTables
$('#milkCollectionTable_wrapper .dataTables_length select, #payoutTable_wrapper .dataTables_length select').addClass('mdb-select');
$('#milkCollectionTable_wrapper .dataTables_length select, #payoutTable_wrapper .dataTables_length select').materialSelect();

});


</script>
<script>
$(document).ready(function() {
    // Clear modal content when it is closed
    $('#centralModalFluidSuccessDemo').on('hidden.bs.modal', function() {
        $('#modal-table-body').empty();
        $('#modal-title').text("FarmerName's Month Name Data");
        // Destroy DataTable if it exists
        if ($.fn.DataTable.isDataTable('#dtModalTable')) {
            $('#dtModalTable').DataTable().destroy();
        }
    });

    // Fetch data when the modal is shown
    $('#centralModalFluidSuccessDemo').on('shown.bs.modal', function(event) {
        var button = $(event.relatedTarget); // Button that triggered the modal
        var monthYear = button.data('month-year'); // e.g., 2025-03
        var farmerCode = button.data('farmer-code'); // e.g., 1

        console.log('Modal shown: monthYear=' + monthYear + ', farmerCode=' + farmerCode);

        // Fetch data via AJAX
        $.ajax({
            url: 'fetch_monthly_data.php',
            type: 'POST',
            data: {
                month_year: monthYear,
                farmer_code: farmerCode
            },
            dataType: 'json',
            success: function(response) {
                console.log('AJAX Success:', response);

                // Update modal title
                $('#modal-title').text(response.farmer_name + "'s " + response.month_name + " Data");

                // Clear existing table body
                $('#modal-table-body').empty();

                // Populate table with daily records
                if (response.records && response.records.length > 0) {
                    $.each(response.records, function(index, record) {
                        var row = '<tr>' +
                            '<td>' + record.date + '</td>' +
                            '<td>' + (record.sft === 'M' ? 'Morning' : 'Evening') + '</td>' +
                            '<td>' + record.animal + '</td>' +
                            '<td>' + record.fat + '</td>' +
                            '<td>' + record.snf + '</td>' +
                            '<td>' + record.wat + '</td>' +
                            '<td>' + record.ltr + '</td>' +
                            '<td>' + record.rate + '</td>' +
                            '<td>' + record.amount + '</td>' +
                            '<td><a href="managedata.php?id=' + record.id + '"><button class="btn btn-sm btn-secondary waves-effect waves-light">Edit Data</button></a></td>' +
                            '</tr>';
                        $('#modal-table-body').append(row);
                    });
                } else {
                    $('#modal-table-body').append('<tr><td colspan="10">No records found for this month.</td></tr>');
                }

                // Reinitialize DataTable
                if ($.fn.DataTable.isDataTable('#dtModalTable')) {
                    $('#dtModalTable').DataTable().destroy();
                }
                $('#dtModalTable').DataTable({
                    "order": [] // Disable initial sorting
                });
            },
            error: function(xhr, status, error) {
                console.log('AJAX Error: ' + error);
                console.log('Response Text:', xhr.responseText);
                $('#modal-table-body').empty().append('<tr><td colspan="10">Error loading data: ' + error + '</td></tr>');
            }
        });
    });
});


    // Data Picker Initialization
    $('.datepicker').pickadate();


    $(document).ready(function () {
        // SideNav Initialization
        $(".button-collapse").sideNav();

        // Farmer Code Autocomplete
        $('#farmerCode').on('input', function () {
            var query = $(this).val();
            if (query.length > 0) {
                $.ajax({
                    url: 'fetch_farmers.php',
                    method: 'POST',
                    data: { query: query },
                    success: function (data) {
                        $('#farmerDropdown').html(data).show();
                    }
                });
            } else {
                $('#farmerDropdown').hide();
            }
        });

        // Select farmer from dropdown
        $(document).on('click', '.dropdown-item', function () {
            $('#farmerCode').val($(this).data('code'));
            $('#farmerDropdown').hide();
        });

        // Hide dropdown when clicking outside
        $(document).on('click', function (e) {
            if (!$(e.target).closest('#farmerCode, #farmerDropdown').length) {
                $('#farmerDropdown').hide();
            }
        });
    });
</script>
</body>

</html>
