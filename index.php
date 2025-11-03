<?php
include_once('./includes/dbconfig.php');
session_start();
if(!$_SESSION['auth'])
{
    header('location:login.php');
    exit(0);
}

$totalCustomers = 0;
$totalSuppliers = 0;
$totalProducts = 0;
$totalInvoices = 0;
$totalSalesAmount = 0;
$totalPurchaseAmount = 0;
$pendingPayments = 0;
$lowStockProducts = 0;

$query = "SELECT COUNT(*) as count FROM ledgers WHERE status = 'Active' AND group_id IN (SELECT id FROM groups WHERE group_name LIKE '%Customer%' OR group_name LIKE '%Debtor%')";
$result = mysqli_query($con, $query);
if($result && $row = mysqli_fetch_assoc($result)) {
    $totalCustomers = $row['count'];
}

$query = "SELECT COUNT(*) as count FROM ledgers WHERE status = 'Active' AND group_id IN (SELECT id FROM groups WHERE group_name LIKE '%Supplier%' OR group_name LIKE '%Creditor%')";
$result = mysqli_query($con, $query);
if($result && $row = mysqli_fetch_assoc($result)) {
    $totalSuppliers = $row['count'];
}

$query = "SELECT COUNT(*) as count FROM products WHERE status = 'Enable'";
$result = mysqli_query($con, $query);
if($result && $row = mysqli_fetch_assoc($result)) {
    $totalProducts = $row['count'];
}

$query = "SELECT COUNT(*) as count FROM sales_invoices WHERE status != 'CANCELLED'";
$result = mysqli_query($con, $query);
if($result && $row = mysqli_fetch_assoc($result)) {
    $totalInvoices = $row['count'];
}

$query = "SELECT SUM(total_amount) as total FROM sales_invoices WHERE status != 'CANCELLED'";
$result = mysqli_query($con, $query);
if($result && $row = mysqli_fetch_assoc($result)) {
    $totalSalesAmount = $row['total'] ?? 0;
}

$query = "SELECT SUM(total_amount) as total FROM purchase_invoices WHERE status = 'Active'";
$result = mysqli_query($con, $query);
if($result && $row = mysqli_fetch_assoc($result)) {
    $totalPurchaseAmount = $row['total'] ?? 0;
}

$query = "SELECT COUNT(*) as count FROM sales_invoices WHERE payment_status IN ('PENDING', 'PARTIAL')";
$result = mysqli_query($con, $query);
if($result && $row = mysqli_fetch_assoc($result)) {
    $pendingPayments = $row['count'];
}

$query = "SELECT COUNT(*) as count FROM products p LEFT JOIN product_stock ps ON p.id = ps.product_id WHERE p.status = 'Enable' AND (ps.current_stock <= p.minimum_stock OR ps.current_stock IS NULL)";
$result = mysqli_query($con, $query);
if($result && $row = mysqli_fetch_assoc($result)) {
    $lowStockProducts = $row['count'];
}

$monthlySales = [];
$query = "SELECT MONTH(invoice_date) as month, SUM(total_amount) as total FROM sales_invoices WHERE YEAR(invoice_date) = YEAR(CURDATE()) AND status != 'CANCELLED' GROUP BY MONTH(invoice_date) ORDER BY MONTH(invoice_date)";
$result = mysqli_query($con, $query);
while($row = mysqli_fetch_assoc($result)) {
    $monthlySales[$row['month']] = $row['total'];
}

$recentInvoices = [];
$query = "SELECT si.id, si.invoice_no, si.invoice_date, si.total_amount, l.ledger_name as customer_name FROM sales_invoices si LEFT JOIN ledgers l ON si.customer_id = l.id WHERE si.status != 'CANCELLED' ORDER BY si.created_at DESC LIMIT 5";
$result = mysqli_query($con, $query);
while($row = mysqli_fetch_assoc($result)) {
    $recentInvoices[] = $row;
}

$topProducts = [];
$query = "SELECT p.product_name, SUM(sii.quantity) as total_sold, SUM(sii.amount) as total_amount FROM sales_invoice_items sii LEFT JOIN products p ON sii.product_id = p.id LEFT JOIN sales_invoices si ON sii.sales_invoice_id = si.id WHERE si.status != 'CANCELLED' GROUP BY sii.product_id ORDER BY total_sold DESC LIMIT 5";
$result = mysqli_query($con, $query);
while($row = mysqli_fetch_assoc($result)) {
    $topProducts[] = $row;
}

include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
?>

