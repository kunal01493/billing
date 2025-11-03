<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$group_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$group = null;
$error_message = '';

if ($group_id > 0) {
    $query = "SELECT * FROM product_groups WHERE id = ?";
    $stmt = mysqli_prepare($con, $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $group_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $group = mysqli_fetch_assoc($result);
        } else {
            $error_message = "Product group not found.";
        }
        mysqli_stmt_close($stmt);
    } else {
        $error_message = "Database error occurred.";
    }
} else {
    $error_message = "Invalid group ID.";
}
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Product Group Management → Edit</div>
        <div class="title">Edit Product Group</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view-p-groups.php'" title="Close">×</button>
</div>

<div class="container">
    <?php if ($error_message): ?>
    <div class="error-message">
        <strong>❌ Error:</strong> <?php echo htmlspecialchars($error_message); ?>
        <br><br>
        <a href="view_product_groups.php" class="btn btn-primary">← Back to Product Groups</a>
    </div>
    <?php else: ?>
    
    <div class="form-container">
        <form method="POST" action="action/process_product_groups.php" id="productGroupForm">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="group_id" value="<?php echo $group['id']; ?>">
            
            <div class="form-section">
                <h3>📦 Product Group Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="group_name">Group Name <span class="required">*</span></label>
                        <input type="text" id="group_name" name="group_name" required 
                               placeholder="Enter product group name" 
                               maxlength="255"
                               value="<?php echo htmlspecialchars($group['group_name']); ?>">
                        <div class="field-hint">Enter a unique name for the product group</div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="Enable" <?php echo ($group['status'] == 'Enable') ? 'selected' : ''; ?>>✅ Active</option>
                            <option value="Disable" <?php echo ($group['status'] == 'Disable') ? 'selected' : ''; ?>>❌ Inactive</option>
                        </select>
                        <div class="field-hint">Set the status of the product group</div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Created At</label>
                        <input type="text" value="<?php echo date('d/m/Y H:i:s', strtotime($group['created_at'])); ?>" readonly class="readonly">
                        <div class="field-hint">Group creation date and time</div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Last Updated</label>
                        <input type="text" value="<?php echo date('d/m/Y H:i:s', strtotime($group['updated_at'])); ?>" readonly class="readonly">
                        <div class="field-hint">Last modification date and time</div>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" name="editpgroup">
                    💾 Update Product Group
                </button>
                <button type="button" class="btn" onclick="window.location.href='view-p-groups.php'">
                    ❌ Cancel
                </button>
                <button type="reset" class="btn">
                    🔄 Reset Changes
                </button>
            </div>
        </form>
    </div>
    
    <?php endif; ?>
</div>

<script>
document.getElementById('productGroupForm').addEventListener('submit', function(e) {
    var groupName = document.getElementById('group_name').value.trim();
    
    if (groupName === '') {
        e.preventDefault();
        alert('Please enter a group name.');
        document.getElementById('group_name').focus();
        return false;
    }
    
    if (groupName.length < 2) {
        e.preventDefault();
        alert('Group name must be at least 2 characters long.');
        document.getElementById('group_name').focus();
        return false;
    }
    
    return true;
});

document.getElementById('group_name').addEventListener('input', function() {
    this.value = this.value.replace(/^\s+/, '');
});
</script>

<?php include_once("./section/foot.php"); ?>