<?php
 // Include your database conection file
include_once('./includes/dbconfig.php');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Function to generate customer code
    function generateCustomerCode($con) {
        $query = "SELECT MAX(CAST(SUBSTRING(customer_code, 5) AS UNSIGNED)) as max_code FROM customers WHERE customer_code LIKE 'CUST%'";
        $result = mysqli_query($con, $query);
        $row = mysqli_fetch_assoc($result);
        $nextNumber = ($row['max_code'] ?? 0) + 1;
        return 'CUST' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }
    
    // Add Customer
    if (isset($_POST['submit']) && !isset($_POST['customer_id'])) {
        $customer_code = generateCustomerCode($con);
        $firstname = mysqli_real_escape_string($con, $_POST['firstname']);
        $lastname = mysqli_real_escape_string($con, $_POST['lastname']);
        $email = mysqli_real_escape_string($con, $_POST['email']);
        $mobile = mysqli_real_escape_string($con, $_POST['mobile']);
        $address = mysqli_real_escape_string($con, $_POST['address']);
        $state_name = mysqli_real_escape_string($con, $_POST['state_name']);
        $city_name = mysqli_real_escape_string($con, $_POST['city_name']);
        $pincode = mysqli_real_escape_string($con, $_POST['pincode']);
        $company_name = mysqli_real_escape_string($con, $_POST['company_name']);
        $gst_number = mysqli_real_escape_string($con, $_POST['gst_number']);
        $status = mysqli_real_escape_string($con, $_POST['status']);
        
        // Handle file upload
        $profile_image = null;
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $target_dir = "uploads/customers/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = array('jpg', 'jpeg', 'png', 'gif');
            
            if (in_array($file_extension, $allowed_extensions)) {
                $profile_image = $customer_code . '_' . time() . '.' . $file_extension;
                $target_file = $target_dir . $profile_image;
                
                if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
                    $profile_image = null;
                }
            }
        }
        
        // Check if email already exists
        $check_email = "SELECT id FROM customers WHERE email = '$email'";
        $result = mysqli_query($con, $check_email);
        
        if (mysqli_num_rows($result) > 0) {
            echo "<script>alert('Email already exists!'); window.location.href='add_customer.php';</script>";
            exit();
        }
        
        // Insert customer
        $sql = "INSERT INTO customers (customer_code, firstname, lastname, email, mobile, address, state_name, city_name, pincode, company_name, gst_number, status, profile_image) 
                VALUES ('$customer_code', '$firstname', '$lastname', '$email', '$mobile', '$address', '$state_name', '$city_name', '$pincode', '$company_name', '$gst_number', '$status', '$profile_image')";
        
        if (mysqli_query($con, $sql)) {
            echo "<script>alert('Customer added successfully!'); window.location.href='view-customer.php';</script>";
        } else {
            echo "<script>alert('Error: " . mysqli_error($con) . "'); window.location.href='add-customer.php';</script>";
        }
    }
    
    // Update Customer
    if (isset($_POST['update']) && isset($_POST['customer_id'])) {
        $customer_id = (int)$_POST['customer_id'];
        $firstname = mysqli_real_escape_string($con, $_POST['firstname']);
        $lastname = mysqli_real_escape_string($con, $_POST['lastname']);
        $email = mysqli_real_escape_string($con, $_POST['email']);
        $mobile = mysqli_real_escape_string($con, $_POST['mobile']);
        $address = mysqli_real_escape_string($con, $_POST['address']);
        $state_name = mysqli_real_escape_string($con, $_POST['state_name']);
        $city_name = mysqli_real_escape_string($con, $_POST['city_name']);
        $pincode = mysqli_real_escape_string($con, $_POST['pincode']);
        $company_name = mysqli_real_escape_string($con, $_POST['company_name']);
        $gst_number = mysqli_real_escape_string($con, $_POST['gst_number']);
        $status = mysqli_real_escape_string($con, $_POST['status']);
        
        // Handle file upload for update
        $profile_image_update = "";
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $target_dir = "uploads/customers/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = array('jpg', 'jpeg', 'png', 'gif');
            
            if (in_array($file_extension, $allowed_extensions)) {
                // Get customer code for filename
                $get_code = "SELECT customer_code FROM customers WHERE id = $customer_id";
                $code_result = mysqli_query($con, $get_code);
                $code_row = mysqli_fetch_assoc($code_result);
                
                $profile_image = $code_row['customer_code'] . '_' . time() . '.' . $file_extension;
                $target_file = $target_dir . $profile_image;
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
                    $profile_image_update = ", profile_image = '$profile_image'";
                }
            }
        }
        
        // Check if email already exists for other customers
        $check_email = "SELECT id FROM customers WHERE email = '$email' AND id != $customer_id";
        $result = mysqli_query($con, $check_email);
        
        if (mysqli_num_rows($result) > 0) {
            echo "<script>alert('Email already exists!'); window.location.href='edit-customer.php?id=$customer_id';</script>";
            exit();
        }
        
        // Update customer
        $sql = "UPDATE customers SET 
                firstname = '$firstname', 
                lastname = '$lastname', 
                email = '$email', 
                mobile = '$mobile', 
                address = '$address', 
                state_name = '$state_name', 
                city_name = '$city_name', 
                pincode = '$pincode', 
                company_name = '$company_name', 
                gst_number = '$gst_number', 
                status = '$status'
                $profile_image_update
                WHERE id = $customer_id";
        
        if (mysqli_query($con, $sql)) {
            echo "<script>alert('Customer updated successfully!'); window.location.href='view-customer.php';</script>";
        } else {
            echo "<script>alert('Error: " . mysqli_error($con) . "'); window.location.href='edit-customer.php?id=$customer_id';</script>";
        }
    }
}

// Delete Customer
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $customer_id = (int)$_GET['id'];
    
    // Get profile image to delete
    $get_image = "SELECT profile_image FROM customers WHERE id = $customer_id";
    $image_result = mysqli_query($con, $get_image);
    $image_row = mysqli_fetch_assoc($image_result);
    
    if ($image_row && $image_row['profile_image']) {
        $image_path = "uploads/customers/" . $image_row['profile_image'];
        if (file_exists($image_path)) {
            unlink($image_path);
        }
    }
    
    $sql = "DELETE FROM customers WHERE id = $customer_id";
    
    if (mysqli_query($con, $sql)) {
        echo "<script>alert('Customer deleted successfully!'); window.location.href='view-customer.php';</script>";
    } else {
        echo "<script>alert('Error deleting customer!'); window.location.href='view-customer.php';</script>";
    }
}
?>