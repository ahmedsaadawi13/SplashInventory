# SplashInventory

A complete **Multi-Tenant SaaS Inventory & Stock Tracking System** built with PHP and MySQL.

## Features

### Multi-Tenancy
- **Single Database Architecture**: All tenants share one database with complete data isolation
- **Tenant-based Access Control**: Every query is filtered by tenant_id
- **Subscription Management**: Built-in subscription plans with quota enforcement
- **API Keys**: Each tenant has a unique API key for external integrations

### User Roles & Permissions
- **platform_admin**: Manages all tenants and subscriptions
- **tenant_admin**: Full control over tenant data
- **inventory_manager**: Manages products, warehouses, and stock
- **purchaser**: Handles purchase orders and supplier invoices
- **sales_clerk / cashier**: Records sales and processes POS transactions
- **accountant**: Reviews financial reports and tax summaries
- **viewer**: Read-only access to selected modules

### Inventory Management
- **Products**: SKU, barcode, categories, brands, pricing tiers, tax rates
- **Categories**: Hierarchical product categorization
- **Warehouses**: Multiple locations (warehouses, stores, branches)
- **Stock On Hand**: Real-time stock quantities per product per warehouse
- **Stock Movements**: Complete audit trail of all stock changes
- **Low Stock Alerts**: Automatic notifications when stock falls below reorder level

### Purchase Management
- Purchase Orders with supplier tracking
- Goods Received Notes (GRN) for receiving inventory
- Supplier Invoices with payment tracking
- Purchase Returns to suppliers

### Sales Management
- Quotations for customers
- Sales Orders
- Sales Invoices with automatic stock deduction
- Sales Returns / Credit Notes
- **POS Interface**: Quick point-of-sale transactions
- Payment status tracking (unpaid, partial, paid)

### Stock Control
- **Stock Transfers**: Move stock between warehouses with approval workflow
- **Stock Adjustments**: Manual adjustments for damage, loss, shrinkage, corrections
- **Moving Average Cost**: Automatic cost calculation using moving average method
- **Stock Valuation Reports**: Real-time inventory valuation

### Financial & Tax
- **VAT/Tax Management**: Configurable tax rates per product and tenant
- **Tax-Inclusive/Exclusive Pricing**: Support for both pricing methods
- **VAT Reports**: Periodic tax summaries for compliance
- **Supplier & Customer Balances**: Track payables and receivables

### Reporting
- Stock Valuation Report
- Stock Card / Product Ledger
- Sales Reports (by product, customer, warehouse, date range)
- Purchase Reports (by supplier, product, category)
- VAT/Tax Report
- Low Stock Report
- Aging Reports (receivables & payables)
- Export to CSV

### API Integration
- **RESTful API**: External systems can integrate via API
- **Stock Movement API**: Create stock movements from POS, e-commerce, or ERP systems
- **Product & Stock Info API**: Retrieve product data and stock levels
- **Authentication**: X-API-KEY header authentication

### Subscription & Billing
- Multiple subscription plans (Starter, Professional, Enterprise)
- Quota enforcement (products, warehouses, users, documents, storage)
- Trial periods
- Billing invoices and payment tracking
- Usage monitoring

### Security
- **Password Hashing**: Using password_hash() with bcrypt
- **CSRF Protection**: Token validation on all forms
- **SQL Injection Prevention**: PDO prepared statements only
- **Input Validation & Sanitization**: All user inputs are sanitized
- **Audit Logging**: Track sensitive actions

## Requirements

- **PHP**: 7.0 or higher (compatible with PHP 7.x - 8.x)
- **MySQL**: 5.7 or higher / MariaDB 10.2+
- **Apache**: with mod_rewrite enabled
- **PHP Extensions**:
  - PDO
  - pdo_mysql
  - mbstring
  - json

## Installation

### Step 1: Clone or Download

```bash
git clone https://github.com/ahmedsaadawi13/SplashInventory.git
cd SplashInventory
```

### Step 2: Configure Environment

