<?php
require_once 'config/database.php';

// Check if user is logged in
requireLogin();

$database = new Database();
$db = $database->getConnection();

$message = '';
$message_type = '';

// Handle form submission for completing sale
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'complete_sale') {
    try {
        $db->beginTransaction();
        
        // Get form data
        $customer_id = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
        $payment_method = $_POST['payment_method'];
        $paid_amount = $_POST['paid_amount'];
        $discount = $_POST['discount'] ?: 0;
        $notes = sanitizeInput($_POST['notes']);
        
        // Get cart items from session
        $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
        
        if (empty($cart)) {
            throw new Exception("Cart is empty!");
        }
        
        // Calculate totals
        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal += $item['quantity'] * $item['price'];
        }
        
        $total_amount = $subtotal - $discount;
        $due_amount = $total_amount - $paid_amount;
        $payment_status = ($due_amount <= 0) ? 'paid' : (($paid_amount > 0) ? 'partial' : 'due');
        
        // Create sale record
        $invoice_no = generateInvoiceNo();
        $admin_id = $_SESSION['admin_id'];
        
        $query = "INSERT INTO sales (invoice_no, customer_id, admin_id, subtotal, discount, total_amount, paid_amount, due_amount, payment_method, payment_status, notes) 
                  VALUES (:invoice_no, :customer_id, :admin_id, :subtotal, :discount, :total_amount, :paid_amount, :due_amount, :payment_method, :payment_status, :notes)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':invoice_no', $invoice_no);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':subtotal', $subtotal);
        $stmt->bindParam(':discount', $discount);
        $stmt->bindParam(':total_amount', $total_amount);
        $stmt->bindParam(':paid_amount', $paid_amount);
        $stmt->bindParam(':due_amount', $due_amount);
        $stmt->bindParam(':payment_method', $payment_method);
        $stmt->bindParam(':payment_status', $payment_status);
        $stmt->bindParam(':notes', $notes);
        $stmt->execute();
        
        $sale_id = $db->lastInsertId();
        
        // Add sale details and update stock
        foreach ($cart as $product_id => $item) {
            // Add sale detail
            $total_price = $item['quantity'] * $item['price'];
            $query = "INSERT INTO sale_details (sale_id, product_id, quantity, unit_price, total_price) 
                      VALUES (:sale_id, :product_id, :quantity, :unit_price, :total_price)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':sale_id', $sale_id);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->bindParam(':quantity', $item['quantity']);
            $stmt->bindParam(':unit_price', $item['price']);
            $stmt->bindParam(':total_price', $total_price);
            $stmt->execute();
            
            // Update product stock
            $qty = $item['quantity'];
            $query = "UPDATE products SET stock_quantity = stock_quantity - :quantity WHERE id = :product_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':quantity', $qty);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            
            // Add stock movement
            $query = "INSERT INTO stock_movements (product_id, movement_type, quantity, reference_id, notes) 
                      VALUES (:product_id, 'sale', :quantity, :sale_id, 'Sale: " . $invoice_no . "')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->bindParam(':quantity', $qty);
            $stmt->bindParam(':sale_id', $sale_id);
            $stmt->execute();
        }
        
        $db->commit();
        
        // Clear cart
        unset($_SESSION['cart']);
        
        $message = "Sale completed successfully! Invoice: $invoice_no";
        $message_type = "success";
        
        // Redirect to sale details
        header("Location: sale_details.php?id=$invoice_no");
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $message = "Error completing sale: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Handle cart operations
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add_to_cart') {
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        
        // Get product details
        $query = "SELECT * FROM products WHERE id = :product_id AND status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product && $quantity > 0 && $quantity <= $product['stock_quantity']) {
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            
            if (isset($_SESSION['cart'][$product_id])) {
                $new_quantity = $_SESSION['cart'][$product_id]['quantity'] + $quantity;
                if ($new_quantity <= $product['stock_quantity']) {
                    $_SESSION['cart'][$product_id]['quantity'] = $new_quantity;
                } else {
                    $message = "Not enough stock available!";
                    $message_type = "danger";
                }
            } else {
                $_SESSION['cart'][$product_id] = [
                    'name' => $product['name'],
                    'price' => $product['selling_price'],
                    'quantity' => $quantity,
                    'stock' => $product['stock_quantity']
                ];
            }
        } else {
            $message = "Invalid product or insufficient stock!";
            $message_type = "danger";
        }
    } elseif ($_POST['action'] == 'update_cart') {
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        
        if (isset($_SESSION['cart'][$product_id]) && $quantity > 0) {
            $_SESSION['cart'][$product_id]['quantity'] = $quantity;
        }
    } elseif ($_POST['action'] == 'remove_from_cart') {
        $product_id = $_POST['product_id'];
        if (isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
        }
    } elseif ($_POST['action'] == 'clear_cart') {
        unset($_SESSION['cart']);
    }
}

