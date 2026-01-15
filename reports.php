<?php
require_once 'config/database.php';

// Check if user is logged in
requireLogin();

$database = new Database();
$db = $database->getConnection();

// Get report type
$report_type = isset($_GET['type']) ? $_GET['type'] : 'daily';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Daily Sales Report
$daily_sales = [];
if ($report_type == 'daily') {
    $query = "SELECT DATE(sale_date) as date, COUNT(*) as total_sales, SUM(total_amount) as revenue, 
              SUM(paid_amount) as paid, SUM(due_amount) as due 
              FROM sales 
              WHERE DATE(sale_date) BETWEEN :start_date AND :end_date 
              GROUP BY DATE(sale_date) 
              ORDER BY date DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    $daily_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Weekly Sales Report
$weekly_sales = [];
if ($report_type == 'weekly') {
    $query = "SELECT YEARWEEK(sale_date) as week, MIN(DATE(sale_date)) as week_start, 
              MAX(DATE(sale_date)) as week_end, COUNT(*) as total_sales, SUM(total_amount) as revenue,
              SUM(paid_amount) as paid, SUM(due_amount) as due 
              FROM sales 
              WHERE DATE(sale_date) BETWEEN :start_date AND :end_date 
              GROUP BY YEARWEEK(sale_date) 
              ORDER BY week DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    $weekly_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Monthly Sales Report
$monthly_sales = [];
if ($report_type == 'monthly') {
    $query = "SELECT YEAR(sale_date) as year, MONTH(sale_date) as month, 
              DATE_FORMAT(sale_date, '%M %Y') as month_name, COUNT(*) as total_sales, 
              SUM(total_amount) as revenue, SUM(paid_amount) as paid, SUM(due_amount) as due 
              FROM sales 
              WHERE DATE(sale_date) BETWEEN :start_date AND :end_date 
              GROUP BY YEAR(sale_date), MONTH(sale_date) 
              ORDER BY year DESC, month DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    $monthly_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Top Selling Products
$query = "SELECT p.name, SUM(sd.quantity) as total_sold, SUM(sd.total_price) as revenue 
          FROM sale_details sd 
          JOIN sales s ON sd.sale_id = s.id 
          JOIN products p ON sd.product_id = p.id 
          WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date 
          GROUP BY p.id, p.name 
          ORDER BY total_sold DESC 
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->execute();
$top_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top Customers
$query = "SELECT c.name, COUNT(s.id) as total_sales, SUM(s.total_amount) as total_spent 
          FROM sales s 
          LEFT JOIN customers c ON s.customer_id = c.id 
          WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date 
          GROUP BY c.id, c.name 
          ORDER BY total_spent DESC 
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->execute();
$top_customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Category-wise Sales
$query = "SELECT c.name as category_name, COUNT(DISTINCT s.id) as total_sales, 
          SUM(sd.total_price) as revenue 
          FROM sale_details sd 
          JOIN sales s ON sd.sale_id = s.id 
          JOIN products p ON sd.product_id = p.id 
          JOIN categories c ON p.category_id = c.id 
          WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date 
          GROUP BY c.id, c.name 
          ORDER BY revenue DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->execute();
$category_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Payment Method Summary
$query = "SELECT payment_method, COUNT(*) as count, SUM(total_amount) as total 
          FROM sales 
          WHERE DATE(sale_date) BETWEEN :start_date AND :end_date 
          GROUP BY payment_method 
          ORDER BY total DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->execute();
$payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);

$current_admin = getCurrentAdmin();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - Reports</title>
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
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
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
        .nav-pills .nav-link {
            border-radius: 10px;
            margin-right: 5px;
        }
        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
                            <a class="nav-link active" href="reports.php">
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
                            <i class="fas fa-chart-bar"></i> Reports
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

                <!-- Report Type Tabs -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-line"></i> Sales Reports</h5>
                    </div>
                    <div class="card-body">
                        <!-- Date Range Filter -->
                        <form method="GET" action="" class="mb-4">
                            <div class="row">
                                <div class="col-md-3">
                                    <label for="start_date" class="form-label">Start Date</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="end_date" class="form-label">End Date</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="type" class="form-label">Report Type</label>
                                    <select class="form-select" id="type" name="type" onchange="this.form.submit()">
                                        <option value="daily" <?php echo ($report_type == 'daily') ? 'selected' : ''; ?>>Daily</option>
                                        <option value="weekly" <?php echo ($report_type == 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                                        <option value="monthly" <?php echo ($report_type == 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label><br>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Generate Report
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- Sales Report Table -->
                        <div class="table-container">
                            <h6 class="mb-3">
                                <i class="fas fa-chart-bar"></i> 
                                <?php echo ucfirst($report_type); ?> Sales Report
                                (<?php echo formatDate($start_date); ?> to <?php echo formatDate($end_date); ?>)
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Period</th>
                                            <th>Total Sales</th>
                                            <th>Revenue</th>
                                            <th>Paid Amount</th>
                                            <th>Due Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $report_data = ${$report_type . '_sales'};
                                        $total_sales = 0;
                                        $total_revenue = 0;
                                        $total_paid = 0;
                                        $total_due = 0;
                                        
                                        foreach ($report_data as $row): 
                                            $total_sales += $row['total_sales'];
                                            $total_revenue += $row['revenue'];
                                            $total_paid += $row['paid'];
                                            $total_due += $row['due'];
                                        ?>
                                        <tr>
                                            <td>
                                                <?php 
                                                if ($report_type == 'daily') {
                                                    echo formatDate($row['date']);
                                                } elseif ($report_type == 'weekly') {
                                                    echo formatDate($row['week_start']) . ' - ' . formatDate($row['week_end']);
                                                } else {
                                                    echo $row['month_name'];
                                                }
                                                ?>
                                            </td>
                                            <td><?php echo $row['total_sales']; ?></td>
                                            <td><?php echo formatBDT($row['revenue']); ?></td>
                                            <td><?php echo formatBDT($row['paid']); ?></td>
                                            <td><?php echo formatBDT($row['due']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <tr class="table-primary fw-bold">
                                            <td>Total</td>
                                            <td><?php echo $total_sales; ?></td>
                                            <td><?php echo formatBDT($total_revenue); ?></td>
                                            <td><?php echo formatBDT($total_paid); ?></td>
                                            <td><?php echo formatBDT($total_due); ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Reports -->
                <div class="row">
                    <!-- Top Products -->
                    <div class="col-lg-6 mb-4">
                        <div class="table-container">
                            <h6 class="mb-3"><i class="fas fa-trophy"></i> Top Selling Products</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Quantity Sold</th>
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

                    <!-- Top Customers -->
                    <div class="col-lg-6 mb-4">
                        <div class="table-container">
                            <h6 class="mb-3"><i class="fas fa-users"></i> Top Customers</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Customer</th>
                                            <th>Total Sales</th>
                                            <th>Total Spent</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_customers as $customer): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($customer['name'] ?: 'Walk-in Customer'); ?></td>
                                            <td><?php echo $customer['total_sales']; ?></td>
                                            <td><?php echo formatBDT($customer['total_spent']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Category Sales -->
                    <div class="col-lg-6 mb-4">
                        <div class="table-container">
                            <h6 class="mb-3"><i class="fas fa-tags"></i> Sales by Category</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Category</th>
                                            <th>Total Sales</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($category_sales as $category): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                                            <td><?php echo $category['total_sales']; ?></td>
                                            <td><?php echo formatBDT($category['revenue']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Methods -->
                    <div class="col-lg-6 mb-4">
                        <div class="table-container">
                            <h6 class="mb-3"><i class="fas fa-credit-card"></i> Payment Methods</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Payment Method</th>
                                            <th>Count</th>
                                            <th>Total Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($payment_methods as $method): ?>
                                        <tr>
                                            <td><?php echo ucfirst($method['payment_method']); ?></td>
                                            <td><?php echo $method['count']; ?></td>
                                            <td><?php echo formatBDT($method['total']); ?></td>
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