Copy `.env.example` to `.env` and update with your settings:

```bash
cp .env.example .env
```

Edit `.env`:

```env
# Application
APP_NAME="SplashInventory"
APP_ENV=development
APP_URL=http://localhost
APP_TIMEZONE=UTC

# Database
DB_HOST=localhost
DB_PORT=3306
DB_NAME=splash_inventory
DB_USER=root
DB_PASS=your_password

# Security
SESSION_LIFETIME=7200
CSRF_TOKEN_NAME=csrf_token

# File Upload
MAX_UPLOAD_SIZE=10485760
ALLOWED_UPLOAD_TYPES=csv,pdf,docx,xlsx,png,jpg,jpeg

# Pagination
ITEMS_PER_PAGE=20

# API
API_RATE_LIMIT=1000
```

### Step 3: Create Database

```bash
mysql -u root -p
```

```sql
CREATE DATABASE splash_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### Step 4: Import Database Schema

```bash
mysql -u root -p splash_inventory < database.sql
```

This will create all tables and import demo seed data including:
- 2 demo tenants (TechVision Inc, GlobalTrade Co)
- Platform admin and tenant users
- Sample products, categories, warehouses
- Sample sales and purchase data
- Subscription plans

### Step 5: Set Permissions

```bash
chmod -R 755 storage/uploads
chmod -R 755 storage
```

### Step 6: Configure Apache

#### Option A: Using .htaccess (if mod_rewrite is enabled)

The project includes `.htaccess` files. Just ensure mod_rewrite is enabled:

```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

#### Option B: Virtual Host Configuration

Create `/etc/apache2/sites-available/splashinventory.conf`:

```apache
<VirtualHost *:80>
    ServerName splashinventory.local
    DocumentRoot /path/to/SplashInventory/public

    <Directory /path/to/SplashInventory/public>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted

        RewriteEngine On
        RewriteCond %{REQUEST_FILENAME} !-f
        RewriteCond %{REQUEST_FILENAME} !-d
        RewriteRule ^(.*)$ index.php?url=$1 [QSA,L]
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/splashinventory_error.log
    CustomLog ${APACHE_LOG_DIR}/splashinventory_access.log combined
</VirtualHost>
```

Enable the site:

```bash
sudo a2ensite splashinventory.conf
sudo systemctl restart apache2
```

Add to `/etc/hosts`:

```
127.0.0.1   splashinventory.local
```

### Step 7: Access Application

Navigate to `http://localhost/SplashInventory/public` or `http://splashinventory.local`

## Demo Credentials

### Platform Admin
- **Email**: admin@splashinventory.com
- **Password**: password

### Tenant Admin (TechVision Inc)
- **Email**: admin@techvision.com
- **Password**: password

### Other Roles (TechVision Inc)
- **Inventory Manager**: inventory@techvision.com / password
- **Purchaser**: purchase@techvision.com / password
- **Sales Clerk**: sales@techvision.com / password
- **Accountant**: accountant@techvision.com / password

### Tenant Admin (GlobalTrade Co)
- **Email**: admin@globaltrade.com
- **Password**: password

## API Documentation

### Authentication

All API requests must include an API key in the header:

```
X-API-KEY: your_tenant_api_key
```

### Endpoints

#### 1. Stock Movement API

**POST** `/api/stock-movement`

Create stock movements from external systems (POS, e-commerce, ERP).

**Request Body:**

```json
{
  "movement_type": "purchase_receive",
  "warehouse_code": "WH-MAIN",
  "reference_number": "PO-12345",
  "movement_date": "2025-01-20",
  "notes": "Stock received from supplier",
  "items": [
    {
      "sku": "SKU-IP14-128",
      "quantity": 50,
      "unit_cost": 699.00
    },
    {
      "barcode": "1234567890002",
      "quantity": 30,
      "unit_cost": 799.00
    }
  ]
}
```

