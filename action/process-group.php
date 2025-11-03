<?php
session_start();
include_once("../includes/dbconfig.php");

function redirectWithMessage($message, $type, $location) {
    $_SESSION[$type] = $message;
    header("Location: " . $location);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    redirectWithMessage("Invalid request method.", "error_message", "../view_groups.php");
}

$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action == 'delete') {
    $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
    
    if ($group_id <= 0) {
        redirectWithMessage("Invalid group ID.", "error_message", "../view_groups.php");
    }
    
    $child_check_query = "SELECT COUNT(*) as count FROM groups WHERE parent_group_id = ?";
    $child_check_stmt = mysqli_prepare($con, $child_check_query);
    
    if (!$child_check_stmt) {
        redirectWithMessage("Database error: " . mysqli_error($con), "error_message", "../view_groups.php");
    }
    
    mysqli_stmt_bind_param($child_check_stmt, "i", $group_id);
    mysqli_stmt_execute($child_check_stmt);
    $child_result = mysqli_stmt_get_result($child_check_stmt);
    $child_count = mysqli_fetch_assoc($child_result)['count'];
    mysqli_stmt_close($child_check_stmt);
    
    if ($child_count > 0) {
        redirectWithMessage("Cannot delete group. It has " . $child_count . " child groups associated with it.", "error_message", "../view_groups.php");
    }
    
    $delete_query = "DELETE FROM groups WHERE id = ?";
    $delete_stmt = mysqli_prepare($con, $delete_query);
    
    if (!$delete_stmt) {
        redirectWithMessage("Database error: " . mysqli_error($con), "error_message", "../view_groups.php");
    }
    
    mysqli_stmt_bind_param($delete_stmt, "i", $group_id);
    
    if (mysqli_stmt_execute($delete_stmt)) {
        if (mysqli_affected_rows($con) > 0) {
            mysqli_stmt_close($delete_stmt);
            redirectWithMessage("Group deleted successfully!", "success_message", "../view_groups.php");
        } else {
            mysqli_stmt_close($delete_stmt);
            redirectWithMessage("Group not found or could not be deleted.", "error_message", "../view_groups.php");
        }
    } else {
        mysqli_stmt_close($delete_stmt);
        redirectWithMessage("Error deleting group: " . mysqli_error($con), "error_message", "../view_groups.php");
    }
}

if ($action == 'toggle_status') {
    $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
    $current_status = isset($_POST['current_status']) ? $_POST['current_status'] : '';
    
    if ($group_id <= 0) {
        redirectWithMessage("Invalid group ID.", "error_message", "../view_groups.php");
    }
    
    $new_status = ($current_status == 'Enable') ? 'Disable' : 'Enable';
    
    $update_query = "UPDATE groups SET status = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($con, $update_query);
    
    if (!$update_stmt) {
        redirectWithMessage("Database error: " . mysqli_error($con), "error_message", "../view_groups.php");
    }
    
    mysqli_stmt_bind_param($update_stmt, "si", $new_status, $group_id);
    
    if (mysqli_stmt_execute($update_stmt)) {
        if (mysqli_affected_rows($con) > 0) {
            mysqli_stmt_close($update_stmt);
            redirectWithMessage("Group status updated successfully to " . $new_status . "!", "success_message", "../view_groups.php");
        } else {
            mysqli_stmt_close($update_stmt);
            redirectWithMessage("Group not found or status unchanged.", "error_message", "../view_groups.php");
        }
    } else {
        mysqli_stmt_close($update_stmt);
        redirectWithMessage("Error updating group status: " . mysqli_error($con), "error_message", "../view_groups.php");
    }
}

