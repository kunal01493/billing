<?php
include_once("../includes/dbconfig.php");

if (!isset($_POST['action']) && !isset($_GET['action'])) {
    header("Location: ../view_units.php");
    exit;
}

$action = isset($_POST['action']) ? $_POST['action'] : $_GET['action'];

if ($action == 'add' && isset($_POST['addunit'])) {
    $unit_name = trim($_POST['unit_name']);
    $unit_symbol = trim($_POST['unit_symbol']);
    $unit_type = $_POST['unit_type'];
    $status = $_POST['status'];
    
    if (empty($unit_name) || empty($unit_symbol)) {
        echo "<script>alert('Please fill all required fields!'); window.history.back();</script>";
        exit;
    }
    
    $check_query = "SELECT id FROM units WHERE unit_symbol = ?";
    $check_stmt = mysqli_prepare($con, $check_query);
    if ($check_stmt) {
        mysqli_stmt_bind_param($check_stmt, "s", $unit_symbol);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            echo "<script>alert('Unit symbol already exists!'); window.history.back();</script>";
            exit;
        }
        mysqli_stmt_close($check_stmt);
    }
    
    $insert_query = "INSERT INTO units (unit_name, unit_symbol, unit_type, status) VALUES (?, ?, ?, ?)";
    $insert_stmt = mysqli_prepare($con, $insert_query);
    
    if ($insert_stmt) {
        mysqli_stmt_bind_param($insert_stmt, "ssss", $unit_name, $unit_symbol, $unit_type, $status);
        
        if (mysqli_stmt_execute($insert_stmt)) {
            echo "<script>alert('Unit added successfully!'); window.location.href='../view_units.php';</script>";
        } else {
            echo "<script>alert('Error adding unit: " . mysqli_error($con) . "'); window.history.back();</script>";
        }
        mysqli_stmt_close($insert_stmt);
    } else {
        echo "<script>alert('Database error!'); window.history.back();</script>";
    }
}

elseif ($action == 'edit' && isset($_POST['editunit'])) {
    $id = (int)$_POST['id'];
    $unit_name = trim($_POST['unit_name']);
    $unit_symbol = trim($_POST['unit_symbol']);
    $unit_type = $_POST['unit_type'];
    $status = $_POST['status'];
    
    if ($id <= 0 || empty($unit_name) || empty($unit_symbol)) {
        echo "<script>alert('Please fill all required fields!'); window.history.back();</script>";
        exit;
    }
    
    $check_query = "SELECT id FROM units WHERE unit_symbol = ? AND id != ?";
    $check_stmt = mysqli_prepare($con, $check_query);
    if ($check_stmt) {
        mysqli_stmt_bind_param($check_stmt, "si", $unit_symbol, $id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            echo "<script>alert('Unit symbol already exists!'); window.history.back();</script>";
            exit;
        }
        mysqli_stmt_close($check_stmt);
    }
    
    $update_query = "UPDATE units SET unit_name = ?, unit_symbol = ?, unit_type = ?, status = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($con, $update_query);
    
    if ($update_stmt) {
        mysqli_stmt_bind_param($update_stmt, "ssssi", $unit_name, $unit_symbol, $unit_type, $status, $id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            echo "<script>alert('Unit updated successfully!'); window.location.href='../view_units.php';</script>";
        } else {
            echo "<script>alert('Error updating unit: " . mysqli_error($con) . "'); window.history.back();</script>";
        }
        mysqli_stmt_close($update_stmt);
    } else {
        echo "<script>alert('Database error!'); window.history.back();</script>";
    }
}

elseif ($action == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if ($id <= 0) {
        echo "<script>alert('Invalid unit ID!'); window.location.href='../view_units.php';</script>";
        exit;
    }
    
    $delete_query = "DELETE FROM units WHERE id = ?";
    $delete_stmt = mysqli_prepare($con, $delete_query);
    
    if ($delete_stmt) {
        mysqli_stmt_bind_param($delete_stmt, "i", $id);
        
        if (mysqli_stmt_execute($delete_stmt)) {
            if (mysqli_stmt_affected_rows($delete_stmt) > 0) {
                echo "<script>alert('Unit deleted successfully!'); window.location.href='../view_units.php';</script>";
            } else {
                echo "<script>alert('Unit not found!'); window.location.href='../view_units.php';</script>";
            }
        } else {
            echo "<script>alert('Error deleting unit: " . mysqli_error($con) . "'); window.location.href='../view_units.php';</script>";
        }
        mysqli_stmt_close($delete_stmt);
    } else {
        echo "<script>alert('Database error!'); window.location.href='../view_units.php';</script>";
    }
}

else {
    header("Location: ../view_units.php");
    exit;
}
?>