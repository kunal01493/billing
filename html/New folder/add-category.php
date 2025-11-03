<?php include_once("./section/header.php"); include_once("./section/sidebar.php"); include_once("./section/navbar.php"); ?>
<div class="container-fluid py-4">
    <div class="card-header bg-light">
        <h2>Add Product Category</h2>
    </div>
    <div class="card-body">
        <form method="post" action="process_category.php">
            <div class="mb-3">
                <label class="form-label">Category Name *</label>
                <input type="text" name="category_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Status *</label>
                <select name="status" class="form-select" required>
                    <option value="Enable">Enable</option>
                    <option value="Disable">Disable</option>
                </select>
            </div>
            <button type="submit" name="submit" class="btn btn-success">Save</button>
            <a href="view-categories.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php include_once("./section/footer.php"); ?>
