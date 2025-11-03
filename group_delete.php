<?php
include_once("./includes/dbconfig.php");

$group_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$group_id) {
    header("Location: view_groups.php?error=Invalid group ID");
    exit();
}

// Check if group exists
$group_query = "SELECT * FROM groups WHERE id = ?";
$group_stmt = mysqli_prepare($con, $group_query);
mysqli_stmt_bind_param($group_stmt, "i", $group_id);
mysqli_stmt_execute($group_stmt);
$group_result = mysqli_stmt_get_result($group_stmt);
$group_data = mysqli_fetch_assoc($group_result);

if (!$group_data) {
    header("Location: view_groups.php?error=Group not found");
    exit();
}

// Check if group has child groups
$child_query = "SELECT COUNT(*) as child_count FROM groups WHERE parent_group_id = ?";
$child_stmt = mysqli_prepare($con, $child_query);
mysqli_stmt_bind_param($child_stmt, "i", $group_id);
mysqli_stmt_execute($child_stmt);
$child_result = mysqli_stmt_get_result($child_stmt);
$child_data = mysqli_fetch_assoc($child_result);

if ($child_data['child_count'] > 0) {
    header("Location: view_groups.php?error=Cannot delete group with child groups. Please delete or reassign child groups first.");
    exit();
}

// Check if group has ledgers
$ledger_query = "SELECT COUNT(*) as ledger_count FROM ledgers WHERE group_id = ?";
$ledger_stmt = mysqli_prepare($con, $ledger_query);
mysqli_stmt_bind_param($ledger_stmt, "i", $group_id);
mysqli_stmt_execute($ledger_stmt);
$ledger_result = mysqli_stmt_get_result($ledger_stmt);
$ledger_data = mysqli_fetch_assoc($ledger_result);

if ($ledger_data['ledger_count'] > 0) {
    header("Location: view_groups.php?error=Cannot delete group with associated ledgers. Please delete or reassign ledgers first.");
    exit();
}

// If we reach here, it's safe to delete the group
$delete_query = "DELETE FROM groups WHERE id = ?";
$delete_stmt = mysqli_prepare($con, $delete_query);
mysqli_stmt_bind_param($delete_stmt, "i", $group_id);

if (mysqli_stmt_execute($delete_stmt)) {
    header("Location: view_groups.php?success=Group '" . urlencode($group_data['group_name']) . "' deleted successfully");
} else {
    header("Location: view_groups.php?error=Error deleting group: " . urlencode(mysqli_error($con)));
}
exit();
?>