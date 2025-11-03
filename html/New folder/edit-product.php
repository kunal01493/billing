<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
include_once("./includes/dbconfig.php");

// Get Product ID
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch product data
$product_query = "SELECT * FROM products WHERE id = $product_id LIMIT 1";
$product_result = mysqli_query($con, $product_query);
$product = mysqli_fetch_assoc($product_result);

if (!$product) {
    echo "<script>alert('Product not found'); window.location.href='products.php';</script>";
    exit;
}

// Dropdowns
$groups = mysqli_query($con, "SELECT * FROM product_groups WHERE status='Enable'");
$categories = mysqli_query($con, "SELECT * FROM product_categories WHERE status='Enable'");
$units = mysqli_query($con, "SELECT * FROM units WHERE status='Enable'");
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2>Edit Product</h2>
        </div>
        <div class="card-body">
            <form method="post" action="process_product.php">
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

                <!-- Basic Info -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Product Name *</label>
                        <input type="text" class="form-control" name="product_name" required value="<?= htmlspecialchars($product['product_name']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Product Code *</label>
                        <input type="text" class="form-control" name="product_code" required value="<?= htmlspecialchars($product['product_code']) ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="form-label">HSN Code *</label>
                        <input type="text" class="form-control" name="hsn_code" required value="<?= htmlspecialchars($product['hsn_code']) ?>">
                    </div>
                </div>

                <!-- Group, Category, Unit -->
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Product Group *</label>
                        <select class="form-select" name="product_group_id" required>
                            <option value="">Select Product Group</option>
                            <?php while($group = mysqli_fetch_assoc($groups)) { ?>
                                <option value="<?= $group['id'] ?>" <?= $group['id'] == $product['product_group_id'] ? 'selected' : '' ?>>
                                    <?= $group['group_name'] ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Product Category *</label>
                        <select class="form-select" name="product_category_id" required>
                            <option value="">Select Product Category</option>
                            <?php while($cat = mysqli_fetch_assoc($categories)) { ?>
                                <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $product['product_category_id'] ? 'selected' : '' ?>>
                                    <?= $cat['category_name'] ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Unit *</label>
                        <select class="form-select" name="unit_id" required>
                            <option value="">Select Unit</option>
                            <?php while($unit = mysqli_fetch_assoc($units)) { ?>
                                <option value="<?= $unit['id'] ?>" <?= $unit['id'] == $product['unit_id'] ? 'selected' : '' ?>>
                                    <?= $unit['unit_name'] ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                </div>

                <!-- Description -->
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($product['description']) ?></textarea>
                </div>

                <!-- Pricing -->
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Purchase Price *</label>
                        <input type="number" step="0.01" class="form-control" name="purchase_price" required value="<?= $product['purchase_price'] ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Selling Price *</label>
                        <input type="number" step="0.01" class="form-control" name="selling_price" required value="<?= $product['selling_price'] ?>">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-select" name="status" required>
                            <option value="Enable" <?= $product['status'] == 'Enable' ? 'selected' : '' ?>>Enable</option>
                            <option value="Disable" <?= $product['status'] == 'Disable' ? 'selected' : '' ?>>Disable</option>
                        </select>
                    </div>
                </div>

                <!-- GST -->
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">GST Percentage *</label>
                        <select class="form-select" name="gst_percentage" id="gst_percentage" required onchange="calculateGST()">
                            <option value="">Select GST %</option>
                            <?php foreach([0, 5, 12, 18, 28] as $gst) { ?>
                                <option value="<?= $gst ?>" <?= $product['gst_percentage'] == $gst ? 'selected' : '' ?>><?= $gst ?>%</option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">CGST %</label>
                        <input type="number" step="0.01" class="form-control" name="cgst_percentage" id="cgst_percentage" value="<?= $product['cgst_percentage'] ?>" readonly>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">SGST %</label>
                        <input type="number" step="0.01" class="form-control" name="sgst_percentage" id="sgst_percentage" value="<?= $product['sgst_percentage'] ?>" readonly>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">IGST %</label>
                        <input type="number" step="0.01" class="form-control" name="igst_percentage" id="igst_percentage" value="<?= $product['igst_percentage'] ?>" readonly>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <button type="submit" name="update" class="btn btn-success btn-lg px-5 me-3">Update</button>
                    <a href="products.php" class="btn btn-danger btn-lg px-5">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function calculateGST() {
    const gst = parseFloat(document.getElementById('gst_percentage').value) || 0;
    document.getElementById('cgst_percentage').value = (gst / 2).toFixed(2);
    document.getElementById('sgst_percentage').value = (gst / 2).toFixed(2);
    document.getElementById('igst_percentage').value = gst.toFixed(2);
}
</script>

<?php include_once("./section/footer.php"); ?>
