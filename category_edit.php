<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$category = null;

if ($category_id > 0) {
    $query = "SELECT * FROM categories WHERE id = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $category_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $category = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

if (!$category) {
    echo "<script>alert('Category not found!'); window.location.href = 'view_categories.php';</script>";
    exit;
}
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Category Management → Edit Category</div>
        <div class="title">Edit Category</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view_categories.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form action="action/process_category.php" method="POST" id="categoryForm">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
            <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($category['category_image']); ?>">
            
            <div class="form-group">
                <label for="category_name">📝 Category Name *</label>
                <input type="text" 
                       id="category_name" 
                       name="category_name" 
                       placeholder="Enter category name" 
                       value="<?php echo htmlspecialchars($category['category_name']); ?>"
                       required 
                       maxlength="100">
                <!-- <div class="form-help">Enter a unique name for the category</div> -->
            </div>

            <div class="form-group">
                <label for="under_category">📊 Under Category *</label>
                <select id="under_category" name="under_category" required>
                    <option value="">Select category type</option>
                    <option value="Primary" <?php echo ($category['under_category'] == 'Primary') ? 'selected' : ''; ?>>🥤 Primary</option>
                    <option value="Secondary" <?php echo ($category['under_category'] == 'Secondary') ? 'selected' : ''; ?>>🍎 Secondary</option>
                </select>
                <!-- <div class="form-help">Select whether this is a primary or secondary category</div> -->
            </div>

            <div class="form-group">
                <label for="status">📊 Status *</label>
                <select id="status" name="status" required>
                    <option value="Enable" <?php echo ($category['status'] == 'Enable') ? 'selected' : ''; ?>>✅ Active</option>
                    <option value="Disable" <?php echo ($category['status'] == 'Disable') ? 'selected' : ''; ?>>❌ Inactive</option>
                </select>
                <!-- <div class="form-help">Set the status of the category</div> -->
            </div>

            <div class="form-info">
                <p><strong>Created:</strong> <?php echo date('d/m/Y H:i:s', strtotime($category['created_at'])); ?></p>
                <p><strong>Last Updated:</strong> <?php echo date('d/m/Y H:i:s', strtotime($category['updated_at'])); ?></p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <span class="btn-text">✏️ Update Category</span>
                    <span class="loading" style="display: none;"></span>
                </button>
                <button type="button" class="btn btn-secondary" onclick="resetForm()">
                    🔄 Reset
                </button>
                <button type="button" class="btn" onclick="window.location.href='view_categories.php'">
                    ⬅️ Back to List
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('categoryForm').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitBtn');
    const btnText = submitBtn.querySelector('.btn-text');
    const loading = submitBtn.querySelector('.loading');
    
    btnText.style.display = 'none';
    loading.style.display = 'inline-block';
    submitBtn.disabled = true;
});

function resetForm() {
    document.getElementById('categoryForm').reset();
}

document.getElementById('category_name').addEventListener('input', function() {
    this.value = this.value.replace(/[^a-zA-Z0-9\s]/g, '');
});
</script>

<?php include_once("./section/foot.php"); ?>