**Movement Types:**
- `purchase_receive`: Receiving purchased goods
- `adjustment_increase`: Increase stock (production, found items)
- `adjustment_decrease`: Decrease stock (damage, loss)
- `external_sale`: Stock sold via external system

**Response:**

```json
{
  "status": "success",
  "message": "Stock movements created",
  "summary": {
    "total_items": 2,
    "total_quantity": 80,
    "movement_ids": [123, 124]
  }
}
```

#### 2. Products & Stock Info API

**GET** `/api/products`

Retrieve product and stock information.

**Query Parameters:**
- `sku`: Get specific product by SKU
- `barcode`: Get specific product by barcode
- `page`: Page number (default: 1)
- `per_page`: Results per page (max: 100, default: 20)
- `category_id`: Filter by category
- `in_stock_only`: true/false

**Example: Get Product by SKU**

```
GET /api/products?sku=SKU-IP14-128
```

**Response:**

```json
{
  "product": {
    "id": 1,
    "sku": "SKU-IP14-128",
    "barcode": "1234567890001",
    "name": "iPhone 14 128GB",
    "cost_price": "699.00",
    "selling_price": "899.00",
    "tax_rate": "10.00",
    "stock_by_warehouse": [
      {
        "warehouse_id": 1,
        "warehouse_name": "Main Warehouse",
        "warehouse_code": "WH-MAIN",
        "quantity": "50.000",
        "average_cost": "699.00"
      },
      {
        "warehouse_id": 2,
        "warehouse_name": "San Francisco Store",
        "warehouse_code": "BR-SF-01",
        "quantity": "25.000",
        "average_cost": "699.00"
      }
    ],
    "total_stock": 75
  }
}
```

**Example: List Products**

```
GET /api/products?page=1&per_page=10&in_stock_only=true
```

**Response:**

```json
{
  "products": [...],
  "pagination": {
    "page": 1,
    "per_page": 10,
    "total": 150,
    "total_pages": 15
  }
}
```

### API Keys

Each tenant has a unique API key. Find it in the database:

```sql
SELECT name, api_key FROM tenants WHERE id = 1;
```

Or regenerate via tenant settings in the application.

**Demo API Keys:**
- **TechVision**: `1234567890abcdef1234567890abcdef1234567890abcdef1234567890abcdef`
- **GlobalTrade**: `fedcba0987654321fedcba0987654321fedcba0987654321fedcba0987654321`

## Running Tests

Simple functional tests are included to verify core functionality:

```bash
php tests/test_runner.php
```

Expected output:

```
=================================
  SplashInventory Test Suite
=================================

✓ PASS: Database connection successful
✓ PASS: Tenant model - findAll() returns results
✓ PASS: Tenant model - findById() works
✓ PASS: User model - findByEmail() works
✓ PASS: User model - verifyCredentials() works
✓ PASS: Product model - getByTenant() returns results
✓ PASS: Product model - getLowStock() works
✓ PASS: Stock model - getStock() works
✓ PASS: Stock model - getValuation() works
✓ PASS: Subscription model - isActive() works
✓ PASS: Subscription model - checkQuota() works

=================================
  Test Results
=================================
Total Tests: 11
Passed: 11
Failed: 0

✓ All tests passed!
=================================
```

## Project Structure

```
SplashInventory/
├── app/
│   ├── controllers/       # All controller classes
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── ProductController.php
│   │   ├── SalesController.php
│   │   ├── ApiController.php
│   │   └── ...
│   ├── models/           # All model classes
│   │   ├── Tenant.php
│   │   ├── User.php
│   │   ├── Product.php
│   │   ├── SalesInvoice.php
│   │   └── ...
│   ├── views/            # View templates
│   │   ├── layout/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── products/
│   │   └── ...
│   ├── core/             # Core framework classes
│   │   ├── Database.php
│   │   ├── Model.php
│   │   ├── Controller.php
│   │   ├── Router.php
│   │   └── View.php
│   └── helpers/          # Helper functions
│       └── functions.php
├── public/               # Web root
│   ├── index.php         # Application entry point
│   ├── .htaccess
│   └── assets/
│       ├── css/
│       ├── js/
│       └── img/
├── config/
│   └── config.php        # Configuration loader
├── storage/
│   └── uploads/          # File uploads
├── tests/
│   └── test_runner.php   # Test suite
├── database.sql          # Database schema + seed data
├── .env.example          # Environment template
├── .env                  # Your environment (not in git)
├── .htaccess
└── README.md
```

