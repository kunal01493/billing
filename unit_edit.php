<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$unit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$unit = null;

if ($unit_id > 0) {
    $query = "SELECT * FROM units WHERE id = ?";
    $stmt = mysqli_prepare($con, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $unit_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($result && mysqli_num_rows($result) > 0) {
            $unit = mysqli_fetch_assoc($result);
        }
        mysqli_stmt_close($stmt);
    }
}

if (!$unit) {
    echo "<script>alert('Unit not found!'); window.location.href='view_units.php';</script>";
    exit;
}
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Unit Management → Edit Unit</div>
        <div class="title">Edit Unit - <?php echo htmlspecialchars($unit['unit_name']); ?></div>
    </div>
    <button class="close-btn" onclick="window.location.href='view-units.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form id="unitForm" method="POST" action="action/unit_process.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?php echo $unit['id']; ?>">
            
            <div class="form-section">
                <h3>📏 Unit Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="unit_name" class="required">Unit Name</label>
                        <input type="text" name="unit_name" id="unit_name" required 
                               placeholder="Enter unit name (e.g., Kilograms)" maxlength="100"
                               value="<?php echo htmlspecialchars($unit['unit_name']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="unit_symbol" class="required">Unit Symbol</label>
                        <input type="text" name="unit_symbol" id="unit_symbol" required 
                               placeholder="Enter unit symbol (e.g., Kg)" maxlength="20"
                               value="<?php echo htmlspecialchars($unit['unit_symbol']); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="unit_type">Unit Type</label>
                        <select name="unit_type" id="unit_type">
                            <option value="Simple" <?php echo ($unit['unit_type'] == 'Simple') ? 'selected' : ''; ?>>📏 Simple</option>
                            <option value="Compound" <?php echo ($unit['unit_type'] == 'Compound') ? 'selected' : ''; ?>>📐 Compound</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status">
                            <option value="Enable" <?php echo ($unit['status'] == 'Enable') ? 'selected' : ''; ?>>✅ Enable</option>
                            <option value="Disable" <?php echo ($unit['status'] == 'Disable') ? 'selected' : ''; ?>>❌ Disable</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Created Date</label>
                        <input type="text" value="<?php echo date('d/m/Y H:i:s', strtotime($unit['created_at'])); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>Last Updated</label>
                        <input type="text" value="<?php echo date('d/m/Y H:i:s', strtotime($unit['updated_at'])); ?>" readonly>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="editunit" class="btn btn-primary">
                    💾 Update Unit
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
const originalValues = {
    unit_name: '<?php echo addslashes($unit['unit_name']); ?>',
    unit_symbol: '<?php echo addslashes($unit['unit_symbol']); ?>',
    unit_type: '<?php echo $unit['unit_type']; ?>',
    status: '<?php echo $unit['status']; ?>'
};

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
    document.getElementById('unit_name').value = originalValues.unit_name;
    document.getElementById('unit_symbol').value = originalValues.unit_symbol;
    document.getElementById('unit_type').value = originalValues.unit_type;
    document.getElementById('status').value = originalValues.status;
}

document.getElementById('unit_name').focus();
</script>

<?php include_once("./section/foot.php"); ?>