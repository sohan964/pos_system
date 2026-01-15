<?php
require_once 'config/database.php';

// Check if user is logged in
requireLogin();

$database = new Database();
$db = $database->getConnection();

if (!isset($_GET['id'])) {
    header('Location: sales.php');
    exit();
}

$invoice_no = sanitizeInput($_GET['id']);

// Get sale details
$query = "SELECT s.*, c.name as customer_name, c.phone as customer_phone, c.address as customer_address, 
          a.full_name as admin_name 
          FROM sales s 
          LEFT JOIN customers c ON s.customer_id = c.id 
          LEFT JOIN admins a ON s.admin_id = a.id 
          WHERE s.invoice_no = :invoice_no";
$stmt = $db->prepare($query);
$stmt->bindParam(':invoice_no', $invoice_no);
$stmt->execute();
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    header('Location: sales.php');
    exit();
}

// Get sale items
$query = "SELECT sd.*, p.name as product_name 
          FROM sale_details sd 
          JOIN products p ON sd.product_id = p.id 
          WHERE sd.sale_id = :sale_id 
          ORDER BY sd.id";
$stmt = $db->prepare($query);
$stmt->bindParam(':sale_id', $sale['id']);
$stmt->execute();
$sale_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$current_admin = getCurrentAdmin();
$print_mode = isset($_GET['print']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - Sale Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        <?php if (!$print_mode): ?>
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
        <?php else: ?>
        body {
            background: white;
            padding: 20px;
        }
        .no-print {
            display: none !important;
        }
        @media print {
            body {
                padding: 0;
            }
            .print-break {
                page-break-inside: avoid;
            }
        }
        <?php endif; ?>
        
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
        .invoice-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px 15px 0 0;
            text-align: center;
        }
        .invoice-body {
            background: white;
            padding: 30px;
            border-radius: 0 0 15px 15px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .badge-paid {
            background-color: #28a745;
        }
        .badge-partial {
            background-color: #ffc107;
        }
        .badge-due {
            background-color: #dc3545;
        }
        .table th {
            border-top: none;
            font-weight: 600;
            background: #f8f9fa;
        }
        .total-row {
            font-weight: bold;
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php if (!$print_mode): ?>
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
                            <a class="nav-link" href="pos.php">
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
                <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4 no-print">
                    <div class="container-fluid">
                        <a class="navbar-brand" href="#">
                            <i class="fas fa-receipt"></i> Sale Details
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
    <?php endif; ?>

                <!-- Invoice -->
                <div class="card print-break">
                    <div class="invoice-header">
                        <h2><i class="fas fa-cash-register"></i> POS System</h2>
                        <h4>INVOICE</h4>
                        <p class="mb-0">Point of Sale Management System</p>
                    </div>
                    
                    <div class="invoice-body">
                        <!-- Invoice Info -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5>Invoice Information</h5>
                                <p><strong>Invoice #:</strong> <?php echo htmlspecialchars($sale['invoice_no']); ?></p>
                                <p><strong>Date:</strong> <?php echo formatDate($sale['sale_date']); ?></p>
                                <p><strong>Sales Person:</strong> <?php echo htmlspecialchars($sale['admin_name']); ?></p>
                                <p><strong>Payment Method:</strong> <?php echo ucfirst($sale['payment_method']); ?></p>
                                <p><strong>Payment Status:</strong> 
                                    <span class="badge badge-<?php echo $sale['payment_status']; ?>">
                                        <?php echo ucfirst($sale['payment_status']); ?>
                                    </span>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <h5>Customer Information</h5>
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer'); ?></p>
                                <?php if ($sale['customer_phone']): ?>
                                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($sale['customer_phone']); ?></p>
                                <?php endif; ?>
                                <?php if ($sale['customer_address']): ?>
                                    <p><strong>Address:</strong> <?php echo htmlspecialchars($sale['customer_address']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Sale Items -->
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Product Name</th>
                                        <th>Quantity</th>
                                        <th>Unit Price</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $item_count = 0; ?>
                                    <?php foreach ($sale_items as $item): ?>
                                    <tr>
                                        <td><?php echo ++$item_count; ?></td>
                                        <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td><?php echo formatBDT($item['unit_price']); ?></td>
                                        <td><?php echo formatBDT($item['total_price']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <tr class="total-row">
                                        <td colspan="4" class="text-end">Subtotal:</td>
                                        <td><?php echo formatBDT($sale['subtotal']); ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-end">Discount:</td>
                                        <td>-<?php echo formatBDT($sale['discount']); ?></td>
                                    </tr>
                                    <tr class="total-row">
                                        <td colspan="4" class="text-end">Total Amount:</td>
                                        <td><?php echo formatBDT($sale['total_amount']); ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-end">Paid Amount:</td>
                                        <td><?php echo formatBDT($sale['paid_amount']); ?></td>
                                    </tr>
                                    <tr class="total-row">
                                        <td colspan="4" class="text-end">Due Amount:</td>
                                        <td><?php echo formatBDT($sale['due_amount']); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($sale['notes']): ?>
                        <div class="mb-4">
                            <h5>Notes</h5>
                            <p><?php echo nl2br(htmlspecialchars($sale['notes'])); ?></p>
                        </div>
                        <?php endif; ?>

                        <!-- Footer -->
                        <div class="text-center mt-4">
                            <p class="text-muted">Thank you for your business!</p>
                            <p class="text-muted">For any queries, please contact us.</p>
                        </div>
                    </div>
                </div>

                <?php if (!$print_mode): ?>
                <!-- Action Buttons -->
                <div class="card mt-4 no-print">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <a href="sales.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Sales
                            </a>
                            <div>
                                <button onclick="window.print()" class="btn btn-primary">
                                    <i class="fas fa-print"></i> Print Invoice
                                </button>
                                <a href="pos.php" class="btn btn-success">
                                    <i class="fas fa-plus"></i> New Sale
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>