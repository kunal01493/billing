<?php
include_once("./includes/dbconfig.php");

session_start();

if(!$_SESSION['auth'])
{
    header('location:login.php');
    exit(0);
}

$user_id = $_SESSION['auth'];
$message = '';
$error = '';
$password_message = '';
$password_error = '';


if ($_POST && isset($_POST['update_profile'])) {
    $firstname = mysqli_real_escape_string($con, $_POST['firstname']);
    $lastname = mysqli_real_escape_string($con, $_POST['lastname']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $username = mysqli_real_escape_string($con, $_POST['username']);
    $mobile = mysqli_real_escape_string($con, $_POST['mobile']);
    $address = mysqli_real_escape_string($con, $_POST['address']);
    $state_name = mysqli_real_escape_string($con, $_POST['state_name']);
    $city_name = mysqli_real_escape_string($con, $_POST['city_name']);
    $pincode = mysqli_real_escape_string($con, $_POST['pincode']);
    
    
    $image_name = '';
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $target_dir = "uploads/users/";
        $image_name = time() . "_" . basename($_FILES["profile_image"]["name"]);
        $target_file = $target_dir . $image_name;
        
        
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        
        $check = getimagesize($_FILES["profile_image"]["tmp_name"]);
        if ($check !== false) {
            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                $image_update = ", image = '$image_name'";
            } else {
                $error = "Error uploading image.";
            }
        } else {
            $error = "File is not an image.";
        }
    } else {
        $image_update = '';
    }
    
    if (empty($error)) {
        $update_query = "UPDATE users SET 
                        firstname = '$firstname',
                        lastname = '$lastname',
                        email = '$email',
                        username = '$username',
                        mobile = '$mobile',
                        address = '$address',
                        state_name = '$state_name',
                        city_name = '$city_name',
                        pincode = '$pincode',
                        modifiedAt = NOW()
                        $image_update
                        WHERE id = $user_id";
        
        if (mysqli_query($con, $update_query)) {
            $message = "Profile updated successfully!";
        } else {
            $error = "Error updating profile: " . mysqli_error($con);
        }
    }
}



if ($_POST && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $password_error = "All password fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $password_error = "New password and confirm password do not match.";
    } elseif (strlen($new_password) < 6) {
        $password_error = "New password must be at least 6 characters long.";
    } else {
        
        $check_query = "SELECT password FROM users WHERE id = $user_id";
        $check_result = mysqli_query($con, $check_query);
        $user_data = mysqli_fetch_assoc($check_result);
        
        
        if (md5($current_password) === $user_data['password']) {
            
            $hashed_password = md5($new_password);
            
            
            $update_password_query = "UPDATE users SET password = '$hashed_password', modifiedAt = NOW() WHERE id = $user_id";
            
            if (mysqli_query($con, $update_password_query)) {
                $password_message = "Password changed successfully!";
                
                $_POST = array();
            } else {
                $password_error = "Error updating password: " . mysqli_error($con);
            }
        } else {
            $password_error = "Current password is incorrect.";
        }
    }
}



