<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Product Group Management → Add New</div>
        <div class="title">Add Product Group</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view_product_groups.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form method="POST" action="action/process_product_groups.php" id="productGroupForm">
            <input type="hidden" name="action" value="add">
            
            <div class="form-section">
                <h3>📦 Product Group Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="group_name">Group Name <span class="required">*</span></label>
                        <input type="text" id="group_name" name="group_name" required 
                               placeholder="Enter product group name" 
                               maxlength="255">
                        <div class="field-hint">Enter a unique name for the product group</div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="Enable" selected>✅ Active</option>
                            <option value="Disable">❌ Inactive</option>
                        </select>
                        <div class="field-hint">Set the initial status of the product group</div>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" name="addpgroup">
                    💾 Save Product Group
                </button>
                <button type="button" class="btn" onclick="window.location.href='view-p-groups.php'">
                    ❌ Cancel
                </button>
                <button type="reset" class="btn">
                    🔄 Reset Form
                </button>
            </div>
        </form>
    </div>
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