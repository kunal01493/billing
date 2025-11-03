<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Category Management → Add Category</div>
        <div class="title">Add New Category</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view_categories.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form action="action/process_category.php" method="POST" id="categoryForm">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label for="category_name">📝 Category Name *</label>
                <input type="text" 
                       id="category_name" 
                       name="category_name" 
                       placeholder="Enter category name" 
                       required 
                       maxlength="100">
                <!-- <div class="form-help">Enter a unique name for the category</div> -->
            </div>

            <div class="form-group">
                <label for="under_category">📊 Under Category *</label>
                <select id="under_category" name="under_category" required>
                    <option value="">Select category type</option>
                    <option value="Primary">🥤 Primary</option>
                    <option value="Secondary">🍎 Secondary</option>
                </select>
                <!-- <div class="form-help">Select whether this is a primary or secondary category</div> -->
            </div>

            <div class="form-group">
                <label for="status">📊 Status *</label>
                <select id="status" name="status" required>
                    <option value="Enable" selected>✅ Active</option>
                    <option value="Disable">❌ Inactive</option>
                </select>
                <!-- <div class="form-help">Set the initial status of the category</div> -->
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <span class="btn-text">➕ Add Category</span>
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