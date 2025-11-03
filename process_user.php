<?php
session_start();
include_once("./includes/dbconfig.php");


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["submit"])) {
    
    $firstname = $con->real_escape_string($_POST["firstname"]);
    $lastname = $con->real_escape_string($_POST["lastname"]);
    $username = $con->real_escape_string($_POST["username"]);
    $email = $con->real_escape_string($_POST["email"]);
    $mobile = $con->real_escape_string($_POST["mobile"]);
    $password = md5($_POST["password"]);
    $address = $con->real_escape_string($_POST["address"]);
    $state_name = $con->real_escape_string($_POST["state_name"]);
    $city_name = $con->real_escape_string($_POST["city_name"]);
    $pincode = $con->real_escape_string($_POST["pincode"]);
    $level = $con->real_escape_string($_POST["level"]);
    $status = $con->real_escape_string($_POST["status"]);

    
    $image_name = "";
    if (!empty($_FILES["image"]["name"])) {
        $target_dir = "uploads/users/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);

        $image_name = basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_file);
    }

    
    $sql = "INSERT INTO users (firstname, lastname, username, email, mobile, password, address, state_name, city_name, pincode, level, status, image)
            VALUES ('$firstname', '$lastname', '$username', '$email', '$mobile', '$password', '$address', '$state_name', '$city_name', '$pincode', '$level', '$status', '$image_name')";

    if ($con->query($sql) === TRUE) {
        echo "<script>alert('User added successfully'); window.location.href='users.php';</script>";
    } else {
        echo "Error: " . $con->error;
    }

    $con->close();
}



if (isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $firstname = mysqli_real_escape_string($con, $_POST['firstname']);
    $lastname = mysqli_real_escape_string($con, $_POST['lastname']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $mobile = mysqli_real_escape_string($con, $_POST['mobile']);
    $state = mysqli_real_escape_string($con, $_POST['state_name']);
    $city = mysqli_real_escape_string($con, $_POST['city_name']);
    $pincode = mysqli_real_escape_string($con, $_POST['pincode']);
    $username = mysqli_real_escape_string($con, $_POST['username']);
    $address = mysqli_real_escape_string($con, $_POST['address']);
    $level = mysqli_real_escape_string($con, $_POST['level']);
    $status = mysqli_real_escape_string($con, $_POST['status']);
    $password = $_POST['password']; 

    
    $image = $_FILES['image']['name'];
    $imgSql = "";
    if (!empty($image)) {
        $target = "uploads/users/" . basename($image);
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $imgSql = ", image='" . mysqli_real_escape_string($con, $image) . "'";
        }
    }

    
    $passSql = "";
    if (!empty($password)) {
        $hashedPass = md5($password); 
        $passSql = ", password='" . mysqli_real_escape_string($con, $hashedPass) . "'";
    }

    $sql = "UPDATE users SET 
            firstname='$firstname', lastname='$lastname', email='$email',
            mobile='$mobile', username='$username', state_name='$state', city_name='$city',
            pincode='$pincode', address='$address', level='$level', status='$status'
            $imgSql $passSql WHERE id=$id";

    if (mysqli_query($con, $sql)) {
        header("Location: users.php?msg=User updated successfully");
        exit;
    } else {
        echo "<div class='alert alert-danger'>Error: " . mysqli_error($con) . "</div>";
    }
}



if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    
    $getImage = mysqli_query($con, "SELECT image FROM users WHERE id = $id");
    $row = mysqli_fetch_assoc($getImage);
    if ($row && !empty($row['image'])) {
        $imagePath = './uploads/users/' . $row['image'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }

    
    $delete = mysqli_query($con, "DELETE FROM users WHERE id = $id");

    if ($delete) {
        header("Location: user.php?msg=User+deleted+successfully");
        exit;
    } else {
        echo "<div class='alert alert-danger'>Error deleting user: " . mysqli_error($con) . "</div>";
    }
} else {
    echo "<div class='alert alert-warning'>Invalid user ID.</div>";
}
?>

