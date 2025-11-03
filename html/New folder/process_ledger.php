<?php
include("./includes/dbconfig.php");

if (isset($_POST['submit'])) {
    $ledger_name = trim($_POST['ledger_name']);
    $group_id = $_POST['group_id'];
    $opening_balance = $_POST['opening_balance'];
    $type = $_POST['type'];
    $status = $_POST['status'];

    $query = "INSERT INTO ledgers (ledger_name, group_id, opening_balance, type, status) VALUES (?, ?, ?, ?, ?)";
    $stmt = $con->prepare($query);
    $stmt->bind_param("sidss", $ledger_name, $group_id, $opening_balance, $type, $status);

    if ($stmt->execute()) {
        header("Location: view-ledgers.php?msg=Ledger created successfully");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
}


// --- UPDATE LEDGER ---
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $ledger_name = trim($_POST['ledger_name']);
    $group_id = intval($_POST['group_id']);
    $opening_balance = floatval($_POST['opening_balance']);
    $type = $_POST['type'];
    $status = $_POST['status'];

    $query = "UPDATE ledgers SET 
                ledger_name = ?, 
                group_id = ?, 
                opening_balance = ?, 
                type = ?, 
                status = ? 
              WHERE id = ?";

    $stmt = $con->prepare($query);
    $stmt->bind_param("sidssi", $ledger_name, $group_id, $opening_balance, $type, $status, $id);

    if ($stmt->execute()) {
        echo "<script>alert('Ledger updated successfully'); window.location.href='view-ledgers.php';</script>";
    } else {
        echo "<script>alert('Error updating ledger'); window.location.href='view-ledgers.php';</script>";
    }
    exit;
}

//Delete
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Delete ledger
    $delete_query = "DELETE FROM ledgers WHERE id = $id";
    if (mysqli_query($con, $delete_query)) {
        echo "<script>alert('Ledger deleted successfully'); window.location.href='view-ledgers.php';</script>";
    } else {
        echo "<script>alert('Error deleting ledger'); window.location.href='view-ledgers.php';</script>";
    }
} else {
    echo "<script>alert('Invalid request'); window.location.href='view-ledgers.php';</script>";
}
?>