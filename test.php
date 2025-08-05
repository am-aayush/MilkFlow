<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['choice'])) {
        echo "You selected: " . htmlspecialchars($_POST['choice']);
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Confirmation Popup</title>
    <script>
        window.onload = function() {
            var userChoice = confirm("Do you want to continue? Click 'OK' for Yes, 'Cancel' for No.");
            var form = document.getElementById("choiceForm");
            if (userChoice) {
                document.getElementById("choice").value = "yes";
            } else {
                document.getElementById("choice").value = "no";
            }
            form.submit();
        };
    </script>
</head>
<body>
    <form id="choiceForm" method="POST">
        <input type="hidden" id="choice" name="choice" value="">
    </form>
</body>
</html>