$query = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($con, $query);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    echo "User not found!";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?></title>
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
    .dashboard-navbar {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 1rem 0;
        margin-bottom: 0;
    }

    .dashboard-navbar .navbar-brand {
        color: white !important;
        font-weight: 600;
        font-size: 1.5rem;
    }

    .dashboard-navbar .nav-link {
        color: rgba(255, 255, 255, 0.9) !important;
        font-weight: 500;
        margin: 0 0.5rem;
        padding: 0.5rem 1rem !important;
        border-radius: 20px;
        transition: all 0.3s ease;
    }

    .dashboard-navbar .nav-link:hover {
        background-color: rgba(255, 255, 255, 0.2);
        color: white !important;
    }

    .dashboard-navbar .nav-link.active {
        background-color: rgba(255, 255, 255, 0.3);
        color: white !important;
    }

    .add-btn {
        background: linear-gradient(45deg, #28a745, #20c997);
        border: none;
        color: white;
        padding: 0.5rem 1.5rem;
        border-radius: 25px;
        font-weight: 500;
        transition: all 0.3s ease;
        box-shadow: 0 2px 10px rgba(40, 167, 69, 0.3);
    }

    .add-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
        color: white;
    }

    .profile-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2rem 0;
        margin-top: 0;
    }

    .profile-image {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 5px solid white;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .nav-tabs .nav-link {
        color: #667eea;
        font-weight: 500;
    }

    .nav-tabs .nav-link.active {
        background-color: #667eea;
        color: white;
        border-color: #667eea;
    }

    .card {
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        border: none;
    }

    .form-control:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }

    .btn-primary {
        background-color: #667eea;
        border-color: #667eea;
    }

    .btn-primary:hover {
        background-color: #5a6fdb;
        border-color: #5a6fdb;
    }

    .btn-warning {
        background-color: #f39c12;
        border-color: #f39c12;
    }

    .btn-warning:hover {
        background-color: #e67e22;
        border-color: #e67e22;
    }

    .info-item {
        padding: 0.75rem 0;
        border-bottom: 1px solid #f0f0f0;
    }

    .info-item:last-child {
        border-bottom: none;
    }

    .info-label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 0.25rem;
    }

    .info-value {
        color: #6c757d;
    }

    .dropdown-menu {
        border-radius: 10px;
        border: none;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    }

    .dropdown-item {
        padding: 0.7rem 1.5rem;
        transition: all 0.3s ease;
    }

    .dropdown-item:hover {
        background-color: #f8f9fa;
        transform: translateX(5px);
    }

    .password-strength {
        height: 5px;
        background-color: #e9ecef;
        border-radius: 3px;
        margin-top: 5px;
        overflow: hidden;
    }

    .password-strength-bar {
        height: 100%;
        transition: all 0.3s ease;
        border-radius: 3px;
    }

    .strength-weak {
        background-color: #dc3545;
        width: 33%;
    }

    .strength-medium {
        background-color: #ffc107;
        width: 66%;
    }

    .strength-strong {
        background-color: #28a745;
        width: 100%;
    }
    </style>
</head>

