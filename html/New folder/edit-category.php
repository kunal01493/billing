<?php
include_once("./includes/dbconfig.php");
$id = intval($_GET['id']);
$data = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM product_categories WHERE id = $id"));
include_once("./section/header.php"); include_once("./section/sidebar.php"); include_once("./section/navbar.php");
?>

<div class="container-fluid py-4">
    <div class="card-header bg-light">
        <h2>Edit Product Category</h2>
    </div>
    <div class="card-body">
        <form method="post" action="process_category.php">
            <input type="hidden" name="id" value="<?= $data['id'] ?>">
            <div class="mb-3">
                <label class="form-label">Category Name</label>
                <input type="text" name="category_name" class="form-control" value="<?= htmlspecialchars($data['category_name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                    <option value="Enable" <?= $data['status'] == 'Enable' ? 'selected' : '' ?>>Enable</option>
                    <option value="Disable" <?= $data['status'] == 'Disable' ? 'selected' : '' ?>>Disable</option>
                </select>
            </div>
            <button type="submit" name="update" class="btn btn-success">Update</button>
            <a href="view-categories.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php include_once("./section/footer.php"); ?>
