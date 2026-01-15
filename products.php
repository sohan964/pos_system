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
            // Add new product
            $name = sanitizeInput($_POST['name']);
            $description = sanitizeInput($_POST['description']);
            $category_id = $_POST['category_id'];
            $purchase_price = $_POST['purchase_price'];
            $selling_price = $_POST['selling_price'];
            $stock_quantity = $_POST['stock_quantity'];
            $min_stock_level = $_POST['min_stock_level'];
            $barcode = sanitizeInput($_POST['barcode']);
            $status = $_POST['status'];
            
            // Handle image upload
            $image = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                $file_info = pathinfo($_FILES['image']['name']);
                $file_ext = strtolower($file_info['extension']);
                
                if (in_array($file_ext, $allowed_types)) {
                    $upload_dir = 'uploads/products/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_name = time() . '_' . basename($_FILES['image']['name']);
                    $target_file = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                        $image = $file_name;
                    }
                }
            }

            $query = "INSERT INTO products (name, description, category_id, purchase_price, selling_price, stock_quantity, min_stock_level, barcode, image, status) 
                      VALUES (:name, :description, :category_id, :purchase_price, :selling_price, :stock_quantity, :min_stock_level, :barcode, :image, :status)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':category_id', $category_id);
            $stmt->bindParam(':purchase_price', $purchase_price);
            $stmt->bindParam(':selling_price', $selling_price);
            $stmt->bindParam(':stock_quantity', $stock_quantity);
            $stmt->bindParam(':min_stock_level', $min_stock_level);
            $stmt->bindParam(':barcode', $barcode);
            $stmt->bindParam(':image', $image);
            $stmt->bindParam(':status', $status);

            if ($stmt->execute()) {
                $message = "Product added successfully!";
                $message_type = "success";
                
                // Add stock movement
                $product_id = $db->lastInsertId();
                $query = "INSERT INTO stock_movements (product_id, movement_type, quantity, reference_id, notes) 
                          VALUES (:product_id, 'purchase', :quantity, NULL, 'Initial stock')";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':product_id', $product_id);
                $stmt->bindParam(':quantity', $stock_quantity);
                $stmt->execute();
            } else {
                $message = "Error adding product!";
                $message_type = "danger";
            }
        } elseif ($_POST['action'] == 'edit') {
            // Edit product
            $id = $_POST['id'];
            $name = sanitizeInput($_POST['name']);
            $description = sanitizeInput($_POST['description']);
            $category_id = $_POST['category_id'];
            $purchase_price = $_POST['purchase_price'];
            $selling_price = $_POST['selling_price'];
            $stock_quantity = $_POST['stock_quantity'];
            $min_stock_level = $_POST['min_stock_level'];
            $barcode = sanitizeInput($_POST['barcode']);
            $status = $_POST['status'];
            
            // Handle image upload
            $image = ''; // Keep existing image by default
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                $file_info = pathinfo($_FILES['image']['name']);
                $file_ext = strtolower($file_info['extension']);
                
                if (in_array($file_ext, $allowed_types)) {
                    $upload_dir = 'uploads/products/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_name = time() . '_' . basename($_FILES['image']['name']);
                    $target_file = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                        // Get old image to delete
                        $query = "SELECT image FROM products WHERE id = :id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':id', $id);
                        $stmt->execute();
                        $old_product = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($old_product['image'] && file_exists($upload_dir . $old_product['image'])) {
                            unlink($upload_dir . $old_product['image']);
                        }
                        $image = $file_name;
                    }
                }
            } else {
                // Keep existing image
                $query = "SELECT image FROM products WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
                $stmt->execute();
                $old_product = $stmt->fetch(PDO::FETCH_ASSOC);
                $image = $old_product['image'];
            }

            // Get old stock quantity for movement tracking
            $query = "SELECT stock_quantity FROM products WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $old_stock = $stmt->fetch(PDO::FETCH_ASSOC)['stock_quantity'];

            $query = "UPDATE products SET name = :name, description = :description, category_id = :category_id, 
                      purchase_price = :purchase_price, selling_price = :selling_price, stock_quantity = :stock_quantity, 
                      min_stock_level = :min_stock_level, barcode = :barcode, image = :image, status = :status 
                      WHERE id = :id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':category_id', $category_id);
            $stmt->bindParam(':purchase_price', $purchase_price);
            $stmt->bindParam(':selling_price', $selling_price);
            $stmt->bindParam(':stock_quantity', $stock_quantity);
            $stmt->bindParam(':min_stock_level', $min_stock_level);
            $stmt->bindParam(':barcode', $barcode);
            $stmt->bindParam(':image', $image);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $id);

            if ($stmt->execute()) {
                $message = "Product updated successfully!";
                $message_type = "success";
                
                // Add stock movement if quantity changed
                if ($old_stock != $stock_quantity) {
                    $quantity_diff = $stock_quantity - $old_stock;
                    $movement_type = $quantity_diff > 0 ? 'purchase' : 'adjustment';
                    $query = "INSERT INTO stock_movements (product_id, movement_type, quantity, reference_id, notes) 
                              VALUES (:product_id, :movement_type, :quantity, NULL, 'Stock adjustment')";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':product_id', $id);
                    $stmt->bindParam(':movement_type', $movement_type);
                    $stmt->bindParam(':quantity', abs($quantity_diff));
                    $stmt->execute();
                }
            } else {
                $message = "Error updating product!";
                $message_type = "danger";
            }
        } elseif ($_POST['action'] == 'delete') {
            // Delete product
            $id = $_POST['id'];
            
            // Get product image to delete
            $query = "SELECT image FROM products WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $query = "DELETE FROM products WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);

            if ($stmt->execute()) {
                // Delete product image
                if ($product['image'] && file_exists('uploads/products/' . $product['image'])) {
                    unlink('uploads/products/' . $product['image']);
                }
                $message = "Product deleted successfully!";
                $message_type = "success";
            } else {
                $message = "Error deleting product!";
                $message_type = "danger";
            }
        }
    }
}

