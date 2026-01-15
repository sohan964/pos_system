# POS System - Point of Sale Management System

A complete Point of Sale (POS) system built with PHP and MySQL, specifically designed for Bangladeshi businesses with BDT currency support.

## Features

### Core Features
- **Admin Authentication**: Secure login system with role-based access
- **Dashboard**: Comprehensive overview with statistics and analytics
- **Product Management**: Complete CRUD operations for products
- **Category Management**: Organize products by categories
- **Customer Management**: Manage customer information and purchase history
- **Sales System**: Complete POS interface with cart functionality
- **Sales Reporting**: Daily, weekly, and monthly sales reports
- **Invoice Generation**: Professional invoice printing
- **Stock Management**: Real-time stock tracking with low stock alerts
- **Payment Processing**: Multiple payment methods (Cash, Card, Mobile Banking)
- **BDT Currency**: Full support for Bangladeshi Taka

### Advanced Features
- **Product Analytics**: Top selling products and new products tracking
- **Customer Analytics**: Top customers and purchase patterns
- **Category-wise Sales**: Sales breakdown by product categories
- **Payment Method Analysis**: Track payment preferences
- **Stock Movements**: Complete inventory tracking
- **Due Management**: Track partial and due payments
- **Responsive Design**: Mobile-friendly Bootstrap interface
- **Search & Filter**: Advanced search and filtering capabilities

## System Requirements

- **PHP**: Version 7.4 or higher
- **MySQL**: Version 5.7 or higher
- **Web Server**: Apache or Nginx
- **PHP Extensions**:
  - PDO MySQL
  - Session
  - JSON
  - MBString

## Installation

### 1. Database Setup

1. Create a new database in MySQL:
   ```sql
   CREATE DATABASE pos_system;
   ```

2. Import the database structure:
   ```bash
   mysql -u username -p pos_system < database.sql
   ```

### 2. Configuration

1. Update database connection settings in `config/database.php`:
   ```php
   private $host = 'localhost';
   private $db_name = 'pos_system';
   private $username = 'your_mysql_username';
   private $password = 'your_mysql_password';
   ```

### 3. Web Server Setup

1. Place all files in your web server's document root
2. Ensure the following directories have write permissions:
   - Temporary upload directories (if any)
   - Session storage directory

### 4. Access the System

1. Open your web browser and navigate to the installation URL
2. Login with default credentials:
   - **Username**: `admin`
   - **Password**: `admin123`

### 5. Security Recommendations

1. Change the default admin password immediately
2. Update database credentials in production
3. Enable HTTPS in production
4. Regularly backup your database
5. Keep PHP and MySQL updated

## File Structure

```
POS/
├── config/
│   └── database.php          # Database configuration and helper functions
├── database.sql              # Database structure and sample data
├── index.php                 # Admin dashboard
├── login.php                 # Login page
├── logout.php                # Logout script
├── pos.php                   # Point of Sale interface
├── products.php              # Product management
├── categories.php            # Category management
├── customers.php             # Customer management
├── sales.php                 # Sales list and filtering
├── sale_details.php          # Individual sale details
├── reports.php               # Sales reports and analytics
├── profile.php               # User profile management
└── README.md                 # This file
```

## Database Schema

### Main Tables

1. **admins** - Administrator users
2. **categories** - Product categories
3. **products** - Product information
4. **customers** - Customer details
5. **sales** - Sales transactions
6. **sale_details** - Individual sale items
7. **stock_movements** - Inventory tracking

## Usage Guide

### 1. Product Management
- Add new products with purchase and selling prices
- Set minimum stock levels for alerts
- Organize products by categories
- Track stock levels in real-time

### 2. Sales Process
- Select products from the POS interface
- Add customer information (optional)
- Apply discounts
- Choose payment method
- Generate professional invoices

### 3. Reporting
- View daily, weekly, and monthly sales
- Analyze top-selling products
- Track customer purchase patterns
- Monitor payment method preferences
- Export reports for further analysis

### 4. Inventory Management
- Automatic stock updates on sales
- Low stock alerts on dashboard
- Stock movement tracking
- Purchase and adjustment records

## Currency Format

The system uses Bangladeshi Taka (BDT) with the following format:
- Symbol: ৳
- Example: ৳1,250.00

## Customization

### Adding New Payment Methods
1. Update the `payment_method` ENUM in the `sales` table
2. Modify the payment method dropdown in `pos.php`
3. Update reports to include the new method

### Customizing Invoice Design
- Modify the CSS in `sale_details.php`
- Update the invoice header and footer sections
- Add company logo and details

### Adding New Report Types
- Create new report queries in `reports.php`
- Add new report type options
- Design appropriate table layouts

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL server is running
   - Verify database exists

2. **Session Issues**
   - Check PHP session configuration
   - Ensure session directory is writable
   - Verify session_start() is called

3. **Permission Errors**
   - Check file permissions
   - Ensure web server has write access
   - Verify ownership of files

4. **Currency Display Issues**
   - Ensure UTF-8 encoding is set
   - Check font support for BDT symbol
   - Verify formatBDT() function

## Support

For technical support and questions:
1. Check this README file
2. Review the code comments
3. Test with sample data
4. Check error logs

## License

This project is open-source and available under the MIT License.

## Version History

- **Version 1.0.0** - Initial release with complete POS functionality
  - Admin authentication
  - Product and category management
  - Customer management
  - Sales system with POS interface
  - Comprehensive reporting
  - BDT currency support
  - Responsive Bootstrap design

---

**Note**: This system is designed specifically for Bangladeshi businesses but can be adapted for other regions by modifying the currency settings and locale-specific features.