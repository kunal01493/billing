<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$group_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($group_id <= 0) {
    header("Location: view_groups.php");
    exit();
}

$group_query = "SELECT * FROM groups WHERE id = ?";
$group_stmt = mysqli_prepare($con, $group_query);
mysqli_stmt_bind_param($group_stmt, "i", $group_id);
mysqli_stmt_execute($group_stmt);
$group_result = mysqli_stmt_get_result($group_stmt);

if (mysqli_num_rows($group_result) == 0) {
    mysqli_stmt_close($group_stmt);
    header("Location: view_groups.php");
    exit();
}

$group_data = mysqli_fetch_assoc($group_result);
mysqli_stmt_close($group_stmt);

$parent_groups_query = "SELECT id, group_name, group_type FROM groups WHERE parent_group_id IS NULL AND status = 'Enable' AND id != ? ORDER BY group_name";
$parent_groups_stmt = mysqli_prepare($con, $parent_groups_query);
mysqli_stmt_bind_param($parent_groups_stmt, "i", $group_id);
mysqli_stmt_execute($parent_groups_stmt);
$parent_groups_result = mysqli_stmt_get_result($parent_groups_stmt);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Group Management → Edit Group</div>
        <div class="title">Edit Account Group</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view_groups.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form method="POST" action="action/process-group.php" id="groupForm">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="group_id" value="<?php echo $group_id; ?>">
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="group_name">📊 Group Name *</label>
                    <input type="text" name="group_name" id="group_name" 
                        value="<?php echo htmlspecialchars($group_data['group_name']); ?>"
                        placeholder="Enter group name" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="group_code">🔢 Group Code</label>
                    <input type="text" name="group_code" id="group_code" 
                        value="<?php echo htmlspecialchars($group_data['group_code']); ?>"
                        placeholder="Enter group code (optional)" maxlength="20">
                </div>

                <div class="form-group">
                    <label for="parent_group_id">🌳 Parent Group</label>
                    <select name="parent_group_id" id="parent_group_id">
                        <option value="">Select Parent Group (Optional)</option>
                        <?php
                        if ($parent_groups_result && mysqli_num_rows($parent_groups_result) > 0) {
                            while ($parent_group = mysqli_fetch_assoc($parent_groups_result)) {
                                $selected = ($group_data['parent_group_id'] == $parent_group['id']) ? 'selected' : '';
                                $type_icon = '';
                                switch (strtolower($parent_group['group_type'])) {
                                    case 'asset': $type_icon = '🏢'; break;
                                    case 'liability': $type_icon = '💳'; break;
                                    case 'income': $type_icon = '📈'; break;
                                    case 'expense': $type_icon = '📉'; break;
                                }
                                echo "<option value='{$parent_group['id']}' $selected>{$type_icon} {$parent_group['group_name']}</option>";
                            }
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="group_type">📋 Group Type *</label>
                    <select name="group_type" id="group_type" required>
                        <option value="">Select Group Type</option>
                        <option value="Asset" <?php echo ($group_data['group_type'] == 'Asset') ? 'selected' : ''; ?>>🏢 Asset</option>
                        <option value="Liability" <?php echo ($group_data['group_type'] == 'Liability') ? 'selected' : ''; ?>>💳 Liability</option>
                        <option value="Income" <?php echo ($group_data['group_type'] == 'Income') ? 'selected' : ''; ?>>📈 Income</option>
                        <option value="Expense" <?php echo ($group_data['group_type'] == 'Expense') ? 'selected' : ''; ?>>📉 Expense</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">🔄 Status</label>
                    <select name="status" id="status">
                        <option value="Enable" <?php echo ($group_data['status'] == 'Enable') ? 'selected' : ''; ?>>✅ Enable</option>
                        <option value="Disable" <?php echo ($group_data['status'] == 'Disable') ? 'selected' : ''; ?>>❌ Disable</option>
                    </select>
                </div>
            </div>

            <div class="button-bar">
                <button type="submit" class="btn btn-primary">
                    ✏️ Update Group
                </button>
                <button type="button" class="btn" onclick="resetForm()">
                    🔄 Reset
                </button>
                <button type="button" class="btn" onclick="window.location.href='view_groups.php'">
                    ◀️ Back to List
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function resetForm() {
    if (confirm('Are you sure you want to reset the form? All changes will be lost.')) {
        location.reload();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('group_name').focus();
    
    <?php if (isset($_SESSION['success_message'])): ?>
        alert("✅ Success: <?php echo addslashes($_SESSION['success_message']); ?>");
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        alert("❌ Error: <?php echo addslashes($_SESSION['error_message']); ?>");
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
});

document.getElementById('groupForm').addEventListener('submit', function(e) {
    const groupName = document.getElementById('group_name').value.trim();
    const groupType = document.getElementById('group_type').value;
    
    if (!groupName) {
        alert('Please enter group name.');
        e.preventDefault();
        document.getElementById('group_name').focus();
        return false;
    }
    
    if (!groupType) {
        alert('Please select group type.');
        e.preventDefault();
        document.getElementById('group_type').focus();
        return false;
    }
    
    return true;
});
</script>

<?php
mysqli_stmt_close($parent_groups_stmt);
include_once("./section/foot.php");
?>