## Architecture

### MVC Pattern

**SplashInventory** uses a clean, lightweight custom MVC architecture:

- **Models** (`app/models/`): Handle all database operations using PDO
- **Views** (`app/views/`): Pure PHP templates with minimal logic
- **Controllers** (`app/controllers/`): Handle HTTP requests, validate input, call models, render views
- **Router** (`app/core/Router.php`): Routes all requests to appropriate controllers

### Multi-Tenancy

- **Single Database**: All tenants share one database
- **Tenant Isolation**: Every table (except `tenants` and `subscription_plans`) has a `tenant_id` column
- **Automatic Filtering**: All queries automatically filter by `$_SESSION['tenant_id']`
- **Security**: No tenant can access another tenant's data

### Stock Management

- **Stock On Hand**: Stores current quantity per product per warehouse
- **Stock Movements**: Immutable log of all stock changes
- **Moving Average Cost**: Automatically calculated when receiving stock
- **Transactions**: All stock operations use database transactions for consistency

## Deployment

### Production Checklist

1. **Environment**:
   - Set `APP_ENV=production` in `.env`
   - Disable error display in `config/config.php`

2. **Database**:
   - Use strong database credentials
   - Enable MySQL query cache
   - Regular backups

3. **Security**:
   - Use HTTPS (SSL certificate)
   - Change all default passwords
   - Regenerate API keys
   - Enable firewall

4. **Performance**:
   - Enable PHP OpCache
   - Configure Apache/Nginx for production
   - Use CDN for static assets
   - Enable gzip compression

5. **Monitoring**:
   - Set up error logging
   - Monitor disk space for uploads
   - Track database performance

### Nginx Configuration

```nginx
server {
    listen 80;
    server_name splashinventory.com;
    root /var/www/SplashInventory/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?url=$uri&$args;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

## CSV Import

Upload CSV files to import:
- Products
- Customers
- Suppliers

Expected CSV format for products:

```csv
sku,barcode,name,category,brand,cost_price,selling_price,reorder_level
SKU-001,123456789,Product Name,Electronics,BrandName,10.00,15.00,10
```

## Troubleshooting

### Database Connection Error

Check your `.env` file and ensure:
- Database credentials are correct
- MySQL service is running
- Database exists

### 404 Errors / Routes Not Working

- Ensure Apache `mod_rewrite` is enabled
- Check `.htaccess` files are present
- Verify `AllowOverride All` in Apache config

### Permission Denied for Uploads

```bash
chmod -R 755 storage/uploads
chown -R www-data:www-data storage
```

### Session Issues

Ensure PHP session directory is writable:

```bash
ls -la /var/lib/php/sessions
```

## License

MIT License

Copyright (c) 2025 SplashInventory

Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the "Software"), to deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.

## Support

For issues and questions:
- GitHub Issues: https://github.com/ahmedsaadawi13/SplashInventory/issues
- Email: ahmed.sha3ban13@gmail.com

## Contributing

Contributions are welcome! Please:
1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## Roadmap

Future enhancements:
- [ ] Batch/Lot tracking with expiry dates
- [ ] Barcode label printing
- [ ] Email notifications (SMTP integration)
- [ ] Advanced analytics dashboard
- [ ] Mobile app (iOS/Android)
- [ ] Multi-currency support
- [ ] Import from external systems
- [ ] Real-time notifications using WebSockets

## Credits

Developed with ❤️ for the SaaS community.

Built using:
- Pure PHP (7.0+)
- MySQL/MariaDB
- Vanilla JavaScript
- Custom MVC Framework
