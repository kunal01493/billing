<!-- Sidebar -->
<?php

session_start();
include_once("./includes/dbconfig.php");

// Default values
$companyName = "Your Company";
$companyLogo = "logo/default_logo.jpg"; // Changed to logo folder

// Check if company settings exist
$checkCompanyQuery = "SELECT company_name, logo_path, image FROM company_settings WHERE id = 1";
$companyResult = mysqli_query($con, $checkCompanyQuery);

if ($companyResult && mysqli_num_rows($companyResult) > 0) {
    $companyData = mysqli_fetch_assoc($companyResult);
    
    // Set company name
    $companyName = !empty($companyData['company_name']) ? $companyData['company_name'] : "Your Company";
    
    // Check for logo - prioritize logo_path, then image field
    $logoToUse = '';
    if (!empty($companyData['logo_path'])) {
        $logoToUse = $companyData['logo_path'];
    } elseif (!empty($companyData['image'])) {
        // If image field is used, assume it's in logo folder
        $logoToUse = 'uploads/company/' . $companyData['image'];
    }
    
    // Verify file exists, otherwise use default
    if (!empty($logoToUse) && file_exists($logoToUse)) {
        $companyLogo = $logoToUse;
    } else {
        // Use default logo from logo folder
        $companyLogo = "logo/default_logo.jpg";
    }
    
} else {
    // Insert default company settings if none exist
    $defaultCompanyName = "Your Company Name";
    $defaultLogoPath = "logo/default_logo.jpg"; // Changed to logo folder
    
    $insertCompanyQuery = "INSERT INTO company_settings (company_name, logo_path, country, currency_symbol) 
                          VALUES (?, ?, 'India', '₹')";
    
    $stmt = mysqli_prepare($con, $insertCompanyQuery);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $defaultCompanyName, $defaultLogoPath);
        if (mysqli_stmt_execute($stmt)) {
            $companyName = $defaultCompanyName;
            $companyLogo = $defaultLogoPath;
        }
        mysqli_stmt_close($stmt);
    }
}

?>

<nav id="sidebar">
    <div class="sidebar_blog_1">
        <div class="sidebar-header">
            <div class="logo_section">
                <a href="index.php"><img class="logo_icon img-responsive" src="images/logo/logo_icon.png" alt="#" /></a>
            </div>
        </div>
        <div class="sidebar_user_info">
            <div class="icon_setting"></div>
            <div class="user_profle_side">
                <div class="user_img">
                    <img class="img-responsive" src="<?php echo htmlspecialchars($companyLogo); ?>" 
                         alt="<?php echo htmlspecialchars($companyName); ?> Logo" 
                         onerror="this.src='logo/default_logo.jpg'" />
                </div>
                <div class="user_info">
                    <h6><?php echo htmlspecialchars($companyName); ?></h6>
                    <p><span class="online_animation"></span> Business Portal</p>
                </div>
            </div>
        </div>
    </div>

    <div class="sidebar_blog_2">
        <h4>Billing Menu</h4>
        <ul class="list-unstyled components">
            <li class="active">
                <a href="index.php"><i class="fa fa-dashboard yellow_color"></i> <span>Dashboard</span></a>
            </li>

            <li>
                <a href="#invoiceMenu" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <i class="fa fa-file-text blue1_color"></i> <span>Invoices</span>
                </a>
                <ul class="collapse list-unstyled" id="invoiceMenu">
                    <li><a href="view_purchase_invoice.php">> <span>Purchase Invoice</span></a></li>
                    <li><a href="view_sales_invoice.php">> <span>Sales Invoices</span></a></li>
                </ul>
            </li>

            <li>
                <a href="#paymentsMenu" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <i class="fa fa-credit-card green_color"></i> <span>Transaction</span>
                </a>
                <ul class="collapse list-unstyled" id="paymentsMenu">
                    <li><a href="view_received.php">> <span>Receive</span></a></li>
                    <li><a href="view_payment.php">> <span>Payment</span></a></li>
                    <li><a href="view_contra.php">> <span>Contra</span></a></li>
                </ul>
            </li>

            <li>
                <a href="#customersMenu" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <i class="fa fa-users orange_color"></i> <span>Accounting Masters</span>
                </a>
                <ul class="collapse list-unstyled" id="customersMenu">
                    <li><a href="view_groups.php">> <span>Group</span></a></li>
                    <li><a href="view-ledgers.php">> <span>Ledgers</span></a></li>
                </ul>
            </li>

            <li>
                <a href="#productsMenu" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <i class="fa fa-archive purple_color"></i> <span>Products/Services</span>
                </a>
                <ul class="collapse list-unstyled" id="productsMenu">
                    <li><a href="view_products.php">> <span>Product</span></a></li>
                    <li><a href="view_categories.php">> <span>Category</span></a></li>
                    <li><a href="view_units.php">> <span>Unit</span></a></li>
                    <li><a href="view_product_groups.php">> <span>Product Group</span></a></li>
                </ul>
            </li>

            <li>
                <a href="#reportsMenu" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <i class="fa fa-line-chart red_color"></i> <span>Reports</span>
                </a>
                <ul class="collapse list-unstyled" id="reportsMenu">
                    <!-- <li><a href="gst_report.php">> <span>Gst Report</span></a></li> -->
                    <li><a href="profit_loss.php">> <span>Profit & Loss</span></a></li>
                    <li><a href="bank_statement.php">> <span>Bank Statement</span></a></li>
                     <li><a href="balancesheet.php">> <span>Balance Sheet</span></a></li>
                     <li><a href="stock-statement.php">> <span>Stock Statement</span></a></li>
                </ul>
            </li>

            <li>
                <a href="#userMenu" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <i class="fa fa-user purple_color2"></i> <span>Users</span>
                </a>
                <ul class="collapse list-unstyled" id="userMenu">
                    <li><a href="adduser.php">> <span>Add User</span></a></li>
                    <li><a href="users.php">> <span>Manage Users</span></a></li>
                </ul>
            </li>

            <li><a href="company_profile.php"><i class="fa fa-cog gray_color"></i> <span>Settings</span></a></li>
            <!-- <li><a href="logout.php"><i class="fa fa-sign-out red_color"></i> <span>Logout</span></a></li> -->
        </ul>
    </div>
</nav>
<!-- end sidebar -->