<?php
include_once("./includes/dbconfig.php");

if (isset($_POST['submit'])) {
    $unit_name = trim($_POST['unit_name']);
    $status = $_POST['status'];

    $query = "INSERT INTO units (unit_name, status) VALUES ('$unit_name', '$status')";

    if (mysqli_query($con, $query)) {
        echo "<script>alert('Unit added successfully'); window.location.href='view-units.php';</script>";
    } else {
        echo "<script>alert('Error adding unit'); window.location.href='add-unit.php';</script>";
    }
}

//update code
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $unit_name = trim($_POST['unit_name']);
    $status = $_POST['status'];

    $query = "UPDATE units SET unit_name='$unit_name', status='$status' WHERE id=$id";

    if (mysqli_query($con, $query)) {
        echo "<script>alert('Unit updated successfully'); window.location.href='view-units.php';</script>";
    } else {
        echo "<script>alert('Error updating unit'); window.location.href='edit-unit.php?id=$id';</script>";
    }
}

//delete code 
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    mysqli_query($con, "DELETE FROM units WHERE id = $id");
    echo "<script>alert('Unit deleted successfully'); window.location.href='view-units.php';</script>";
} else {
    echo "<script>alert('Invalid Request'); window.location.href='view-units.php';</script>";
}
?>
