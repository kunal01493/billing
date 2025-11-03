<?php
include_once("./includes/dbconfig.php");

session_start();

if(!$_SESSION['auth'])
{
    header('location:login.php');
    exit(0);
}

$message = '';
$error = '';

// Get company info (assuming there's only one company record)
$query = "SELECT * FROM company_settings ORDER BY id ASC LIMIT 1";
$result = mysqli_query($con, $query);
$company = mysqli_fetch_assoc($result);

// If no company record exists, create a default one
if (!$company) {
    $insert_query = "INSERT INTO company_settings (company_name) VALUES ('Your Company Name')";
    if (mysqli_query($con, $insert_query)) {
        $company_id = mysqli_insert_id($con);
        $query = "SELECT * FROM company_settings WHERE id = $company_id";
        $result = mysqli_query($con, $query);
        $company = mysqli_fetch_assoc($result);
    }
}

if ($_POST && isset($_POST['update_company'])) {
    $company_name = mysqli_real_escape_string($con, $_POST['company_name']);
    $address = mysqli_real_escape_string($con, $_POST['address']);
    $city = mysqli_real_escape_string($con, $_POST['city']);
    $state = mysqli_real_escape_string($con, $_POST['state']);
    $country = mysqli_real_escape_string($con, $_POST['country']);
    $pincode = mysqli_real_escape_string($con, $_POST['pincode']);
    $phone = mysqli_real_escape_string($con, $_POST['phone']);
    $mobile = mysqli_real_escape_string($con, $_POST['mobile']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $website = mysqli_real_escape_string($con, $_POST['website']);
    $pan_no = mysqli_real_escape_string($con, $_POST['pan_no']);
    $gstin_uin = mysqli_real_escape_string($con, $_POST['gstin_uin']);
    $currency_symbol = mysqli_real_escape_string($con, $_POST['currency_symbol']);
    $financial_year_start = mysqli_real_escape_string($con, $_POST['financial_year_start']);
    $financial_year_end = mysqli_real_escape_string($con, $_POST['financial_year_end']);
    
    $image_name = '';
    if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] == 0) {
        $target_dir = "uploads/company/";
        $image_name = time() . "_" . basename($_FILES["company_logo"]["name"]);
        $target_file = $target_dir . $image_name;
        
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $check = getimagesize($_FILES["company_logo"]["tmp_name"]);
        if ($check !== false) {
            if (move_uploaded_file($_FILES["company_logo"]["tmp_name"], $target_file)) {
                $image_update = ", image = '$image_name'";
            } else {
                $error = "Error uploading logo.";
            }
        } else {
            $error = "File is not an image.";
        }
    } else {
        $image_update = '';
    }
    
    if (empty($error)) {
        $update_query = "UPDATE company_settings SET 
                        company_name = '$company_name',
                        address = '$address',
                        city = '$city',
                        state = '$state',
                        country = '$country',
                        pincode = '$pincode',
                        phone = '$phone',
                        mobile = '$mobile',
                        email = '$email',
                        website = '$website',
                        pan_no = '$pan_no',
                        gstin_uin = '$gstin_uin',
                        currency_symbol = '$currency_symbol',
                        financial_year_start = '$financial_year_start',
                        financial_year_end = '$financial_year_end',
                        updated_at = NOW()
                        $image_update
                        WHERE id = {$company['id']}";
        
        if (mysqli_query($con, $update_query)) {
            $message = "Company settings updated successfully!";
            // Refresh company data
            $query = "SELECT * FROM company_settings WHERE id = {$company['id']}";
            $result = mysqli_query($con, $query);
            $company = mysqli_fetch_assoc($result);
        } else {
            $error = "Error updating company settings: " . mysqli_error($con);
        }
    }
}

