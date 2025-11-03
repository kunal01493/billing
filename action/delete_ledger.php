<?php
include_once("../includes/dbconfig.php");

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = $_GET['id'];
    
    $query = "DELETE FROM ledgers WHERE id = $id";
    $result = mysqli_query($con, $query);
    
    if ($result) {
        echo "success";
    } else {
        echo "error";
    }
} else {
    echo "error";
}
?>