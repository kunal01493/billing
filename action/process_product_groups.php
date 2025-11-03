<?php
include_once("../includes/dbconfig.php");
$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');
$redirect_url = '../view_product_groups.php';

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $group_name = trim($_POST['group_name']);
    $status = $_POST['status'];
    
    if (empty($group_name)) {
        header("Location: add_product_groups.php?error=" . urlencode("Group name is required"));
        exit();
    }
    
    if (strlen($group_name) < 2) {
        header("Location: add_product_groups.php?error=" . urlencode("Group name must be at least 2 characters long"));
        exit();
    }
    
    $check_query = "SELECT id FROM product_groups WHERE group_name = ?";
    $check_stmt = mysqli_prepare($con, $check_query);
    
    if ($check_stmt) {
        mysqli_stmt_bind_param($check_stmt, "s", $group_name);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            mysqli_stmt_close($check_stmt);
            header("Location: add_product_groups.php?error=" . urlencode("Group name already exists"));
            exit();
        }
        mysqli_stmt_close($check_stmt);
    }
    
    $insert_query = "INSERT INTO product_groups (group_name, status) VALUES (?, ?)";
    $insert_stmt = mysqli_prepare($con, $insert_query);
    
    if ($insert_stmt) {
        mysqli_stmt_bind_param($insert_stmt, "ss", $group_name, $status);
        
        if (mysqli_stmt_execute($insert_stmt)) {
            mysqli_stmt_close($insert_stmt);
            header("Location: $redirect_url?success=" . urlencode("Product group added successfully"));
            exit();
        } else {
            mysqli_stmt_close($insert_stmt);
            header("Location: add_product_groups.php?error=" . urlencode("Failed to add product group. Please try again."));
            exit();
        }
    } else {
        header("Location: add_product_groups.php?error=" . urlencode("Database error. Please try again."));
        exit();
    }
}


elseif ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $group_name = trim($_POST['group_name']);
    $status = $_POST['status'];
    
    if (empty($group_name)) {
        header("Location: edit_product_groups.php?id=$id&error=" . urlencode("Group name is required"));
        exit();
    }
    
    if (strlen($group_name) < 2) {
        header("Location: edit_product_groups.php?id=$id&error=" . urlencode("Group name must be at least 2 characters long"));
        exit();
    }
    
    
    $check_query = "SELECT id FROM product_groups WHERE group_name = ? AND id != ?";
    $check_stmt = mysqli_prepare($con, $check_query);
    
    if ($check_stmt) {
        mysqli_stmt_bind_param($check_stmt, "si", $group_name, $id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            mysqli_stmt_close($check_stmt);
            header("Location: edit_product_groups.php?id=$id&error=" . urlencode("Group name already exists"));
            exit();
        }
        mysqli_stmt_close($check_stmt);
    }
    
    $update_query = "UPDATE product_groups SET group_name = ?, status = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($con, $update_query);
    
    if ($update_stmt) {
        mysqli_stmt_bind_param($update_stmt, "ssi", $group_name, $status, $id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            mysqli_stmt_close($update_stmt);
            header("Location: $redirect_url?success=" . urlencode("Product group updated successfully"));
            exit();
        } else {
            mysqli_stmt_close($update_stmt);
            header("Location: edit_product_groups.php?id=$id&error=" . urlencode("Failed to update product group. Please try again."));
            exit();
        }
    } else {
        header("Location: edit_product_groups.php?id=$id&error=" . urlencode("Database error. Please try again."));
        exit();
    }
}

elseif ($action === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    
    $delete_query = "DELETE FROM product_groups WHERE id = ?";
    $delete_stmt = mysqli_prepare($con, $delete_query);
    
    if ($delete_stmt) {
        mysqli_stmt_bind_param($delete_stmt, "i", $id);
        
        if (mysqli_stmt_execute($delete_stmt)) {
            $affected_rows = mysqli_stmt_affected_rows($delete_stmt);
            mysqli_stmt_close($delete_stmt);
            
            if ($affected_rows > 0) {
                header("Location: $redirect_url?success=" . urlencode("Product group deleted successfully"));
                exit();
            } else {
                header("Location: $redirect_url?error=" . urlencode("Product group not found"));
                exit();
            }
        } else {
            mysqli_stmt_close($delete_stmt);
            header("Location: $redirect_url?error=" . urlencode("Failed to delete product group. Please try again."));
            exit();
        }
    } else {
        header("Location: $redirect_url?error=" . urlencode("Database error. Please try again."));
        exit();
    }
}

elseif ($action === 'toggle_status' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    
    $get_status_query = "SELECT status FROM product_groups WHERE id = ?";
    $get_status_stmt = mysqli_prepare($con, $get_status_query);
    
    if ($get_status_stmt) {
        mysqli_stmt_bind_param($get_status_stmt, "i", $id);
        mysqli_stmt_execute($get_status_stmt);
        $status_result = mysqli_stmt_get_result($get_status_stmt);
        $status_row = mysqli_fetch_assoc($status_result);
        mysqli_stmt_close($get_status_stmt);
        
        if ($status_row) {
            $new_status = ($status_row['status'] === 'active') ? 'inactive' : 'active';
            
            $update_status_query = "UPDATE product_groups SET status = ? WHERE id = ?";
            $update_status_stmt = mysqli_prepare($con, $update_status_query);
            
            if ($update_status_stmt) {
                mysqli_stmt_bind_param($update_status_stmt, "si", $new_status, $id);
                
                if (mysqli_stmt_execute($update_status_stmt)) {
                    mysqli_stmt_close($update_status_stmt);
                    header("Location: $redirect_url?success=" . urlencode("Status updated successfully"));
                    exit();
                } else {
                    mysqli_stmt_close($update_status_stmt);
                    header("Location: $redirect_url?error=" . urlencode("Failed to update status. Please try again."));
                    exit();
                }
            }
        } else {
            header("Location: $redirect_url?error=" . urlencode("Product group not found"));
            exit();
        }
    } else {
        header("Location: $redirect_url?error=" . urlencode("Database error. Please try again."));
        exit();
    }
}


else {
    header("Location: $redirect_url");
    exit();
}
?>