<div class="midde_cont">
    <div class="container-fluid">
        <div class="row column_title">
            <div class="col-md-12">
                <div class="page_title">
                    <h2>Dashboard</h2>
                </div>
            </div>
        </div>
        <div class="row column1">
            <div class="col-md-6 col-lg-3">
                <div class="full counter_section margin_bottom_30">
                    <div class="couter_icon">
                        <div>
                            <i class="fa fa-users yellow_color"></i>
                        </div>
                    </div>
                    <div class="counter_no">
                        <div>
                            <p class="total_no"><?php echo $totalCustomers; ?></p>
                            <p class="head_couter">Total Customers</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="full counter_section margin_bottom_30">
                    <div class="couter_icon">
                        <div>
                            <i class="fa fa-truck blue1_color"></i>
                        </div>
                    </div>
                    <div class="counter_no">
                        <div>
                            <p class="total_no"><?php echo $totalSuppliers; ?></p>
                            <p class="head_couter">Total Suppliers</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="full counter_section margin_bottom_30">
                    <div class="couter_icon">
                        <div>
                            <i class="fa fa-cube green_color"></i>
                        </div>
                    </div>
                    <div class="counter_no">
                        <div>
                            <p class="total_no"><?php echo $totalProducts; ?></p>
                            <p class="head_couter">Total Products</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="full counter_section margin_bottom_30">
                    <div class="couter_icon">
                        <div>
                            <i class="fa fa-file-text-o red_color"></i>
                        </div>
                    </div>
                    <div class="counter_no">
                        <div>
                            <p class="total_no"><?php echo $totalInvoices; ?></p>
                            <p class="head_couter">Total Invoices</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row column1 social_media_section">
            <div class="col-md-6 col-lg-3">
                <div class="full socile_icons fb margin_bottom_30">
                    <div class="social_icon">
                        <i class="fa fa-inr"></i>
                    </div>
                    <div class="social_cont">
                        <ul>
                            <li>
                                <span><strong><?php echo number_format($totalSalesAmount, 2); ?></strong></span>
                                <span>Total Sales</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="full socile_icons tw margin_bottom_30">
                    <div class="social_icon">
                        <i class="fa fa-shopping-cart"></i>
                    </div>
                    <div class="social_cont">
                        <ul>
                            <li>
                                <span><strong><?php echo number_format($totalPurchaseAmount, 2); ?></strong></span>
                                <span>Total Purchase</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="full socile_icons linked margin_bottom_30">
                    <div class="social_icon">
                        <i class="fa fa-clock-o"></i>
                    </div>
                    <div class="social_cont">
                        <ul>
                            <li>
                                <span><strong><?php echo $pendingPayments; ?></strong></span>
                                <span>Pending Payments</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="full socile_icons google_p margin_bottom_30">
                    <div class="social_icon">
                        <i class="fa fa-exclamation-triangle"></i>
                    </div>
                    <div class="social_cont">
                        <ul>
                            <li>
                                <span><strong><?php echo $lowStockProducts; ?></strong></span>
                                <span>Low Stock Items</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="row column2 graph margin_bottom_30">
            <div class="col-md-l2 col-lg-12">
                <div class="white_shd full">
                    <div class="full graph_head">
                        <div class="heading1 margin_0">
                            <h2>Monthly Sales Chart</h2>
                        </div>
                    </div>
                    <div class="full graph_revenue">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="content">
                                    <div class="area_chart">
                                        <canvas height="120" id="salesChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row column3">
            <div class="col-md-6">
                <div class="dark_bg full margin_bottom_30">
                    <div class="full graph_head">
                        <div class="heading1 margin_0">
                            <h2>Recent Invoices</h2>
                        </div>
                    </div>
                    <div class="full graph_revenue">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="content testimonial">
                                    <div class="msg_list_main">
                                        <ul class="msg_list">
                                            <?php foreach($recentInvoices as $invoice): ?>
                                            <li>
                                                <span>
                                                    <span class="name_user"><?php echo $invoice['invoice_no']; ?></span>
                                                    <span class="msg_user"><?php echo $invoice['customer_name']; ?></span>
                                                    <span class="time_ago">₹<?php echo number_format($invoice['total_amount'], 2); ?></span>
                                                </span>
                                            </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="white_shd full margin_bottom_30">
                    <div class="full graph_head">
                        <div class="heading1 margin_0">
                            <h2>Top Selling Products</h2>
                        </div>
                    </div>
                    <div class="full progress_bar_inner">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="progress_bar">
                                    <?php 
                                    $maxQuantity = 0;
                                    foreach($topProducts as $product) {
                                        if($product['total_sold'] > $maxQuantity) {
                                            $maxQuantity = $product['total_sold'];
                                        }
                                    }
                                    foreach($topProducts as $product): 
                                        $percentage = $maxQuantity > 0 ? ($product['total_sold'] / $maxQuantity) * 100 : 0;
                                    ?>
                                    <span class="skill" style="width:<?php echo $percentage; ?>%;"><?php echo $product['product_name']; ?> <span class="info_valume"><?php echo $product['total_sold']; ?></span></span>
                                    <div class="progress skill-bar">
                                        <div class="progress-bar progress-bar-animated progress-bar-striped" role="progressbar" aria-valuenow="<?php echo $percentage; ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $percentage; ?>%;"></div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>

<!-- Replace your existing chart script with this improved version -->
<script>
// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    // Check if Chart.js is loaded
    if(typeof Chart === 'undefined') {
        console.error('Chart.js library is not loaded!');
        return;
    }

    // Check if canvas element exists
    var canvas = document.getElementById('salesChart');
    if(!canvas) {
        console.error('Canvas element with id "salesChart" not found!');
        return;
    }

    var salesData = {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        datasets: [{
            label: 'Monthly Sales',
            data: [
                <?php 
                for($i = 1; $i <= 12; $i++) {
                    echo isset($monthlySales[$i]) ? $monthlySales[$i] : 0;
                    if($i < 12) echo ',';
                }
                ?>
            ],
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            borderColor: 'rgba(75, 192, 192, 1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4 // Makes the line curved
        }]
    };

    try {
        var ctx = canvas.getContext('2d');
        var salesChart = new Chart(ctx, {
            type: 'line',
            data: salesData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: true
                        }
                    }
                },
                elements: {
                    point: {
                        radius: 4,
                        hoverRadius: 6
                    }
                }
            }
        });
        
        console.log('Chart created successfully!');
    } catch (error) {
        console.error('Error creating chart:', error);
    }
});
</script>

<?php include_once("./section/footer.php"); ?>