<body>
    <!-- Dashboard Navigation -->
    <nav class="navbar navbar-expand-lg dashboard-navbar">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-tachometer-alt me-2"></i>Profile Dashboard
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">
                            <i class="fas fa-user me-1"></i>Profile
                        </a>
                    </li>

                </ul>
                <div class="d-flex align-items-center">


                    <!-- User Menu -->
                    <div class="dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                            data-bs-toggle="dropdown">
                            <?php if (!empty($user['image']) && file_exists("uploads/users/" . $user['image'])): ?>
                            <img src="uploads/users/<?php echo htmlspecialchars($user['image']); ?>" alt="Profile"
                                class="rounded-circle me-2" width="30" height="30">
                            <?php else: ?>
                            <i class="fas fa-user-circle me-2"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($user['firstname']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My
                                    Profile</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item" href="logout.php"><i
                                        class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Profile Header -->
    <div class="profile-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-3 text-center">
                    <?php 
                    if (!empty($user['image']) && file_exists("uploads/users/" . $user['image'])): ?>
                    <img src="uploads/users/<?php echo htmlspecialchars($user['image']); ?>" alt="Profile"
                        class="profile-image">
                    <?php else: ?>
                    <div class="profile-image d-flex align-items-center justify-content-center bg-secondary">
                        <i class="fas fa-user fa-4x text-white"></i>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-9">
                    <h1 class="mb-2"><?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?></h1>
                    <p class="mb-1"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?>
                    </p>
                    <p class="mb-1"><i class="fas fa-user me-2"></i><?php echo htmlspecialchars($user['username']); ?>
                    </p>
                    <p class="mb-0"><i class="fas fa-shield-alt me-2"></i><?php echo ucfirst($user['level']); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <!-- Alert Messages -->
        <?php if (!empty($message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (!empty($password_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $password_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (!empty($password_error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $password_error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs mb-4" id="profileTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="view-tab" data-bs-toggle="tab" data-bs-target="#view" type="button"
                    role="tab">
                    <i class="fas fa-eye me-2"></i>View Profile
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="edit-tab" data-bs-toggle="tab" data-bs-target="#edit" type="button"
                    role="tab">
                    <i class="fas fa-edit me-2"></i>Edit Profile
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button"
                    role="tab">
                    <i class="fas fa-lock me-2"></i>Change Password
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="profileTabsContent">
            <!-- View Profile Tab -->
            <div class="tab-pane fade show active" id="view" role="tabpanel">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-user me-2"></i>Personal Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">First Name</div>
                                            <div class="info-value">
                                                <?php echo !empty($user['firstname']) ? htmlspecialchars($user['firstname']) : 'Not provided'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Last Name</div>
                                            <div class="info-value">
                                                <?php echo !empty($user['lastname']) ? htmlspecialchars($user['lastname']) : 'Not provided'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Email</div>
                                            <div class="info-value">
                                                <?php echo !empty($user['email']) ? htmlspecialchars($user['email']) : 'Not provided'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Username</div>
                                            <div class="info-value">
                                                <?php echo !empty($user['username']) ? htmlspecialchars($user['username']) : 'Not provided'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Mobile</div>
                                            <div class="info-value">
                                                <?php echo !empty($user['mobile']) ? htmlspecialchars($user['mobile']) : 'Not provided'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">User Level</div>
                                            <div class="info-value">
                                                <span
                                                    class="badge bg-<?php echo $user['level'] == 'admin' ? 'danger' : 'primary'; ?>">
                                                    <?php echo ucfirst($user['level']); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="info-item">
                                            <div class="info-label">Address</div>
                                            <div class="info-value">
                                                <?php echo !empty($user['address']) ? htmlspecialchars($user['address']) : 'Not provided'; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-map-marker-alt me-2"></i>Location Details
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="info-item">
                                    <div class="info-label">State</div>
                                    <div class="info-value">
                                        <?php echo !empty($user['state_name']) ? htmlspecialchars($user['state_name']) : 'Not provided'; ?>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">City</div>
                                    <div class="info-value">
                                        <?php echo !empty($user['city_name']) ? htmlspecialchars($user['city_name']) : 'Not provided'; ?>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Pincode</div>
                                    <div class="info-value">
                                        <?php echo !empty($user['pincode']) ? htmlspecialchars($user['pincode']) : 'Not provided'; ?>
                                    </div>
                                </div>
                                <?php if (isset($user['country'])): ?>
                                <div class="info-item">
                                    <div class="info-label">Country</div>
                                    <div class="info-value">
                                        <?php echo !empty($user['country']) ? htmlspecialchars($user['country']) : 'Not provided'; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <div class="info-item">
                                    <div class="info-label">Status</div>
                                    <div class="info-value">
                                        <span
                                            class="badge bg-<?php echo $user['status'] == 'Enable' ? 'success' : 'secondary'; ?>">
                                            <?php echo $user['status']; ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Member Since</div>
                                    <div class="info-value"><?php echo date('M d, Y', strtotime($user['createdAt'])); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Profile Tab -->
            <div class="tab-pane fade" id="edit" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-edit me-2"></i>Edit Profile</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="firstname" class="form-label">First Name *</label>
                                    <input type="text" class="form-control" id="firstname" name="firstname"
                                        value="<?php echo htmlspecialchars($user['firstname']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="lastname" class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" id="lastname" name="lastname"
                                        value="<?php echo htmlspecialchars($user['lastname']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email"
                                        value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label">Username *</label>
                                    <input type="text" class="form-control" id="username" name="username"
                                        value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="mobile" class="form-label">Mobile *</label>
                                    <input type="tel" class="form-control" id="mobile" name="mobile"
                                        value="<?php echo htmlspecialchars($user['mobile']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="profile_image" class="form-label">Profile Image</label>
                                    <input type="file" class="form-control" id="profile_image" name="profile_image"
                                        accept="image/*">
                                    <small class="text-muted">Leave empty to keep current image</small>
                                    <?php if (!empty($user['image'])): ?>
                                    <div class="mt-2">
                                        <small class="text-info">Current image:
                                            <?php echo htmlspecialchars($user['image']); ?></small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-12 mb-3">
                                    <label for="address" class="form-label">Address *</label>
                                    <textarea class="form-control" id="address" name="address" rows="3"
                                        required><?php echo htmlspecialchars($user['address']); ?></textarea>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="state_name" class="form-label">State *</label>
                                    <input type="text" class="form-control" id="state_name" name="state_name"
                                        value="<?php echo htmlspecialchars($user['state_name']); ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="city_name" class="form-label">City *</label>
                                    <input type="text" class="form-control" id="city_name" name="city_name"
                                        value="<?php echo htmlspecialchars($user['city_name']); ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="pincode" class="form-label">Pincode *</label>
                                    <input type="text" class="form-control" id="pincode" name="pincode"
                                        value="<?php echo htmlspecialchars($user['pincode']); ?>" required>
                                </div>
                                <?php if (isset($user['country'])): ?>
                                <div class="col-md-6 mb-3">
                                    <label for="country" class="form-label">Country</label>
                                    <input type="text" class="form-control" id="country" name="country"
                                        value="<?php echo htmlspecialchars($user['country']); ?>">
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary"
                                    onclick="document.getElementById('view-tab').click()">
                                    <i class="fas fa-arrow-left me-2"></i>Back to View
                                </button>
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Change Password Tab -->
            <div class="tab-pane fade" id="password" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-lock me-2"></i>Change Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="passwordForm">
                            <div class="row justify-content-center">
                                <div class="col-lg-8">
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Current Password *</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="current_password"
                                                name="current_password" required>
                                            <button class="btn btn-outline-secondary" type="button"
                                                onclick="togglePassword('current_password')">
                                                <i class="fas fa-eye" id="current_password_icon"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">New Password *</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="new_password"
                                                name="new_password" required minlength="6">
                                            <button class="btn btn-outline-secondary" type="button"
                                                onclick="togglePassword('new_password')">
                                                <i class="fas fa-eye" id="new_password_icon"></i>
                                            </button>
                                        </div>
                                        <div class="password-strength">
                                            <div class="password-strength-bar" id="strength-bar"></div>
                                        </div>
                                        <small class="text-muted">Password must be at least 6 characters long</small>
                                        <div id="strength-text" class="small mt-1"></div>
                                    </div>

                                    <div class="mb-4">
                                        <label for="confirm_password" class="form-label">Confirm New Password *</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="confirm_password"
                                                name="confirm_password" required minlength="6">
                                            <button class="btn btn-outline-secondary" type="button"
                                                onclick="togglePassword('confirm_password')">
                                                <i class="fas fa-eye" id="confirm_password_icon"></i>
                                            </button>
                                        </div>
                                        <div id="password-match-message" class="small mt-1"></div>
                                    </div>

                                    <div class="d-flex justify-content-between">
                                        <button type="button" class="btn btn-secondary"
                                            onclick="document.getElementById('view-tab').click()">
                                            <i class="fas fa-arrow-left me-2"></i>Back to View
                                        </button>
                                        <button type="submit" name="change_password" class="btn btn-warning">
                                            <i class="fas fa-key me-2"></i>Change Password
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https:
    <script>
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const icon = document.getElementById(fieldId + '_icon');

        if (field.type === 'password') {
            field.type = 'text';
            icon.className = 'fas fa-eye-slash';
        } else {
            field.type = 'password';
            icon.className = 'fas fa-eye';
        }
    }

    
    document.getElementById('new_password').addEventListener('input', function() {
        const password = this.value;
        const strengthBar = document.getElementById('strength-bar');
        const strengthText = document.getElementById('strength-text');

        let strength = 0;
        let strengthLabel = '';
        let strengthClass = '';

        if (password.length >= 6) strength++;
        if (password.match(/[a-z]/)) strength++;
        if (password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/)) strength++;
        if (password.match(/[^a-zA-Z0-9]/)) strength++;

        strengthBar.className = 'password-strength-bar';

        if (strength <= 2) {
            strengthClass = 'strength-weak';
            strengthLabel = 'Weak';
            strengthText.className = 'small mt-1 text-danger';
        } else if (strength <= 3) {
            strengthClass = 'strength-medium';
            strengthLabel = 'Medium';
            strengthText.className = 'small mt-1 text-warning';
        } else {
            strengthClass = 'strength-strong';
            strengthLabel = 'Strong';
            strengthText.className = 'small mt-1 text-success';
        }

        if (password.length > 0) {
            strengthBar.className += ' ' + strengthClass;
            strengthText.textContent = 'Password strength: ' + strengthLabel;
        } else {
            strengthText.textContent = '';
        }
    });

    
    function checkPasswordMatch() {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const matchMessage = document.getElementById('password-match-message');

        if (confirmPassword.length > 0) {
            if (newPassword === confirmPassword) {
                matchMessage.textContent = '✓ Passwords match';
                matchMessage.className = 'small mt-1 text-success';
            } else {
                matchMessage.textContent = '✗ Passwords do not match';
                matchMessage.className = 'small mt-1 text-danger';
            }
        } else {
            matchMessage.textContent = '';
        }
    }

    document.getElementById('new_password').addEventListener('input', checkPasswordMatch);
    document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);

    
    document.getElementById('passwordForm').addEventListener('submit', function(e) {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;

        if (newPassword !== confirmPassword) {
            e.preventDefault();
            alert('New password and confirm password do not match!');
            return false;
        }

        if (newPassword.length < 6) {
            e.preventDefault();
            alert('Password must be at least 6 characters long!');
            return false;
        }
    });

    
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    
    <?php if (!empty($password_message)): ?>
    document.getElementById('current_password').value = '';
    document.getElementById('new_password').value = '';
    document.getElementById('confirm_password').value = '';
    document.getElementById('strength-bar').className = 'password-strength-bar';
    document.getElementById('strength-text').textContent = '';
    document.getElementById('password-match-message').textContent = '';
    <?php endif; ?>
    </script>
</body>

</html>