<?php
include_once("./includes/dbconfig.php");

if (isset($_POST['submit'])) {
    $category_name = trim($_POST['category_name']);
    $status = $_POST['status'];

    $query = "INSERT INTO product_categories (category_name, status) VALUES ('$category_name', '$status')";

    if (mysqli_query($con, $query)) {
        echo "<script>alert('Category added successfully'); window.location.href='view-categories.php';</script>";
    } else {
        echo "<script>alert('Error adding category'); window.location.href='add-category.php';</script>";
    }
}

//update

if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $category_name = trim($_POST['category_name']);
    $status = $_POST['status'];

    $query = "UPDATE product_categories SET category_name='$category_name', status='$status' WHERE id=$id";

    if (mysqli_query($con, $query)) {
        echo "<script>alert('Category updated successfully'); window.location.href='view-categories.php';</script>";
    } else {
        echo "<script>alert('Error updating category'); window.location.href='edit-category.php?id=$id';</script>";
    }
}

//delete
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    mysqli_query($con, "DELETE FROM product_categories WHERE id = $id");
    echo "<script>alert('Category deleted successfully'); window.location.href='view-categories.php';</script>";
} else {
    echo "<script>alert('Invalid Request'); window.location.href='view-categories.php';</script>";
}
?>
