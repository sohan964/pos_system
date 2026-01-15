<?php
require_once 'config/database.php';

// Check if user is logged in
requireLogin();

// Get dashboard statistics
$database = new Database();
$db = $database->getConnection();

// Total products
$query = "SELECT COUNT(*) as total FROM products WHERE status = 'active'";
$stmt = $db->prepare($query);
$stmt->execute();
$total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total categories
$query = "SELECT COUNT(*) as total FROM categories";
$stmt = $db->prepare($query);
$stmt->execute();
$total_categories = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total customers
$query = "SELECT COUNT(*) as total FROM customers";
$stmt = $db->prepare($query);
$stmt->execute();
$total_customers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Today's sales
$query = "SELECT COUNT(*) as total, SUM(total_amount) as amount FROM sales WHERE DATE(sale_date) = CURDATE()";
$stmt = $db->prepare($query);
$stmt->execute();
$today_sales = $stmt->fetch(PDO::FETCH_ASSOC);

// This month's sales
$query = "SELECT COUNT(*) as total, SUM(total_amount) as amount FROM sales WHERE MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())";
$stmt = $db->prepare($query);
$stmt->execute();
$month_sales = $stmt->fetch(PDO::FETCH_ASSOC);

// Low stock products
$query = "SELECT COUNT(*) as total FROM products WHERE stock_quantity <= min_stock_level AND status = 'active'";
$stmt = $db->prepare($query);
$stmt->execute();
$low_stock = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Top selling products (last 30 days)
$query = "SELECT p.name, SUM(sd.quantity) as total_sold, SUM(sd.total_price) as revenue 
          FROM sale_details sd 
          JOIN sales s ON sd.sale_id = s.id 
          JOIN products p ON sd.product_id = p.id 
          WHERE s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
          GROUP BY p.id, p.name 
          ORDER BY total_sold DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$top_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent sales
$query = "SELECT s.invoice_no, c.name as customer_name, s.total_amount, s.sale_date 
          FROM sales s 
          LEFT JOIN customers c ON s.customer_id = c.id 
          ORDER BY s.sale_date DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Daily sales for the last 7 days
$query = "SELECT DATE(sale_date) as date, COUNT(*) as total_sales, SUM(total_amount) as revenue 
          FROM sales 
          WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
          GROUP BY DATE(sale_date) 
          ORDER BY date ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$daily_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

$current_admin = getCurrentAdmin();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - Dashboard</title>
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
        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card .card-body {
            padding: 25px;
        }
        .stat-card .icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .navbar-brand {
            font-weight: 600;
            color: #667eea !important;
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
                            <a class="nav-link active" href="index.php">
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
                <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
                    <div class="container-fluid">
                        <a class="navbar-brand" href="#">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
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

                <!-- Welcome message -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h2>Welcome back, <?php echo htmlspecialchars($current_admin['full_name']); ?>!</h2>
                        <p class="text-muted">Here's what's happening with your store today.</p>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="icon bg-primary bg-gradient text-white">
                                    <i class="fas fa-box"></i>
                                </div>
                                <h5 class="card-title">Total Products</h5>
                                <h3 class="text-primary"><?php echo $total_products; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="icon bg-success bg-gradient text-white">
                                    <i class="fas fa-tags"></i>
                                </div>
                                <h5 class="card-title">Categories</h5>
                                <h3 class="text-success"><?php echo $total_categories; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="icon bg-info bg-gradient text-white">
                                    <i class="fas fa-users"></i>
                                </div>
                                <h5 class="card-title">Customers</h5>
                                <h3 class="text-info"><?php echo $total_customers; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="icon bg-warning bg-gradient text-white">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <h5 class="card-title">Low Stock</h5>
                                <h3 class="text-warning"><?php echo $low_stock; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sales Overview -->
                <div class="row mb-4">
                    <div class="col-xl-8 mb-4">
                        <div class="chart-container">
                            <h5 class="mb-4">Sales Overview</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="icon bg-primary bg-gradient text-white me-3" style="width: 40px; height: 40px; font-size: 18px;">
                                            <i class="fas fa-calendar-day"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0">Today's Sales</h6>
                                            <h4 class="text-primary mb-0"><?php echo formatBDT($today_sales['amount']); ?></h4>
                                            <small class="text-muted"><?php echo $today_sales['total']; ?> transactions</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="icon bg-success bg-gradient text-white me-3" style="width: 40px; height: 40px; font-size: 18px;">
                                            <i class="fas fa-calendar-alt"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0">This Month</h6>
                                            <h4 class="text-success mb-0"><?php echo formatBDT($month_sales['amount']); ?></h4>
                                            <small class="text-muted"><?php echo $month_sales['total']; ?> transactions</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="mt-4 mb-3">Last 7 Days Sales</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Transactions</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($daily_sales as $sale): ?>
                                        <tr>
                                            <td><?php echo date('d M Y', strtotime($sale['date'])); ?></td>
                                            <td><?php echo $sale['total_sales']; ?></td>
                                            <td><?php echo formatBDT($sale['revenue']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-4 mb-4">
                        <div class="table-container">
                            <h5 class="mb-4">Top Selling Products</h5>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Quantity</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_products as $product): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td><?php echo $product['total_sold']; ?></td>
                                            <td><?php echo formatBDT($product['revenue']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Sales -->
                <div class="row">
                    <div class="col-12">
                        <div class="table-container">
                            <h5 class="mb-4">Recent Sales</h5>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Invoice #</th>
                                            <th>Customer</th>
                                            <th>Amount</th>
                                            <th>Date</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_sales as $sale): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($sale['invoice_no']); ?></td>
                                            <td><?php echo htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer'); ?></td>
                                            <td><?php echo formatBDT($sale['total_amount']); ?></td>
                                            <td><?php echo formatDate($sale['sale_date']); ?></td>
                                            <td>
                                                <a href="sale_details.php?id=<?php echo $sale['invoice_no']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>