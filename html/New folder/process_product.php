<?php
include_once("./includes/dbconfig.php");

if (isset($_POST['submit'])) {
    $product_name = trim($_POST['product_name']);
    $product_code = trim($_POST['product_code']);
    $hsn_code = trim($_POST['hsn_code']);
    $product_group_id = intval($_POST['product_group_id']);
    $product_category_id = intval($_POST['product_category_id']);
    $unit_id = intval($_POST['unit_id']);
    $description = trim($_POST['description']);
    $purchase_price = floatval($_POST['purchase_price']);
    $selling_price = floatval($_POST['selling_price']);
    $gst_percentage = floatval($_POST['gst_percentage']);
    $cgst_percentage = floatval($_POST['cgst_percentage']);
    $sgst_percentage = floatval($_POST['sgst_percentage']);
    $igst_percentage = floatval($_POST['igst_percentage']);
    $status = $_POST['status'];

    $query = "INSERT INTO products (
        product_name, product_code, hsn_code, product_group_id, product_category_id, unit_id,
        description, purchase_price, selling_price, gst_percentage,
        cgst_percentage, sgst_percentage, igst_percentage, status
    ) VALUES (
        '$product_name', '$product_code', '$hsn_code', $product_group_id, $product_category_id, $unit_id,
        '$description', $purchase_price, $selling_price, $gst_percentage,
        $cgst_percentage, $sgst_percentage, $igst_percentage, '$status'
    )";

    if (mysqli_query($con, $query)) {
        echo "<script>alert('Product added successfully'); window.location.href='view-products.php';</script>";
    } else {
        echo "Error: " . mysqli_error($con);
    }
}

//update

if (isset($_POST['update'])) {
    $product_id = intval($_POST['product_id']);
    $product_name = trim($_POST['product_name']);
    $product_code = trim($_POST['product_code']);
    $hsn_code = trim($_POST['hsn_code']);
    $product_group_id = intval($_POST['product_group_id']);
    $product_category_id = intval($_POST['product_category_id']);
    $unit_id = intval($_POST['unit_id']);
    $description = trim($_POST['description']);
    $purchase_price = floatval($_POST['purchase_price']);
    $selling_price = floatval($_POST['selling_price']);
    $gst_percentage = floatval($_POST['gst_percentage']);
    $cgst_percentage = floatval($_POST['cgst_percentage']);
    $sgst_percentage = floatval($_POST['sgst_percentage']);
    $igst_percentage = floatval($_POST['igst_percentage']);
    $status = $_POST['status'];

    $query = "UPDATE products SET
        product_name = '$product_name',
        product_code = '$product_code',
        hsn_code = '$hsn_code',
        product_group_id = $product_group_id,
        product_category_id = $product_category_id,
        unit_id = $unit_id,
        description = '$description',
        purchase_price = $purchase_price,
        selling_price = $selling_price,
        gst_percentage = $gst_percentage,
        cgst_percentage = $cgst_percentage,
        sgst_percentage = $sgst_percentage,
        igst_percentage = $igst_percentage,
        status = '$status'
        WHERE id = $product_id";

    if (mysqli_query($con, $query)) {
        echo "<script>alert('Product updated successfully'); window.location.href='view-products.php';</script>";
    } else {
        echo "Error: " . mysqli_error($con);
    }
}

//delete
if (isset($_POST['delete']) && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);

    $delete_query = "DELETE FROM products WHERE id = $delete_id";
    if (mysqli_query($con, $delete_query)) {
        echo "<script>alert('Product deleted successfully'); window.location.href='view-products.php';</script>";
    } else {
        echo "<script>alert('Error deleting product'); window.location.href='view-products.php';</script>";
    }
}
?>

