<?php
include_once("./includes/dbconfig.php");

if (isset($_POST['submit'])) {
    $bank_name = trim($_POST['bank_name']);
    $account_holder = trim($_POST['account_holder']);
    $account_number = trim($_POST['account_number']);
    $ifsc_code = trim($_POST['ifsc_code']);
    $branch = trim($_POST['branch']);
    $status = $_POST['status'];

    $query = "INSERT INTO banks (bank_name, account_holder, account_number, ifsc_code, branch, status) 
              VALUES ('$bank_name', '$account_holder', '$account_number', '$ifsc_code', '$branch', '$status')";

    if (mysqli_query($con, $query)) {
        echo "<script>alert('Bank added successfully'); window.location.href='view-banks.php';</script>";
    } else {
        echo "<script>alert('Error adding bank'); window.location.href='add-bank.php';</script>";
    }
}

//update
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $bank_name = trim($_POST['bank_name']);
    $account_holder = trim($_POST['account_holder']);
    $account_number = trim($_POST['account_number']);
    $ifsc_code = trim($_POST['ifsc_code']);
    $branch = trim($_POST['branch']);
    $status = $_POST['status'];

    $query = "UPDATE banks SET 
        bank_name='$bank_name',
        account_holder='$account_holder',
        account_number='$account_number',
        ifsc_code='$ifsc_code',
        branch='$branch',
        status='$status'
        WHERE id=$id";

    if (mysqli_query($con, $query)) {
        echo "<script>alert('Bank updated successfully'); window.location.href='view-banks.php';</script>";
    } else {
        echo "<script>alert('Update failed'); window.location.href='edit-bank.php?id=$id';</script>";
    }
}

//delete

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Optional: Check if record exists
    $check = mysqli_query($con, "SELECT * FROM banks WHERE id = $id");
    if (mysqli_num_rows($check) > 0) {
        // Proceed to delete
        $delete = mysqli_query($con, "DELETE FROM banks WHERE id = $id");

        if ($delete) {
            echo "<script>alert('Bank deleted successfully'); window.location.href='view-banks.php';</script>";
        } else {
            echo "<script>alert('Error deleting bank'); window.location.href='view-banks.php';</script>";
        }
    } else {
        echo "<script>alert('Bank not found'); window.location.href='view-banks.php';</script>";
    }
} else {
    echo "<script>alert('Invalid request'); window.location.href='view-banks.php';</script>";
}
?>