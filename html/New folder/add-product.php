<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");

include_once("./includes/dbconfig.php");

$groups = mysqli_query($con, "SELECT * FROM product_groups WHERE status='Enable'");
$categories = mysqli_query($con, "SELECT * FROM product_categories WHERE status='Enable'");
$units = mysqli_query($con, "SELECT * FROM units WHERE status='Enable'");
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2>Add New Product</h2>
        </div>
        <div class="card-body">
            <form id="addProductForm" method="POST" action="process_product.php">
                <!-- Basic Product Information -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Product Name *</label>
                        <input type="text" class="form-control" name="product_name" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Product Code *</label>
                        <input type="text" class="form-control" name="product_code" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="form-label">HSN Code *</label>
                        <input type="text" class="form-control" name="hsn_code" required>
                    </div>
                </div>

                <!-- Category & Group Information -->
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Product Group *</label>
                        <select class="form-select" name="product_group_id" required>
                            <option value="">Select Product Group</option>
                            <?php
                            $group_query = "SELECT id, group_name FROM product_groups WHERE status = 'Enable' ORDER BY group_name";
                            $group_result = mysqli_query($con, $group_query);
                            while($group = mysqli_fetch_assoc($group_result)) {
                                echo "<option value='{$group['id']}'>{$group['group_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Product Category *</label>
                        <select class="form-select" name="product_category_id" required>
                            <option value="">Select Product Category</option>
                            <?php
                            $category_query = "SELECT id, category_name FROM product_categories WHERE status = 'Enable' ORDER BY category_name";
                            $category_result = mysqli_query($con, $category_query);
                            while($category = mysqli_fetch_assoc($category_result)) {
                                echo "<option value='{$category['id']}'>{$category['category_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Unit *</label>
                        <select class="form-select" name="unit_id" required>
                            <option value="">Select Unit</option>
                            <?php
                            $unit_query = "SELECT id, unit_name FROM units WHERE status = 'Enable' ORDER BY unit_name";
                            $unit_result = mysqli_query($con, $unit_query);
                            while($unit = mysqli_fetch_assoc($unit_result)) {
                                echo "<option value='{$unit['id']}'>{$unit['unit_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <!-- Description -->
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="3"></textarea>
                </div>

                <!-- Pricing Information -->
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Purchase Price *</label>
                        <input type="number" step="0.01" class="form-control" name="purchase_price" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Selling Price *</label>
                        <input type="number" step="0.01" class="form-control" name="selling_price" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-select" name="status" required>
                            <option value="">Select Status</option>
                            <option value="Enable" selected>Enable</option>
                            <option value="Disable">Disable</option>
                        </select>
                    </div>
                </div>

                <!-- GST Information -->
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">GST Percentage *</label>
                        <select class="form-select" name="gst_percentage" id="gst_percentage" required onchange="calculateGST()">
                            <option value="">Select GST %</option>
                            <option value="0">0%</option>
                            <option value="5">5%</option>
                            <option value="12">12%</option>
                            <option value="18">18%</option>
                            <option value="28">28%</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">CGST %</label>
                        <input type="number" step="0.01" class="form-control" name="cgst_percentage" id="cgst_percentage" readonly>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">SGST %</label>
                        <input type="number" step="0.01" class="form-control" name="sgst_percentage" id="sgst_percentage" readonly>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">IGST %</label>
                        <input type="number" step="0.01" class="form-control" name="igst_percentage" id="igst_percentage" readonly>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <button type="submit" name="submit" class="btn btn-primary btn-lg px-5 me-3">Submit</button>
                    <button type="button" class="btn btn-danger btn-lg px-5" onclick="window.location.href='products.php'">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function calculateGST() {
    const gstPercentage = parseFloat(document.getElementById('gst_percentage').value) || 0;
    const cgstField = document.getElementById('cgst_percentage');
    const sgstField = document.getElementById('sgst_percentage');
    const igstField = document.getElementById('igst_percentage');
    
    if (gstPercentage > 0) {
        const cgstSgst = gstPercentage / 2;
        cgstField.value = cgstSgst.toFixed(2);
        sgstField.value = cgstSgst.toFixed(2);
        igstField.value = gstPercentage.toFixed(2);
    } else {
        cgstField.value = '';
        sgstField.value = '';
        igstField.value = '';
    }
}
</script>

<?php
include_once("./section/footer.php");