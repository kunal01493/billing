<?php
include_once("./includes/dbconfig.php");

$group_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$new_status = isset($_GET['status']) ? $_GET['status'] : '';

if (!$group_id || !in_array($new_status, ['Enable', 'Disable'])) {
    header("Location: view_groups.php?error=Invalid parameters");
    exit();
}


$group_query = "SELECT group_name, status FROM groups WHERE id = ?";
$group_stmt = mysqli_prepare($con, $group_query);
mysqli_stmt_bind_param($group_stmt, "i", $group_id);
mysqli_stmt_execute($group_stmt);
$group_result = mysqli_stmt_get_result($group_stmt);
$group_data = mysqli_fetch_assoc($group_result);

if (!$group_data) {
    header("Location: view_groups.php?error=Group not found");
    exit();
}


$update_query = "UPDATE groups SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
$update_stmt = mysqli_prepare($con, $update_query);
mysqli_stmt_bind_param($update_stmt, "si", $new_status, $group_id);

if (mysqli_stmt_execute($update_stmt)) {
    $status_text = ($new_status == 'Enable') ? 'enabled' : 'disabled';
    header("Location: view_groups.php?success=Group '" . urlencode($group_data['group_name']) . "' $status_text successfully");
} else {
    header("Location: view_groups.php?error=Error updating group status: " . urlencode(mysqli_error($con)));
}
exit();
?>