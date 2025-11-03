<?php
include_once("../includes/dbconfig.php");

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

if ($action == 'add') {
    $category_name = trim($_POST['category_name']);
    $under_category = $_POST['under_category'];
    $status = $_POST['status'];
    $category_image = ''; 
    
    $check_query = "SELECT id FROM categories WHERE category_name = ?";
    $check_stmt = mysqli_prepare($con, $check_query);
    mysqli_stmt_bind_param($check_stmt, "s", $category_name);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        echo "<script>alert('Category name already exists!'); window.history.back();</script>";
        exit;
    }
    
    $query = "INSERT INTO categories (category_name, category_image, under_category, status) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "ssss", $category_name, $category_image, $under_category, $status);
    
    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Category added successfully!'); window.location.href = '../view_categories.php';</script>";
    } else {
        echo "<script>alert('Error adding category!'); window.history.back();</script>";
    }
    
    mysqli_stmt_close($stmt);
}

elseif ($action == 'update') {
    $id = (int)$_POST['id'];
    $category_name = trim($_POST['category_name']);
    $under_category = $_POST['under_category'];
    $status = $_POST['status'];
    $existing_image = $_POST['existing_image'];
    $category_image = $existing_image; 
    
    $check_query = "SELECT id FROM categories WHERE category_name = ? AND id != ?";
    $check_stmt = mysqli_prepare($con, $check_query);
    mysqli_stmt_bind_param($check_stmt, "si", $category_name, $id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        echo "<script>alert('Category name already exists!'); window.history.back();</script>";
        exit;
    }
    
    $query = "UPDATE categories SET category_name = ?, category_image = ?, under_category = ?, status = ? WHERE id = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "ssssi", $category_name, $category_image, $under_category, $status, $id);
    
    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Category updated successfully!'); window.location.href = '../view_categories.php';</script>";
    } else {
        echo "<script>alert('Error updating category!'); window.history.back();</script>";
    }
    
    mysqli_stmt_close($stmt);
}

elseif ($action == 'delete') {
    $id = (int)$_GET['id'];
    
    $get_query = "SELECT category_image FROM categories WHERE id = ?";
    $get_stmt = mysqli_prepare($con, $get_query);
    mysqli_stmt_bind_param($get_stmt, "i", $id);
    mysqli_stmt_execute($get_stmt);
    $get_result = mysqli_stmt_get_result($get_stmt);
    $category = mysqli_fetch_assoc($get_result);
    
    if ($category) {
        $delete_query = "DELETE FROM categories WHERE id = ?";
        $delete_stmt = mysqli_prepare($con, $delete_query);
        mysqli_stmt_bind_param($delete_stmt, "i", $id);
        
        if (mysqli_stmt_execute($delete_stmt)) {
            
            if (!empty($category['category_image']) && file_exists("../" . $category['category_image'])) {
                unlink("../" . $category['category_image']);
            }
            echo "<script>alert('Category deleted successfully!'); window.location.href = '../view_categories.php';</script>";
        } else {
            echo "<script>alert('Error deleting category!'); window.history.back();</script>";
        }
        
        mysqli_stmt_close($delete_stmt);
    } else {
        echo "<script>alert('Category not found!'); window.location.href = '../view_categories.php';</script>";
    }
    
    mysqli_stmt_close($get_stmt);
}

else {
    echo "<script>alert('Invalid action!'); window.location.href = '../view_categories.php';</script>";
}

mysqli_close($con);
?>