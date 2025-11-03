<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

// Get product ID from URL
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

if ($product_id <= 0) {
    header("Location: stock-statement.php");
    exit();
}

// Fetch product details
$product_query = "SELECT p.*, ps.current_stock, ps.reserved_stock, ps.available_stock, 
                  c.category_name, u.unit_name, u.unit_symbol,
                  CASE 
                      WHEN ps.current_stock IS NULL THEN p.opening_stock
                      ELSE ps.current_stock 
                  END as display_stock,
                  CASE 
                      WHEN ps.available_stock IS NULL THEN p.opening_stock
                      ELSE ps.available_stock 
                  END as display_available
                  FROM products p 
                  LEFT JOIN product_stock ps ON p.id = ps.product_id 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  LEFT JOIN units u ON p.unit_id = u.id 
                  WHERE p.id = ?";

$product = null;
$stmt = mysqli_prepare($con, $product_query);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $product = mysqli_fetch_assoc($result);
    }
    mysqli_stmt_close($stmt);
}

if (!$product) {
    header("Location: stock-statement.php");
    exit();
}

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $adjustment_type = $_POST['adjustment_type'];
    $quantity = (float)$_POST['quantity'];
    $reason = trim($_POST['reason']);
    $adjustment_date = $_POST['adjustment_date'];
    
    if ($quantity <= 0) {
        $message = "Please enter a valid quantity.";
        $message_type = "error";
    } elseif (empty($reason)) {
        $message = "Please provide a reason for the adjustment.";
        $message_type = "error";
    } else {
        // Start transaction
        mysqli_begin_transaction($con);
        
        try {
            $current_stock = $product['display_stock'] ?: 0;
            
            if ($adjustment_type == 'increase') {
                $new_stock = $current_stock + $quantity;
            } else {
                $new_stock = $current_stock - $quantity;
                if ($new_stock < 0) {
                    throw new Exception("Insufficient stock. Current stock: " . $current_stock);
                }
            }
            
            // Update or insert product_stock
            $stock_update_query = "INSERT INTO product_stock (product_id, current_stock, available_stock, last_updated) 
                                   VALUES (?, ?, ?, NOW()) 
                                   ON DUPLICATE KEY UPDATE 
                                   current_stock = ?, 
                                   available_stock = ?, 
                                   last_updated = NOW()";
            
            $stmt = mysqli_prepare($con, $stock_update_query);
            if (!$stmt) {
                throw new Exception("Error preparing stock update: " . mysqli_error($con));
            }
            
            mysqli_stmt_bind_param($stmt, "idddd", $product_id, $new_stock, $new_stock, $new_stock, $new_stock);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Error updating stock: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
            
            // Log the adjustment
            $log_query = "INSERT INTO stock_adjustments (product_id, adjustment_type, quantity, reason, 
                          previous_stock, new_stock, adjustment_date, created_at) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = mysqli_prepare($con, $log_query);
            if (!$stmt) {
                throw new Exception("Error preparing adjustment log: " . mysqli_error($con));
            }
            
            mysqli_stmt_bind_param($stmt, "isdsids", $product_id, $adjustment_type, $quantity, $reason, 
                                   $current_stock, $new_stock, $adjustment_date);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Error logging adjustment: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
            
            // Commit transaction
            mysqli_commit($con);
            
            $message = "Stock adjustment completed successfully!";
            $message_type = "success";
            
            // Refresh product data
            $stmt = mysqli_prepare($con, $product_query);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $product_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                if ($result) {
                    $product = mysqli_fetch_assoc($result);
                }
                mysqli_stmt_close($stmt);
            }
            
        } catch (Exception $e) {
            mysqli_rollback($con);
            $message = "Error: " . $e->getMessage();
            $message_type = "error";
        }
    }
}

// Create stock_adjustments table if it doesn't exist
$create_table_query = "CREATE TABLE IF NOT EXISTS stock_adjustments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    adjustment_type ENUM('increase', 'decrease') NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    reason TEXT NOT NULL,
    previous_stock DECIMAL(10,2) NOT NULL,
    new_stock DECIMAL(10,2) NOT NULL,
    adjustment_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id)
)";
mysqli_query($con, $create_table_query);