// Get user info for navigation
$user_id = $_SESSION['auth'];
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($con, $user_query);
$user = mysqli_fetch_assoc($user_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Settings - <?php echo htmlspecialchars($company['company_name']); ?></title>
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
            color: rgba(255,255,255,0.9) !important;
            font-weight: 500;
            margin: 0 0.5rem;
            padding: 0.5rem 1rem !important;
            border-radius: 20px;
            transition: all 0.3s ease;
        }
        .dashboard-navbar .nav-link:hover {
            background-color: rgba(255,255,255,0.2);
            color: white !important;
        }
        .dashboard-navbar .nav-link.active {
            background-color: rgba(255,255,255,0.3);
            color: white !important;
        }
        .company-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-top: 0;
        }
        .company-logo {
            width: 150px;
            height: 150px;
            border-radius: 15px;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .dropdown-item {
            padding: 0.7rem 1.5rem;
            transition: all 0.3s ease;
        }
        .dropdown-item:hover {
            background-color: #f8f9fa;
            transform: translateX(5px);
        }
    </style>
</head>
<body>
    <!-- Dashboard Navigation -->
    <nav class="navbar navbar-expand-lg dashboard-navbar">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-building me-2"></i>Company Settings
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
                        <a class="nav-link active" href="company_settings.php">
                            <i class="fas fa-building me-1"></i>Company Settings
                        </a>
                    </li>
                </ul>
                <div class="d-flex align-items-center">
                    <!-- User Menu -->
                    <div class="dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <?php if (!empty($user['image']) && file_exists("uploads/users/" . $user['image'])): ?>
                                <img src="uploads/users/<?php echo htmlspecialchars($user['image']); ?>" alt="Profile" class="rounded-circle me-2" width="30" height="30">
                            <?php else: ?>
                                <i class="fas fa-user-circle me-2"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($user['firstname']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Company Header -->
    <div class="company-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-3 text-center">
                    <?php 
                    if (!empty($company['image']) && file_exists("uploads/company/" . $company['image'])): ?>
                        <img src="uploads/company/<?php echo htmlspecialchars($company['image']); ?>" alt="Company Logo" class="company-logo">
                    <?php else: ?>
                        <div class="company-logo d-flex align-items-center justify-content-center bg-secondary">
                            <i class="fas fa-building fa-4x text-white"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-9">
                    <h1 class="mb-2"><?php echo htmlspecialchars($company['company_name']); ?></h1>
                    <p class="mb-1"><i class="fas fa-envelope me-2"></i><?php echo !empty($company['email']) ? htmlspecialchars($company['email']) : 'Not provided'; ?></p>
                    <p class="mb-1"><i class="fas fa-phone me-2"></i><?php echo !empty($company['phone']) ? htmlspecialchars($company['phone']) : 'Not provided'; ?></p>
                    <p class="mb-0"><i class="fas fa-globe me-2"></i><?php echo !empty($company['website']) ? htmlspecialchars($company['website']) : 'Not provided'; ?></p>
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

        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs mb-4" id="companyTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="view-tab" data-bs-toggle="tab" data-bs-target="#view" type="button" role="tab">
                    <i class="fas fa-eye me-2"></i>View Company Info
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="edit-tab" data-bs-toggle="tab" data-bs-target="#edit" type="button" role="tab">
                    <i class="fas fa-edit me-2"></i>Edit Company Info
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="companyTabsContent">
            <!-- View Company Tab -->
            <div class="tab-pane fade show active" id="view" role="tabpanel">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-building me-2"></i>Basic Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Company Name</div>
                                            <div class="info-value"><?php echo !empty($company['company_name']) ? htmlspecialchars($company['company_name']) : 'Not provided'; ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Email</div>
                                            <div class="info-value"><?php echo !empty($company['email']) ? htmlspecialchars($company['email']) : 'Not provided'; ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Phone</div>
                                            <div class="info-value"><?php echo !empty($company['phone']) ? htmlspecialchars($company['phone']) : 'Not provided'; ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Mobile</div>
                                            <div class="info-value"><?php echo !empty($company['mobile']) ? htmlspecialchars($company['mobile']) : 'Not provided'; ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Website</div>
                                            <div class="info-value">
                                                <?php if (!empty($company['website'])): ?>
                                                    <a href="<?php echo htmlspecialchars($company['website']); ?>" target="_blank">
                                                        <?php echo htmlspecialchars($company['website']); ?>
                                                    </a>
                                                <?php else: ?>
                                                    Not provided
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Currency Symbol</div>
                                            <div class="info-value"><?php echo !empty($company['currency_symbol']) ? htmlspecialchars($company['currency_symbol']) : '₹'; ?></div>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="info-item">
                                            <div class="info-label">Address</div>
                                            <div class="info-value"><?php echo !empty($company['address']) ? htmlspecialchars($company['address']) : 'Not provided'; ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-file-invoice me-2"></i>Tax & Legal Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">PAN Number</div>
                                            <div class="info-value"><?php echo !empty($company['pan_no']) ? htmlspecialchars($company['pan_no']) : 'Not provided'; ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">GSTIN/UIN</div>
                                            <div class="info-value"><?php echo !empty($company['gstin_uin']) ? htmlspecialchars($company['gstin_uin']) : 'Not provided'; ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Financial Year Start</div>
                                            <div class="info-value">
                                                <?php echo !empty($company['financial_year_start']) ? date('M d, Y', strtotime($company['financial_year_start'])) : 'Not provided'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="info-label">Financial Year End</div>
                                            <div class="info-value">
                                                <?php echo !empty($company['financial_year_end']) ? date('M d, Y', strtotime($company['financial_year_end'])) : 'Not provided'; ?>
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
                                <h5 class="card-title mb-0"><i class="fas fa-map-marker-alt me-2"></i>Location Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="info-item">
                                    <div class="info-label">City</div>
                                    <div class="info-value"><?php echo !empty($company['city']) ? htmlspecialchars($company['city']) : 'Not provided'; ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">State</div>
                                    <div class="info-value"><?php echo !empty($company['state']) ? htmlspecialchars($company['state']) : 'Not provided'; ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Country</div>
                                    <div class="info-value"><?php echo !empty($company['country']) ? htmlspecialchars($company['country']) : 'India'; ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Pincode</div>
                                    <div class="info-value"><?php echo !empty($company['pincode']) ? htmlspecialchars($company['pincode']) : 'Not provided'; ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Created At</div>
                                    <div class="info-value"><?php echo date('M d, Y', strtotime($company['created_at'])); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Last Updated</div>
                                    <div class="info-value"><?php echo date('M d, Y', strtotime($company['updated_at'])); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Company Tab -->
            <div class="tab-pane fade" id="edit" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-edit me-2"></i>Edit Company Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="company_name" class="form-label">Company Name *</label>
                                    <input type="text" class="form-control" id="company_name" name="company_name" 
                                           value="<?php echo htmlspecialchars($company['company_name']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($company['email']); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($company['phone']); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="mobile" class="form-label">Mobile</label>
                                    <input type="tel" class="form-control" id="mobile" name="mobile" 
                                           value="<?php echo htmlspecialchars($company['mobile']); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="website" class="form-label">Website</label>
                                    <input type="url" class="form-control" id="website" name="website" 
                                           value="<?php echo htmlspecialchars($company['website']); ?>" placeholder="https://example.com">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="company_logo" class="form-label">Company Logo</label>
                                    <input type="file" class="form-control" id="company_logo" name="company_logo" accept="image/*">
                                    <small class="text-muted">Leave empty to keep current logo</small>
                                    <?php if (!empty($company['image'])): ?>
                                        <div class="mt-2">
                                            <small class="text-info">Current logo: <?php echo htmlspecialchars($company['image']); ?></small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-12 mb-3">
                                    <label for="address" class="form-label">Address</label>
                                    <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($company['address']); ?></textarea>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="city" class="form-label">City</label>
                                    <input type="text" class="form-control" id="city" name="city" 
                                           value="<?php echo htmlspecialchars($company['city']); ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="state" class="form-label">State</label>
                                    <input type="text" class="form-control" id="state" name="state" 
                                           value="<?php echo htmlspecialchars($company['state']); ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="country" class="form-label">Country</label>
                                    <input type="text" class="form-control" id="country" name="country" 
                                           value="<?php echo htmlspecialchars($company['country']); ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="pincode" class="form-label">Pincode</label>
                                    <input type="text" class="form-control" id="pincode" name="pincode" 
                                           value="<?php echo htmlspecialchars($company['pincode']); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="pan_no" class="form-label">PAN Number</label>
                                    <input type="text" class="form-control" id="pan_no" name="pan_no" 
                                           value="<?php echo htmlspecialchars($company['pan_no']); ?>" maxlength="10">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="gstin_uin" class="form-label">GSTIN/UIN</label>
                                    <input type="text" class="form-control" id="gstin_uin" name="gstin_uin" 
                                           value="<?php echo htmlspecialchars($company['gstin_uin']); ?>" maxlength="15">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="currency_symbol" class="form-label">Currency Symbol</label>
                                    <input type="text" class="form-control" id="currency_symbol" name="currency_symbol" 
                                           value="<?php echo htmlspecialchars($company['currency_symbol']); ?>" maxlength="10">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="financial_year_start" class="form-label">Financial Year Start</label>
                                    <input type="date" class="form-control" id="financial_year_start" name="financial_year_start" 
                                           value="<?php echo $company['financial_year_start']; ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="financial_year_end" class="form-label">Financial Year End</label>
                                    <input type="date" class="form-control" id="financial_year_end" name="financial_year_end" 
                                           value="<?php echo $company['financial_year_end']; ?>">
                                </div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary" onclick="document.getElementById('view-tab').click()">
                                    <i class="fas fa-arrow-left me-2"></i>Back to View
                                </button>
                                <button type="submit" name="update_company" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Update Company Info
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Image preview functionality
        document.getElementById('company_logo').addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    console.log('Logo selected:', file.name);
                };
                reader.readAsDataURL(file);
            }
        });
    