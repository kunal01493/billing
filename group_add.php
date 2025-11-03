<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$parent_groups_query = "SELECT id, group_name, group_type FROM groups WHERE parent_group_id IS NULL AND status = 'Enable' ORDER BY group_name";
$parent_groups_result = mysqli_query($con, $parent_groups_query);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Group Management → Add Group</div>
        <div class="title">Add New Account Group</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view_groups.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form method="POST" action="action/process-group.php" id="groupForm">
            <input type="hidden" name="action" value="add">
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="group_name">📊 Group Name *</label>
                    <input type="text" name="group_name" id="group_name" 
                        placeholder="Enter group name" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="group_code">🔢 Group Code</label>
                    <input type="text" name="group_code" id="group_code" 
                        placeholder="Enter group code (optional)" maxlength="20">
                </div>

                <div class="form-group">
                    <label for="parent_group_id">🌳 Parent Group</label>
                    <select name="parent_group_id" id="parent_group_id">
                        <option value="">Select Parent Group (Optional)</option>
                        <?php
                        if ($parent_groups_result && mysqli_num_rows($parent_groups_result) > 0) {
                            while ($parent_group = mysqli_fetch_assoc($parent_groups_result)) {
                                $type_icon = '';
                                switch (strtolower($parent_group['group_type'])) {
                                    case 'asset': $type_icon = '🏢'; break;
                                    case 'liability': $type_icon = '💳'; break;
                                    case 'income': $type_icon = '📈'; break;
                                    case 'expense': $type_icon = '📉'; break;
                                }
                                echo "<option value='{$parent_group['id']}'>{$type_icon} {$parent_group['group_name']}</option>";
                            }
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="group_type">📋 Group Type *</label>
                    <select name="group_type" id="group_type" required>
                        <option value="">Select Group Type</option>
                        <option value="Asset">🏢 Asset</option>
                        <option value="Liability">💳 Liability</option>
                        <option value="Income">📈 Income</option>
                        <option value="Expense">📉 Expense</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">🔄 Status</label>
                    <select name="status" id="status">
                        <option value="Enable" selected>✅ Enable</option>
                        <option value="Disable">❌ Disable</option>
                    </select>
                </div>
            </div>

            <div class="button-bar">
                <button type="submit" class="btn btn-primary">
                    ➕ Add Group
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
    if (confirm('Are you sure you want to reset the form? All entered data will be lost.')) {
        document.getElementById('groupForm').reset();
        document.getElementById('group_name').focus();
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
include_once("./section/foot.php");
?>