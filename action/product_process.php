<?php
include_once("../includes/dbconfig.php");

function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function handle_image_upload($file, $upload_dir = "../uploads/products/") {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $allowed_types = array('jpg', 'jpeg', 'png', 'gif', 'webp');
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_types)) {
        return false;
    }
    
    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return $new_filename;
    }
    
    return false;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action == 'add') {
        $product_name = sanitize_input($_POST['product_name']);
        $product_alias = sanitize_input($_POST['product_alias']);
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : 'NULL';
        $product_group_id = !empty($_POST['product_group_id']) ? (int)$_POST['product_group_id'] : 'NULL';
        $unit_id = !empty($_POST['unit_id']) ? (int)$_POST['unit_id'] : 'NULL';
        $under_product = sanitize_input($_POST['under_product']);
        $product_type = sanitize_input($_POST['product_type']);
        $gst_applicable = sanitize_input($_POST['gst_applicable']);
        $hsn_sac_code = sanitize_input($_POST['hsn_sac_code']);
        $gst_rate = floatval($_POST['gst_rate']);
        $purchase_rate = floatval($_POST['purchase_rate']);
        $sale_rate = floatval($_POST['sale_rate']);
        $mrp = floatval($_POST['mrp']);
        $opening_stock = floatval($_POST['opening_stock']);
        $minimum_stock = floatval($_POST['minimum_stock']);
        $maximum_stock = floatval($_POST['maximum_stock']);
        $status = sanitize_input($_POST['status']);
        
        $product_image = '';
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $uploaded_image = handle_image_upload($_FILES['product_image']);
            if ($uploaded_image) {
                $product_image = $uploaded_image;
            }
        }
        
        if (empty($product_name)) {
            header("Location: ../product_add.php?error=Product name is required");
            exit();
        }
        
        $check_query = "SELECT id FROM products WHERE product_name = '" . mysqli_real_escape_string($con, $product_name) . "'";
        $check_result = mysqli_query($con, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            header("Location: ../product_add.php?error=Product name already exists");
            exit();
        }
        
        $category_value = ($category_id === 'NULL') ? 'NULL' : $category_id;
        $group_value = ($product_group_id === 'NULL') ? 'NULL' : $product_group_id;
        $unit_value = ($unit_id === 'NULL') ? 'NULL' : $unit_id;
        
        $insert_query = "INSERT INTO products (
            product_name, product_alias, category_id, product_group_id, unit_id, 
            product_image, under_product, product_type, gst_applicable, hsn_sac_code, 
            gst_rate, purchase_rate, sale_rate, mrp, opening_stock, 
            minimum_stock, maximum_stock, status
        ) VALUES (
            '" . mysqli_real_escape_string($con, $product_name) . "',
            '" . mysqli_real_escape_string($con, $product_alias) . "',
            $category_value,
            $group_value,
            $unit_value,
            '" . mysqli_real_escape_string($con, $product_image) . "',
            '" . mysqli_real_escape_string($con, $under_product) . "',
            '" . mysqli_real_escape_string($con, $product_type) . "',
            '" . mysqli_real_escape_string($con, $gst_applicable) . "',
            '" . mysqli_real_escape_string($con, $hsn_sac_code) . "',
            $gst_rate,
            $purchase_rate,
            $sale_rate,
            $mrp,
            $opening_stock,
            $minimum_stock,
            $maximum_stock,
            '" . mysqli_real_escape_string($con, $status) . "'
        )";
        
        if (mysqli_query($con, $insert_query)) {
            header("Location: ../view_products.php?success=Product added successfully");
        } else {
            header("Location: ../product_add.php?error=Failed to add product");
        }
        exit();
        
    } elseif ($action == 'edit') {
        $id = (int)$_POST['id'];
        $product_name = sanitize_input($_POST['product_name']);
        $product_alias = sanitize_input($_POST['product_alias']);
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : 'NULL';
        $product_group_id = !empty($_POST['product_group_id']) ? (int)$_POST['product_group_id'] : 'NULL';
        $unit_id = !empty($_POST['unit_id']) ? (int)$_POST['unit_id'] : 'NULL';
        $under_product = sanitize_input($_POST['under_product']);
        $product_type = sanitize_input($_POST['product_type']);
        $gst_applicable = sanitize_input($_POST['gst_applicable']);
        $hsn_sac_code = sanitize_input($_POST['hsn_sac_code']);
        $gst_rate = floatval($_POST['gst_rate']);
        $purchase_rate = floatval($_POST['purchase_rate']);
        $sale_rate = floatval($_POST['sale_rate']);
        $mrp = floatval($_POST['mrp']);
        $opening_stock = floatval($_POST['opening_stock']);
        $minimum_stock = floatval($_POST['minimum_stock']);
        $maximum_stock = floatval($_POST['maximum_stock']);
        $status = sanitize_input($_POST['status']);
        $existing_image = sanitize_input($_POST['existing_image']);
        
        if (empty($product_name)) {
            header("Location: ../product_edit.php?id=$id&error=Product name is required");
            exit();
        }
        
        $check_query = "SELECT id FROM products WHERE product_name = '" . mysqli_real_escape_string($con, $product_name) . "' AND id != $id";
        $check_result = mysqli_query($con, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            header("Location: ../product_edit.php?id=$id&error=Product name already exists");
            exit();
        }
        
        $product_image = $existing_image;
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $uploaded_image = handle_image_upload($_FILES['product_image']);
            if ($uploaded_image) {
                if (!empty($existing_image) && file_exists("../uploads/products/" . $existing_image)) {
                    unlink("../uploads/products/" . $existing_image);
                }
                $product_image = $uploaded_image;
            }
        }
        
        $category_value = ($category_id === 'NULL') ? 'NULL' : $category_id;
        $group_value = ($product_group_id === 'NULL') ? 'NULL' : $product_group_id;
        $unit_value = ($unit_id === 'NULL') ? 'NULL' : $unit_id;
        
        $update_query = "UPDATE products SET 
            product_name = '" . mysqli_real_escape_string($con, $product_name) . "',
            product_alias = '" . mysqli_real_escape_string($con, $product_alias) . "',
            category_id = $category_value,
            product_group_id = $group_value,
            unit_id = $unit_value,
            product_image = '" . mysqli_real_escape_string($con, $product_image) . "',
            under_product = '" . mysqli_real_escape_string($con, $under_product) . "',
            product_type = '" . mysqli_real_escape_string($con, $product_type) . "',
            gst_applicable = '" . mysqli_real_escape_string($con, $gst_applicable) . "',
            hsn_sac_code = '" . mysqli_real_escape_string($con, $hsn_sac_code) . "',
            gst_rate = $gst_rate,
            purchase_rate = $purchase_rate,
            sale_rate = $sale_rate,
            mrp = $mrp,
            opening_stock = $opening_stock,
            minimum_stock = $minimum_stock,
            maximum_stock = $maximum_stock,
            status = '" . mysqli_real_escape_string($con, $status) . "',
            updated_at = CURRENT_TIMESTAMP
        WHERE id = $id";
        
        if (mysqli_query($con, $update_query)) {
            header("Location: ../view_products.php?success=Product updated successfully");
        } else {
            header("Location: ../product_edit.php?id=$id&error=Failed to update product");
        }
        exit();
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    $product_query = "SELECT product_image FROM products WHERE id = $id";
    $product_result = mysqli_query($con, $product_query);
    
    if ($product_result && mysqli_num_rows($product_result) > 0) {
        $product = mysqli_fetch_assoc($product_result);
        
        $delete_query = "DELETE FROM products WHERE id = $id";
        
        if (mysqli_query($con, $delete_query)) {
            if (!empty($product['product_image']) && file_exists("../uploads/products/" . $product['product_image'])) {
                unlink("../uploads/products/" . $product['product_image']);
            }
            header("Location: ../view_products.php?success=Product deleted successfully");
        } else {
            header("Location: ../view_products.php?error=Failed to delete product");
        }
    } else {
        header("Location: ../view_products.php?error=Product not found");
    }
    exit();
}

header("Location: ../view_products.php");
exit();
?>