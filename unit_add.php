<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Unit Management → Add Unit</div>
        <div class="title">Add New Unit</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view_units.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form id="unitForm" method="POST" action="action/unit_process.php">
            <input type="hidden" name="action" value="add">
            
            <div class="form-section">
                <h3>📏 Unit Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="unit_name" class="required">Unit Name</label>
                        <input type="text" name="unit_name" id="unit_name" required 
                               placeholder="Enter unit name (e.g., Kilograms)" maxlength="100">
                    </div>
                    
                    <div class="form-group">
                        <label for="unit_symbol" class="required">Unit Symbol</label>
                        <input type="text" name="unit_symbol" id="unit_symbol" required 
                               placeholder="Enter unit symbol (e.g., Kg)" maxlength="20">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="unit_type">Unit Type</label>
                        <select name="unit_type" id="unit_type">
                            <option value="Simple" selected>📏 Simple</option>
                            <option value="Compound">📐 Compound</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status">
                            <option value="Enable" selected>✅ Enable</option>
                            <option value="Disable">❌ Disable</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="addunit" class="btn btn-primary">
                    💾 Save Unit
                </button>
                <button type="button" class="btn" onclick="resetForm()">
                    🔄 Reset
                </button>
                <button type="button" class="btn" onclick="window.location.href='view-units.php'">
                    ↩️ Back to List
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('unitForm').addEventListener('submit', function(e) {
    const unitName = document.getElementById('unit_name').value.trim();
    const unitSymbol = document.getElementById('unit_symbol').value.trim();
    
    if (!unitName) {
        alert('Please enter unit name');
        document.getElementById('unit_name').focus();
        e.preventDefault();
        return;
    }
    
    if (!unitSymbol) {
        alert('Please enter unit symbol');
        document.getElementById('unit_symbol').focus();
        e.preventDefault();
        return;
    }
});

function resetForm() {
    document.getElementById('unitForm').reset();
    document.getElementById('unit_name').focus();
}

document.getElementById('unit_name').focus();
</script>

<?php include_once("./section/foot.php"); ?>