if ($action == 'add' || $action == 'edit') {
    $group_name = isset($_POST['group_name']) ? trim($_POST['group_name']) : '';
    $group_code = isset($_POST['group_code']) ? trim($_POST['group_code']) : '';
    $parent_group_id = isset($_POST['parent_group_id']) && $_POST['parent_group_id'] !== '' ? intval($_POST['parent_group_id']) : null;
    $group_type = isset($_POST['group_type']) ? $_POST['group_type'] : '';
    $status = isset($_POST['status']) ? $_POST['status'] : 'Enable';
    
    if (empty($group_name)) {
        $redirect_url = ($action == 'add') ? "../group_add.php" : "../group_edit.php?id=" . intval($_POST['group_id']);
        redirectWithMessage("Group name is required.", "error_message", $redirect_url);
    }
    
    if (empty($group_type)) {
        $redirect_url = ($action == 'add') ? "../group_add.php" : "../group_edit.php?id=" . intval($_POST['group_id']);
        redirectWithMessage("Group type is required.", "error_message", $redirect_url);
    }
    
    if (!in_array($group_type, ['Asset', 'Liability', 'Income', 'Expense'])) {
        $redirect_url = ($action == 'add') ? "../group_add.php" : "../group_edit.php?id=" . intval($_POST['group_id']);
        redirectWithMessage("Invalid group type.", "error_message", $redirect_url);
    }
    
    if (!in_array($status, ['Enable', 'Disable'])) {
        $redirect_url = ($action == 'add') ? "../group_add.php" : "../group_edit.php?id=" . intval($_POST['group_id']);
        redirectWithMessage("Invalid status.", "error_message", $redirect_url);
    }
    
    if ($action == 'add') {
        $check_name_query = "SELECT id FROM groups WHERE group_name = ?";
        $check_name_stmt = mysqli_prepare($con, $check_name_query);
        
        if (!$check_name_stmt) {
            redirectWithMessage("Database error: " . mysqli_error($con), "error_message", "../group_add.php");
        }
        
        mysqli_stmt_bind_param($check_name_stmt, "s", $group_name);
        mysqli_stmt_execute($check_name_stmt);
        $name_result = mysqli_stmt_get_result($check_name_stmt);
        
        if (mysqli_num_rows($name_result) > 0) {
            mysqli_stmt_close($check_name_stmt);
            redirectWithMessage("Group name already exists. Please choose a different name.", "error_message", "../group_add.php");
        }
        mysqli_stmt_close($check_name_stmt);
        
        if (!empty($group_code)) {
            $check_code_query = "SELECT id FROM groups WHERE group_code = ?";
            $check_code_stmt = mysqli_prepare($con, $check_code_query);
            
            if (!$check_code_stmt) {
                redirectWithMessage("Database error: " . mysqli_error($con), "error_message", "../group_add.php");
            }
            
            mysqli_stmt_bind_param($check_code_stmt, "s", $group_code);
            mysqli_stmt_execute($check_code_stmt);
            $code_result = mysqli_stmt_get_result($check_code_stmt);
            
            if (mysqli_num_rows($code_result) > 0) {
                mysqli_stmt_close($check_code_stmt);
                redirectWithMessage("Group code already exists. Please choose a different code.", "error_message", "../group_add.php");
            }
            mysqli_stmt_close($check_code_stmt);
        }
        
        $insert_query = "INSERT INTO groups (group_name, group_code, parent_group_id, group_type, status) VALUES (?, ?, ?, ?, ?)";
        $insert_stmt = mysqli_prepare($con, $insert_query);
        
        if (!$insert_stmt) {
            redirectWithMessage("Database error: " . mysqli_error($con), "error_message", "../group_add.php");
        }
        
        mysqli_stmt_bind_param($insert_stmt, "ssiss", $group_name, $group_code, $parent_group_id, $group_type, $status);
        
        if (mysqli_stmt_execute($insert_stmt)) {
            mysqli_stmt_close($insert_stmt);
            redirectWithMessage("Group added successfully!", "success_message", "../group_add.php");
        } else {
            mysqli_stmt_close($insert_stmt);
            redirectWithMessage("Error adding group: " . mysqli_error($con), "error_message", "../group_add.php");
        }
    }
    
    if ($action == 'edit') {
        $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
        
        if ($group_id <= 0) {
            redirectWithMessage("Invalid group ID.", "error_message", "../view_groups.php");
        }
        
        $check_name_query = "SELECT id FROM groups WHERE group_name = ? AND id != ?";
        $check_name_stmt = mysqli_prepare($con, $check_name_query);
        
        if (!$check_name_stmt) {
            redirectWithMessage("Database error: " . mysqli_error($con), "error_message", "../group_edit.php?id=" . $group_id);
        }
        
        mysqli_stmt_bind_param($check_name_stmt, "si", $group_name, $group_id);
        mysqli_stmt_execute($check_name_stmt);
        $name_result = mysqli_stmt_get_result($check_name_stmt);
        
        if (mysqli_num_rows($name_result) > 0) {
            mysqli_stmt_close($check_name_stmt);
            redirectWithMessage("Group name already exists. Please choose a different name.", "error_message", "../group_edit.php?id=" . $group_id);
        }
        mysqli_stmt_close($check_name_stmt);
        
        if (!empty($group_code)) {
            $check_code_query = "SELECT id FROM groups WHERE group_code = ? AND id != ?";
            $check_code_stmt = mysqli_prepare($con, $check_code_query);
            
            if (!$check_code_stmt) {
                redirectWithMessage("Database error: " . mysqli_error($con), "error_message", "../group_edit.php?id=" . $group_id);
            }
            
            mysqli_stmt_bind_param($check_code_stmt, "si", $group_code, $group_id);
            mysqli_stmt_execute($check_code_stmt);
            $code_result = mysqli_stmt_get_result($check_code_stmt);
            
            if (mysqli_num_rows($code_result) > 0) {
                mysqli_stmt_close($check_code_stmt);
                redirectWithMessage("Group code already exists. Please choose a different code.", "error_message", "../group_edit.php?id=" . $group_id);
            }
            mysqli_stmt_close($check_code_stmt);
        }
        
        $update_query = "UPDATE groups SET group_name = ?, group_code = ?, parent_group_id = ?, group_type = ?, status = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($con, $update_query);
        
        if (!$update_stmt) {
            redirectWithMessage("Database error: " . mysqli_error($con), "error_message", "../group_edit.php?id=" . $group_id);
        }
        
        mysqli_stmt_bind_param($update_stmt, "ssissi", $group_name, $group_code, $parent_group_id, $group_type, $status, $group_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            if (mysqli_affected_rows($con) >= 0) {
                mysqli_stmt_close($update_stmt);
                redirectWithMessage("Group updated successfully!", "success_message", "../group_edit.php?id=" . $group_id);
            } else {
                mysqli_stmt_close($update_stmt);
                redirectWithMessage("No changes were made.", "error_message", "../group_edit.php?id=" . $group_id);
            }
        } else {
            mysqli_stmt_close($update_stmt);
            redirectWithMessage("Error updating group: " . mysqli_error($con), "error_message", "../group_edit.php?id=" . $group_id);
        }
    }
}

redirectWithMessage("Invalid action.", "error_message", "../view_groups.php");
?>