<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: view-products.php");
    exit();
}

$product_query = "SELECT * FROM products WHERE id = $id";
$product_result = mysqli_query($con, $product_query);

if (!$product_result || mysqli_num_rows($product_result) == 0) {
    header("Location: view-products.php");
    exit();
}

$product = mysqli_fetch_assoc($product_result);

$categories_query = "SELECT id, category_name FROM categories WHERE status = 'Enable' ORDER BY category_name";
$categories_result = mysqli_query($con, $categories_query);
$categories = array();
if ($categories_result) {
    while ($row = mysqli_fetch_assoc($categories_result)) {
        $categories[] = $row;
    }
}

$groups_query = "SELECT id, group_name FROM product_groups WHERE status = 'Enable' ORDER BY group_name";
$groups_result = mysqli_query($con, $groups_query);
$groups = array();
if ($groups_result) {
    while ($row = mysqli_fetch_assoc($groups_result)) {
        $groups[] = $row;
    }
}

$units_query = "SELECT id, unit_name, unit_symbol FROM units WHERE status = 'Enable' ORDER BY unit_name";
$units_result = mysqli_query($con, $units_query);
$units = array();
if ($units_result) {
    while ($row = mysqli_fetch_assoc($units_result)) {
        $units[] = $row;
    }
}
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Product Management → Edit Product</div>
        <div class="title">Edit Product</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view-products.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form action="action/product_process.php" method="POST" enctype="multipart/form-data" id="productForm">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
            <input type="hidden" name="existing_image" value="<?php echo $product['product_image']; ?>">
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="product_name">📦 Product Name *</label>
                    <input type="text" id="product_name" name="product_name" required 
                           value="<?php echo htmlspecialchars($product['product_name']); ?>" placeholder="Enter product name">
                </div>

                <div class="form-group">
                    <label for="product_alias">🏷️ Product Alias</label>
                    <input type="text" id="product_alias" name="product_alias" 
                           value="<?php echo htmlspecialchars($product['product_alias']); ?>" placeholder="Enter product alias">
                </div>

                <div class="form-group">
                    <label for="category_id">📂 Category</label>
                    <select id="category_id" name="category_id">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" 
                                <?php echo ($product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['category_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="product_group_id">👥 Product Group</label>
                    <select id="product_group_id" name="product_group_id">
                        <option value="">Select Product Group</option>
                        <?php foreach ($groups as $group): ?>
                        <option value="<?php echo $group['id']; ?>" 
                                <?php echo ($product['product_group_id'] == $group['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($group['group_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="unit_id">📏 Unit *</label>
                    <select id="unit_id" name="unit_id" required>
                        <option value="">Select Unit</option>
                        <?php foreach ($units as $unit): ?>
                        <option value="<?php echo $unit['id']; ?>" 
                                <?php echo ($product['unit_id'] == $unit['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($unit['unit_name'] . ' (' . $unit['unit_symbol'] . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="product_image">🖼️ Product Image</label>
                    <input type="file" id="product_image" name="product_image" accept="image/*" onchange="previewImage(this)">
                    <div id="imagePreview" style="margin-top: 10px;">
                        <?php if (!empty($product['product_image']) && file_exists('uploads/products/' . $product['product_image'])): ?>
                            <img id="preview" src="uploads/products/<?php echo htmlspecialchars($product['product_image']); ?>" 
                                 style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 1px solid #ddd;">
                            <p style="font-size: 12px; color: #666; margin-top: 5px;">Current image (select new image to replace)</p>
                        <?php else: ?>
                            <img id="preview" style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 1px solid #ddd; display: none;">
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="under_product">📊 Under Product</label>
                    <select id="under_product" name="under_product">
                        <option value="Primary" <?php echo ($product['under_product'] == 'Primary') ? 'selected' : ''; ?>>Primary</option>
                        <option value="Secondary" <?php echo ($product['under_product'] == 'Secondary') ? 'selected' : ''; ?>>Secondary</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="product_type">📦 Product Type</label>
                    <select id="product_type" name="product_type">
                        <option value="Goods" <?php echo ($product['product_type'] == 'Goods') ? 'selected' : ''; ?>>📦 Goods</option>
                        <option value="Services" <?php echo ($product['product_type'] == 'Services') ? 'selected' : ''; ?>>🔧 Services</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="gst_applicable">💰 GST Applicable</label>
                    <select id="gst_applicable" name="gst_applicable">
                        <option value="Yes" <?php echo ($product['gst_applicable'] == 'Yes') ? 'selected' : ''; ?>>Yes</option>
                        <option value="No" <?php echo ($product['gst_applicable'] == 'No') ? 'selected' : ''; ?>>No</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="hsn_sac_code">🔢 HSN/SAC Code</label>
                    <input type="text" id="hsn_sac_code" name="hsn_sac_code" 
                           value="<?php echo htmlspecialchars($product['hsn_sac_code']); ?>" placeholder="Enter HSN/SAC code">
                </div>

                <div class="form-group">
                    <label for="gst_rate">📊 GST Rate (%)</label>
                    <input type="number" id="gst_rate" name="gst_rate" step="0.01" min="0" max="100" 
                           value="<?php echo $product['gst_rate']; ?>" placeholder="Enter GST rate">
                </div>

                <div class="form-group">
                    <label for="purchase_rate">💵 Purchase Rate</label>
                    <input type="number" id="purchase_rate" name="purchase_rate" step="0.01" min="0" 
                           value="<?php echo $product['purchase_rate']; ?>" placeholder="Enter purchase rate">
                </div>

                <div class="form-group">
                    <label for="sale_rate">💰 Sale Rate</label>
                    <input type="number" id="sale_rate" name="sale_rate" step="0.01" min="0" 
                           value="<?php echo $product['sale_rate']; ?>" placeholder="Enter sale rate">
                </div>

                <div class="form-group">
                    <label for="mrp">🏷️ MRP</label>
                    <input type="number" id="mrp" name="mrp" step="0.01" min="0" 
                           value="<?php echo $product['mrp']; ?>" placeholder="Enter MRP">
                </div>

                <div class="form-group">
                    <label for="opening_stock">📦 Opening Stock</label>
                    <input type="number" id="opening_stock" name="opening_stock" step="0.01" min="0" 
                           value="<?php echo $product['opening_stock']; ?>" placeholder="Enter opening stock">
                </div>

                <div class="form-group">
                    <label for="minimum_stock">📉 Minimum Stock</label>
                    <input type="number" id="minimum_stock" name="minimum_stock" step="0.01" min="0" 
                           value="<?php echo $product['minimum_stock']; ?>" placeholder="Enter minimum stock">
                </div>

                <div class="form-group">
                    <label for="maximum_stock">📈 Maximum Stock</label>
                    <input type="number" id="maximum_stock" name="maximum_stock" step="0.01" min="0" 
                           value="<?php echo $product['maximum_stock']; ?>" placeholder="Enter maximum stock">
                </div>

                <div class="form-group">
                    <label for="status">📊 Status</label>
                    <select id="status" name="status">
                        <option value="Enable" <?php echo ($product['status'] == 'Enable') ? 'selected' : ''; ?>>✅ Enable</option>
                        <option value="Disable" <?php echo ($product['status'] == 'Disable') ? 'selected' : ''; ?>>❌ Disable</option>
                    </select>
                </div>
            </div>

            <div class="button-container">
                <button type="submit" class="btn btn-primary" id="editProductBtn">
                    <span class="btn-text">✏️ Edit Product</span>
                    <span class="loading" style="display: none;"></span>
                </button>
                <button type="button" class="btn" onclick="window.location.href='view-products.php'">
                    ❌ Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('preview');
    const previewContainer = document.getElementById('imagePreview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

document.getElementById('productForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('editProductBtn');
    const btnText = btn.querySelector('.btn-text');
    const loading = btn.querySelector('.loading');
    
    btnText.style.display = 'none';
    loading.style.display = 'inline-block';
    btn.disabled = true;
});
</script>

<?php include_once("./section/foot.php"); ?>