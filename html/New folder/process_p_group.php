<?php
include_once("./includes/dbconfig.php");

if (isset($_POST['submit'])) {
    $group_name = trim($_POST['group_name']);
    $status = $_POST['status'];

    $query = "INSERT INTO product_groups (group_name, status) VALUES ('$group_name', '$status')";

    if (mysqli_query($con, $query)) {
        echo "<script>alert('Group added successfully'); window.location.href='view-p-groups.php';</script>";
    } else {
        echo "<script>alert('Error adding group'); window.location.href='add-p-group.php';</script>";
    }
}

//update
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $group_name = trim($_POST['group_name']);
    $status = $_POST['status'];

    $query = "UPDATE product_groups SET group_name='$group_name', status='$status' WHERE id=$id";

    if (mysqli_query($con, $query)) {
        echo "<script>alert('Group updated successfully'); window.location.href='view-p-groups.php';</script>";
    } else {
        echo "<script>alert('Error updating group'); window.location.href='edit-p-group.php?id=$id';</script>";
    }
}

//delete
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    mysqli_query($con, "DELETE FROM product_groups WHERE id = $id");
    echo "<script>alert('Group deleted successfully'); window.location.href='view-p-groups.php';</script>";
} else {
    echo "<script>alert('Invalid Request'); window.location.href='view-p-groups.php';</script>";
}
?>
