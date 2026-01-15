<?php
require_once 'config/database.php';

// Check if user is logged in
requireLogin();

$database = new Database();
$db = $database->getConnection();

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add') {
            // Add new customer
            $name = sanitizeInput($_POST['name']);
            $phone = sanitizeInput($_POST['phone']);
            $email = sanitizeInput($_POST['email']);
            $address = sanitizeInput($_POST['address']);

            $query = "INSERT INTO customers (name, phone, email, address) VALUES (:name, :phone, :email, :address)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':address', $address);

            if ($stmt->execute()) {
                $message = "Customer added successfully!";
                $message_type = "success";
            } else {
                $message = "Error adding customer!";
                $message_type = "danger";
            }
        } elseif ($_POST['action'] == 'edit') {
            // Edit customer
            $id = $_POST['id'];
            $name = sanitizeInput($_POST['name']);
            $phone = sanitizeInput($_POST['phone']);
            $email = sanitizeInput($_POST['email']);
            $address = sanitizeInput($_POST['address']);

            $query = "UPDATE customers SET name = :name, phone = :phone, email = :email, address = :address WHERE id = :id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':id', $id);

            if ($stmt->execute()) {
                $message = "Customer updated successfully!";
                $message_type = "success";
            } else {
                $message = "Error updating customer!";
                $message_type = "danger";
            }
        } elseif ($_POST['action'] == 'delete') {
            // Delete customer
            $id = $_POST['id'];
            
            // Check if customer has sales
            $query = "SELECT COUNT(*) as count FROM sales WHERE customer_id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $sales_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            if ($sales_count > 0) {
                $message = "Cannot delete customer! They have $sales_count sales records.";
                $message_type = "danger";
            } else {
                $query = "DELETE FROM customers WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);

                if ($stmt->execute()) {
                    $message = "Customer deleted successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error deleting customer!";
                    $message_type = "danger";
                }
            }
        }
    }
}

// Get customers with sales statistics
$query = "SELECT c.*, COUNT(s.id) as total_sales, COALESCE(SUM(s.total_amount), 0) as total_spent 
          FROM customers c 
          LEFT JOIN sales s ON c.id = s.customer_id 
          GROUP BY c.id 
          ORDER BY c.name";
$stmt = $db->prepare($query);
$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get customer for editing (if ID is provided)
$edit_customer = null;
if (isset($_GET['edit_id'])) {
    $query = "SELECT * FROM customers WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_GET['edit_id']);
    $stmt->execute();
    $edit_customer = $stmt->fetch(PDO::FETCH_ASSOC);
}

$current_admin = getCurrentAdmin();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - Customers</title>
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
        .customer-card {
            transition: transform 0.3s;
            cursor: pointer;
        }
        .customer-card:hover {
            transform: translateY(-5px);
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
                            <a class="nav-link active" href="customers.php">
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
                            <i class="fas fa-users"></i> Customers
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

                <!-- Add/Edit Customer Form -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-<?php echo $edit_customer ? 'edit' : 'plus'; ?>"></i> 
                            <?php echo $edit_customer ? 'Edit Customer' : 'Add New Customer'; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="<?php echo $edit_customer ? 'edit' : 'add'; ?>">
                            <?php if ($edit_customer): ?>
                                <input type="hidden" name="id" value="<?php echo $edit_customer['id']; ?>">
                            <?php endif; ?>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">Customer Name</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['name']) : ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="text" class="form-control" id="phone" name="phone" 
                                           value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['phone']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['email']) : ''; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="address" class="form-label">Address</label>
                                    <input type="text" class="form-control" id="address" name="address" 
                                           value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['address']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-<?php echo $edit_customer ? 'save' : 'plus'; ?>"></i> 
                                    <?php echo $edit_customer ? 'Update Customer' : 'Add Customer'; ?>
                                </button>
                                <?php if ($edit_customer): ?>
                                    <a href="customers.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Customers List -->
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="fas fa-list"></i> Customers List</h5>
                        <div>
                            <input type="text" class="form-control d-inline-block" id="searchInput" placeholder="Search customers..." style="width: 200px;">
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover" id="customersTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Total Sales</th>
                                    <th>Total Spent</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td><?php echo $customer['id']; ?></td>
                                    <td><?php echo htmlspecialchars($customer['name']); ?></td>
                                    <td><?php echo htmlspecialchars($customer['phone'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($customer['email'] ?: 'N/A'); ?></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo $customer['total_sales']; ?> sales
                                        </span>
                                    </td>
                                    <td><?php echo formatBDT($customer['total_spent']); ?></td>
                                    <td>
                                        <a href="customers.php?edit_id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="customer_sales.php?id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this customer?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $customer['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                    <?php echo $customer['total_sales'] > 0 ? 'disabled' : ''; ?>
                                                    title="<?php echo $customer['total_sales'] > 0 ? 'Cannot delete customer with sales' : 'Delete customer'; ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Customer Cards View -->
                <div class="mt-4">
                    <h5 class="mb-3"><i class="fas fa-th-large"></i> Top Customers</h5>
                    <div class="row">
                        <?php 
                        // Sort customers by total spent and get top 6
                        usort($customers, function($a, $b) {
                            return $b['total_spent'] - $a['total_spent'];
                        });
                        $top_customers = array_slice($customers, 0, 6);
                        ?>
                        <?php foreach ($top_customers as $customer): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card customer-card h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($customer['name']); ?></h5>
                                    <p class="card-text text-muted">
                                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($customer['phone'] ?: 'N/A'); ?><br>
                                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($customer['email'] ?: 'N/A'); ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="text-muted">Total Spent</small><br>
                                            <strong><?php echo formatBDT($customer['total_spent']); ?></strong>
                                        </div>
                                        <div>
                                            <span class="badge bg-primary"><?php echo $customer['total_sales']; ?> sales</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            var input = this.value.toLowerCase();
            var rows = document.querySelectorAll('#customersTable tbody tr');
            
            rows.forEach(function(row) {
                var text = row.textContent.toLowerCase();
                row.style.display = text.includes(input) ? '' : 'none';
            });
        });
    </script>
</body>
</html>