// Get recent adjustments for this product
$history_query = "SELECT * FROM stock_adjustments WHERE product_id = ? ORDER BY created_at DESC LIMIT 10";
$history = [];
$stmt = mysqli_prepare($con, $history_query);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $history[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Inventory → Stock Management → Stock Adjustment</div>
        <div class="title">Stock Adjustment</div>
    </div>
    <button class="close-btn" onclick="window.location.href='stock-statement.php'" title="Close">×</button>
</div>

<div class="container">
    <?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <!-- Product Information -->
    <div class="product-info-section">
        <h3>📦 Product Information</h3>
        <div class="product-card">
            <div class="product-details">
                <h4><?php echo htmlspecialchars($product['product_name']); ?></h4>
                <?php if ($product['product_alias']): ?>
                <p class="alias">Alias: <?php echo htmlspecialchars($product['product_alias']); ?></p>
                <?php endif; ?>
                <div class="product-stats">
                    <div class="stat">
                        <label>Category:</label>
                        <span><?php echo htmlspecialchars($product['category_name'] ?: 'N/A'); ?></span>
                    </div>
                    <div class="stat">
                        <label>Current Stock:</label>
                        <span class="stock-value"><?php echo number_format($product['display_stock'] ?: 0, 2); ?> <?php echo htmlspecialchars($product['unit_symbol'] ?: $product['unit_name'] ?: ''); ?></span>
                    </div>
                    <div class="stat">
                        <label>Available Stock:</label>
                        <span class="stock-value"><?php echo number_format($product['display_available'] ?: 0, 2); ?> <?php echo htmlspecialchars($product['unit_symbol'] ?: $product['unit_name'] ?: ''); ?></span>
                    </div>
                    <div class="stat">
                        <label>Minimum Stock:</label>
                        <span><?php echo number_format($product['minimum_stock'] ?: 0, 2); ?> <?php echo htmlspecialchars($product['unit_symbol'] ?: $product['unit_name'] ?: ''); ?></span>
                    </div>
                    <div class="stat">
                        <label>Purchase Rate:</label>
                        <span>₹<?php echo number_format($product['purchase_rate'] ?: 0, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock Adjustment Form -->
    <div class="adjustment-form-section">
        <h3>📊 Stock Adjustment</h3>
        <form method="POST" class="adjustment-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="adjustment_type">Adjustment Type:</label>
                    <select name="adjustment_type" id="adjustment_type" required>
                        <option value="">Select Type</option>
                        <option value="increase">📈 Increase Stock</option>
                        <option value="decrease">📉 Decrease Stock</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="quantity">Quantity:</label>
                    <input type="number" name="quantity" id="quantity" step="0.01" min="0.01" required 
                           placeholder="Enter quantity">
                </div>

                <div class="form-group">
                    <label for="adjustment_date">Adjustment Date:</label>
                    <input type="date" name="adjustment_date" id="adjustment_date" 
                           value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="reason">Reason for Adjustment:</label>
                <textarea name="reason" id="reason" rows="3" required 
                          placeholder="Enter reason for stock adjustment (e.g., Damaged goods, Lost items, Physical count adjustment, etc.)"></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Apply Adjustment</button>
                <button type="button" class="btn" onclick="window.location.href='stock-statement.php'">❌ Cancel</button>
            </div>
        </form>
    </div>

    <!-- Adjustment History -->
    <?php if (!empty($history)): ?>
    <div class="history-section">
        <h3>📋 Recent Adjustments</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Previous Stock</th>
                        <th>New Stock</th>
                        <th>Reason</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $adjustment): ?>
                    <tr>
                        <td><?php echo date('d-m-Y', strtotime($adjustment['adjustment_date'])); ?></td>
                        <td>
                            <span class="adjustment-type <?php echo $adjustment['adjustment_type']; ?>">
                                <?php echo $adjustment['adjustment_type'] == 'increase' ? '📈 Increase' : '📉 Decrease'; ?>
                            </span>
                        </td>
                        <td class="center"><?php echo number_format($adjustment['quantity'], 2); ?></td>
                        <td class="center"><?php echo number_format($adjustment['previous_stock'], 2); ?></td>
                        <td class="center"><?php echo number_format($adjustment['new_stock'], 2); ?></td>
                        <td><?php echo htmlspecialchars($adjustment['reason']); ?></td>
                        <td><?php echo date('d-m-Y H:i', strtotime($adjustment['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.alert {
    padding: 1rem;
    margin-bottom: 1rem;
    border-radius: 4px;
    border: 1px solid transparent;
}

.alert-success {
    color: #155724;
    background-color: #d4edda;
    border-color: #c3e6cb;
}

.alert-error {
    color: #721c24;
    background-color: #f8d7da;
    border-color: #f5c6cb;
}

.product-info-section, .adjustment-form-section, .history-section {
    background: #fff;
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.product-card {
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 1rem;
    background: #f9f9f9;
}

.product-details h4 {
    margin: 0 0 0.5rem 0;
    color: #333;
    font-size: 1.2rem;
}

.alias {
    color: #666;
    font-style: italic;
    margin: 0 0 1rem 0;
}

.product-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.stat {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem;
    background: #fff;
    border-radius: 4px;
    border-left: 4px solid #007bff;
}

.stat label {
    font-weight: bold;
    color: #555;
}

.stock-value {
    font-weight: bold;
    color: #007bff;
}

.adjustment-form {
    max-width: 600px;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.form-group {
    margin-bottom: 1rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: bold;
    color: #333;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1rem;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 1.5rem;
}

.adjustment-type.increase {
    color: #28a745;
    font-weight: bold;
}

.adjustment-type.decrease {
    color: #dc3545;
    font-weight: bold;
}

@media (max-width: 768px) {
    .product-stats {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

<?php include_once("./section/foot.php"); ?>