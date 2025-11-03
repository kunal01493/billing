<?php
session_start();
include("./includes/dbconfig.php");
if(isset($_POST['login']))
{
	$username=$_POST['username'];
	$password=md5($_POST['password']);

    $log_query="SELECT * From users WHERE username='$username' AND password='$password' LIMIT 1";
    $query_run= mysqli_query($con, $log_query);

    if(mysqli_num_rows($query_run) > 0)
    {
        foreach($query_run as $row){
            $user_id = $row['id'];
            $user_firstname = $row['firstname'];
            $user_lastname=$row['lastname'];
            $user_email = $row['email'];
            $user_mobile = $row['mobile'];
            $user_image = $row['image'];
            $user_level = $row['level'];
        }
        $_SESSION['auth'] =true;
        $_SESSION['auth_user'] =
            [
                'user_id' => $user_id,
                'user_firstname' => $user_firstname,
                'user_lastname' =>$user_lastname,
                'user_email' => $user_email,
                'user_mobile' => $user_mobile,
                'user_image' => $user_image,
                'user_level' => $user_level
            ];
        $_SESSION['status'] = "Login Successfully";
        header('location:index.php');
    } 
    else 
    {
        $_SESSION['status'] = "username password invalid";
        header('location:login.php');
        exit(0);
    }
}
?>