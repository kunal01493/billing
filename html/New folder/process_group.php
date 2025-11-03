<?php
session_start();
include("./includes/dbconfig.php");

if (isset($_POST['submit'])) {
    $group_name = trim($_POST['group_name']);
    $nature = $_POST['nature'];

    $query = "INSERT INTO groups (group_name, nature) VALUES (?, ?)";
    $stmt = $con->prepare($query);
    $stmt->bind_param("ss", $group_name, $nature);

    if ($stmt->execute()) {
        header("Location: view-groups.php?msg=Group created successfully");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
}


if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $group_name = trim($_POST['group_name']);
    $nature = trim($_POST['nature']);

    $stmt = $con->prepare("UPDATE groups SET group_name = ?, nature = ? WHERE id = ?");
    $stmt->bind_param("ssi", $group_name, $nature, $id);

    if ($stmt->execute()) {
        echo "<script>alert('Group updated successfully'); window.location.href='view-groups.php';</script>";
    } else {
        echo "<script>alert('Update failed'); window.history.back();</script>";
    }
}


// DELETE group
$id = intval($_GET['id']);

// Delete dependent ledgers first
mysqli_query($con, "DELETE FROM ledgers WHERE group_id = $id");

// Now delete the group
$delete_query = "DELETE FROM groups WHERE id = $id";
if (mysqli_query($con, $delete_query)) {
    echo "<script>alert('Group and related ledgers deleted'); window.location.href='view-groups.php';</script>";
} else {
    echo "<script>alert('Failed to delete group'); window.location.href='view-groups.php';</script>";
}

?>