// Get products for search
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.status = 'active' AND p.stock_quantity > 0 
          ORDER BY p.name";
$stmt = $db->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get customers for dropdown
$query = "SELECT * FROM customers ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get cart items
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$cart_total = 0;
foreach ($cart as $item) {
    $cart_total += $item['quantity'] * $item['price'];
}

$current_admin = getCurrentAdmin();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - New Sale</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        .sidebar .nav-link i {
            width: 25px;
        }
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .navbar-brand {
            font-weight: 600;
            color: #667eea !important;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .product-item {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        .product-item:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        .cart-item {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .quantity-input {
            width: 70px;
        }
        .total-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white"><i class="fas fa-cash-register"></i> POS System</h4>
                        <small class="text-white-50">Point of Sale Management</small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="pos.php">
                                <i class="fas fa-shopping-cart"></i> New Sale
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="products.php">
                                <i class="fas fa-box"></i> Products
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="categories.php">
                                <i class="fas fa-tags"></i> Categories
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="customers.php">
                                <i class="fas fa-users"></i> Customers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="sales.php">
                                <i class="fas fa-receipt"></i> Sales
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-chart-bar"></i> Reports
                            </a>
                        </li>
                    </ul>
                    
                    <hr class="text-white-50">
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user"></i> Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Top navbar -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
                    <div class="container-fluid">
                        <a class="navbar-brand" href="#">
                            <i class="fas fa-shopping-cart"></i> New Sale
                        </a>
                        <div class="d-flex align-items-center">
                            <span class="me-3">
                                <i class="fas fa-user-circle"></i> 
                                <?php echo htmlspecialchars($current_admin['full_name']); ?>
                            </span>
                            <span class="text-muted">
                                <i class="fas fa-clock"></i> 
                                <?php echo date('d M Y h:i A'); ?>
                            </span>
                        </div>
                    </div>
                </nav>

                <!-- Message display -->
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Products Section -->
                    <div class="col-lg-8 mb-4">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-box"></i> Products</h5>
                            </div>
                            <div class="card-body">
                                <!-- Search bar -->
                                <div class="mb-3">
                                    <input type="text" class="form-control" id="productSearch" placeholder="Search products...">
                                </div>
                                
                                <!-- Products grid -->
                                <div class="row" id="productsGrid">
                                    <?php foreach ($products as $product): ?>
                                    <div class="col-md-4 mb-3">
                                        <div class="card product-item h-100" data-name="<?php echo strtolower($product['name']); ?>" data-category="<?php echo strtolower($product['category_name'] ?: ''); ?>">
                                        <img src="<?php echo htmlspecialchars('./uploads/products/'. $product['image'] ?: 'assets/default_product.png'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 150px; object-fit: cover;">    
                                        <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h6>
                                                <p class="card-text">
                                                    <small class="text-muted"><?php echo htmlspecialchars($product['category_name'] ?: 'Uncategorized'); ?></small><br>
                                                    <strong>Price: <?php echo formatBDT($product['selling_price']); ?></strong><br>
                                                    <small>Stock: <?php echo $product['stock_quantity']; ?></small>
                                                </p>
                                                <form method="POST" action="" class="d-flex">
                                                    <input type="hidden" name="action" value="add_to_cart">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <input type="number" name="quantity" class="form-control form-control-sm quantity-input me-2" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-plus"></i> Add
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cart Section -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-shopping-cart"></i> Cart</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($cart)): ?>
                                    <p class="text-muted text-center">Cart is empty</p>
                                <?php else: ?>
                                    <?php foreach ($cart as $product_id => $item): ?>
                                    <div class="cart-item">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="action" value="remove_from_cart">
                                                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <form method="POST" action="" class="d-flex align-items-center">
                                                <input type="hidden" name="action" value="update_cart">
                                                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                                <input type="number" name="quantity" class="form-control form-control-sm quantity-input me-2" 
                                                       value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>"
                                                       onchange="this.form.submit()">
                                            </form>
                                            <span><?php echo formatBDT($item['quantity'] * $item['price']); ?></span>
                                        </div>
                                        <small class="text-muted"><?php echo $item['quantity']; ?> × <?php echo formatBDT($item['price']); ?></small>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Customer and Payment Section -->
                        <div class="card mt-3">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-user"></i> Customer & Payment</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" id="saleForm">
                                    <input type="hidden" name="action" value="complete_sale">
                                    
                                    <div class="mb-3">
                                        <label for="customer_id" class="form-label">Customer (Optional)</label>
                                        <select class="form-select" id="customer_id" name="customer_id">
                                            <option value="">Walk-in Customer</option>
                                            <?php foreach ($customers as $customer): ?>
                                                <option value="<?php echo $customer['id']; ?>">
                                                    <?php echo htmlspecialchars($customer['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="discount" class="form-label">Discount (BDT)</label>
                                        <input type="number" class="form-control" id="discount" name="discount" value="0" min="0" step="0.01">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="payment_method" class="form-label">Payment Method</label>
                                        <select class="form-select" id="payment_method" name="payment_method" required>
                                            <option value="cash">Cash</option>
                                            <option value="card">Card</option>
                                            <option value="mobile_banking">Mobile Banking</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="paid_amount" class="form-label">Paid Amount (BDT)</label>
                                        <input type="number" class="form-control" id="paid_amount" name="paid_amount" 
                                               value="<?php echo $cart_total; ?>" min="0" step="0.01" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Notes</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-success w-100" <?php echo empty($cart) ? 'disabled' : ''; ?>>
                                        <i class="fas fa-check"></i> Complete Sale
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total Summary -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="total-section">
                            <div class="row">
                                <div class="col-md-3">
                                    <h6>Subtotal</h6>
                                    <h4><?php echo formatBDT($cart_total); ?></h4>
                                </div>
                                <div class="col-md-3">
                                    <h6>Discount</h6>
                                    <h4 id="discountDisplay"><?php echo formatBDT(0); ?></h4>
                                </div>
                                <div class="col-md-3">
                                    <h6>Total</h6>
                                    <h4 id="totalDisplay"><?php echo formatBDT($cart_total); ?></h4>
                                </div>
                                <div class="col-md-3">
                                    <h6>Items</h6>
                                    <h4><?php echo count($cart); ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Product search functionality
        document.getElementById('productSearch').addEventListener('keyup', function() {
            var input = this.value.toLowerCase();
            var products = document.querySelectorAll('.product-item');
            
            products.forEach(function(product) {
                var name = product.getAttribute('data-name');
                var category = product.getAttribute('data-category');
                var matches = name.includes(input) || category.includes(input);
                product.parentElement.style.display = matches ? '' : 'none';
            });
        });

        // Update totals when discount changes
        document.getElementById('discount').addEventListener('input', function() {
            var subtotal = <?php echo $cart_total; ?>;
            var discount = parseFloat(this.value) || 0;
            var total = subtotal - discount;
            
            document.getElementById('discountDisplay').textContent = '৳' + discount.toFixed(2);
            document.getElementById('totalDisplay').textContent = '৳' + total.toFixed(2);
            document.getElementById('paid_amount').value = total;
        });
    </script>
</body>
</html>