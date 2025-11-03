<?php  
include("includes/dbconfig.php");  

$username = "Guest"; 
$firstname = "Guest";
$user_level = "";
$image_path = "images/layout_img/user_img.jpg"; 

if (isset($_SESSION['auth_user']['user_id'])) {     
    $user_id = $_SESSION['auth_user']['user_id'];      
    
    $query = "SELECT username, firstname, image, level FROM users WHERE id = $user_id";     
    $result = mysqli_query($con, $query);      
    
    if ($row = mysqli_fetch_assoc($result)) {         
        $username = $row['username'];
        $firstname = $row['firstname'];
        $user_level = ucfirst($row['level']); 
        
        if (!empty($row['image']) && file_exists("uploads/users/" . $row['image'])) {             
            $image_path = "uploads/users/" . $row['image'];         
        }     
    } 
} 
?>   

<!-- right content --> 
<div id="content">     
    <!-- topbar -->     
    <div class="topbar">         
        <nav class="navbar navbar-expand-lg navbar-light">             
            <div class="full">                 
                <button type="button" id="sidebarCollapse" class="sidebar_toggle">
                    <i class="fa fa-bars"></i>
                </button>                 
                <div class="logo_section">                     
                    <a href="index.php">
                        <img class="img-responsive" src="images/logo/logo.png" alt="#" />
                    </a>                 
                </div>                 
                <div class="right_topbar">                     
                    <div class="icon_info">                                                 
                        <ul class="user_profile_dd">                             
                            <li>                                 
                                <a class="dropdown-toggle" data-toggle="dropdown">                                     
                                    <img class="img-responsive rounded-circle" src="<?php echo $image_path; ?>" alt="User" />
                                    <span class="name_user" style="margin-left: 8px; line-height: 1.2;">
                                        <div style="font-size: 14px; font-weight: bold; color: white;"><?php echo $firstname; ?></div>
                                        <div style="font-size: 11px; color: #ccc; font-weight: normal;"><?php echo $user_level; ?></div>
                                    </span>
                                </a>                                 
                                <div class="dropdown-menu">                                     
                                    <a class="dropdown-item" href="profile.php">My Profile</a>                                     
                                    <a class="dropdown-item" href="logout.php">
                                        <span>Log Out</span> <i class="fa fa-sign-out"></i>
                                    </a>                                 
                                </div>                             
                            </li>                         
                        </ul>                      
                    </div>                 
                </div>             
            </div>         
        </nav>     
    </div>