// Get categories for dropdown
$query = "SELECT * FROM categories ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get products with category names
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          ORDER BY p.name";
$stmt = $db->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get product for editing (if ID is provided)
$edit_product = null;
if (isset($_GET['edit_id'])) {
    $query = "SELECT * FROM products WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_GET['edit_id']);
    $stmt->execute();
    $edit_product = $stmt->fetch(PDO::FETCH_ASSOC);
}

$current_admin = getCurrentAdmin();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - Products</title>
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
        .stock-low {
            color: #dc3545;
            font-weight: bold;
        }
        .stock-normal {
            color: #28a745;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .product-image {
            max-width: 100px;
            max-height: 100px;
            border-radius: 8px;
            object-fit: cover;
        }
        .table-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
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
                            <a class="nav-link active" href="products.php">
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
                            <i class="fas fa-box"></i> Products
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

                <!-- Add/Edit Product Form -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-<?php echo $edit_product ? 'edit' : 'plus'; ?>"></i> 
                            <?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="<?php echo $edit_product ? 'edit' : 'add'; ?>">
                            <?php if ($edit_product): ?>
                                <input type="hidden" name="id" value="<?php echo $edit_product['id']; ?>">
                            <?php endif; ?>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">Product Name</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="category_id" class="form-label">Category</label>
                                    <select class="form-select" id="category_id" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                    <?php echo ($edit_product && $edit_product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label for="purchase_price" class="form-label">Purchase Price (BDT)</label>
                                    <input type="number" class="form-control" id="purchase_price" name="purchase_price" 
                                           value="<?php echo $edit_product ? $edit_product['purchase_price'] : ''; ?>" step="0.01" min="0" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="selling_price" class="form-label">Selling Price (BDT)</label>
                                    <input type="number" class="form-control" id="selling_price" name="selling_price" 
                                           value="<?php echo $edit_product ? $edit_product['selling_price'] : ''; ?>" step="0.01" min="0" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="stock_quantity" class="form-label">Stock Quantity</label>
                                    <input type="number" class="form-control" id="stock_quantity" name="stock_quantity" 
                                           value="<?php echo $edit_product ? $edit_product['stock_quantity'] : '0'; ?>" min="0" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="min_stock_level" class="form-label">Min Stock Level</label>
                                    <input type="number" class="form-control" id="min_stock_level" name="min_stock_level" 
                                           value="<?php echo $edit_product ? $edit_product['min_stock_level'] : '10'; ?>" min="0" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="barcode" class="form-label">Barcode</label>
                                    <input type="text" class="form-control" id="barcode" name="barcode" 
                                           value="<?php echo $edit_product ? htmlspecialchars($edit_product['barcode']) : ''; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="active" <?php echo ($edit_product && $edit_product['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo ($edit_product && $edit_product['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="image" class="form-label">Product Image</label>
                                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                    <?php if ($edit_product && $edit_product['image']): ?>
                                        <div class="mt-2">
                                            <img src="uploads/products/<?php echo htmlspecialchars($edit_product['image']); ?>" 
                                                 alt="Product Image" class="product-image">
                                            <small class="d-block text-muted">Current image</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <small class="text-muted">Allowed formats: JPG, JPEG, PNG, GIF<br>Max size: 2MB</small>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-<?php echo $edit_product ? 'save' : 'plus'; ?>"></i> 
                                    <?php echo $edit_product ? 'Update Product' : 'Add Product'; ?>
                                </button>
                                <?php if ($edit_product): ?>
                                    <a href="products.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Products List -->
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="fas fa-list"></i> Products List</h5>
                        <div>
                            <input type="text" class="form-control d-inline-block" id="searchInput" placeholder="Search products..." style="width: 200px;">
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover" id="productsTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Purchase Price</th>
                                    <th>Selling Price</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td>
                                        <?php if ($product['image']): ?>
                                            <img src="uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                                 alt="Product Image" class="table-image">
                                        <?php else: ?>
                                            <i class="fas fa-image text-muted" style="font-size: 24px;"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category_name'] ?: 'N/A'); ?></td>
                                    <td><?php echo formatBDT($product['purchase_price']); ?></td>
                                    <td><?php echo formatBDT($product['selling_price']); ?></td>
                                    <td class="<?php echo $product['stock_quantity'] <= $product['min_stock_level'] ? 'stock-low' : 'stock-normal'; ?>">
                                        <?php echo $product['stock_quantity']; ?>
                                        <?php if ($product['stock_quantity'] <= $product['min_stock_level']): ?>
                                            <i class="fas fa-exclamation-triangle"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $product['status'] == 'active' ? 'success' : 'danger'; ?>">
                                            <?php echo ucfirst($product['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="products.php?edit_id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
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
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            var input = this.value.toLowerCase();
            var rows = document.querySelectorAll('#productsTable tbody tr');
            
            rows.forEach(function(row) {
                var text = row.textContent.toLowerCase();
                row.style.display = text.includes(input) ? '' : 'none';
            });
        });
    </script>
</body>
</html>