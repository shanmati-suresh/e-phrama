# E-Pharmacy Website

A comprehensive e-pharmacy website built with HTML, CSS, JavaScript, PHP, and MySQL featuring advanced database operations including joins, subqueries, and triggers.

## Features

### User Management
- **User Registration & Login**: Secure user authentication with password hashing
- **User Profile Management**: Complete profile with personal information and statistics
- **Session Management**: Secure session handling with database storage

### Product Management
- **Product Catalog**: Comprehensive product listing with categories
- **Advanced Search**: Full-text search with relevance scoring and highlighting
- **Product Categories**: Organized medicine categories with product counts
- **Stock Management**: Real-time stock tracking and low stock alerts
- **Prescription Handling**: Separate handling for prescription-required medicines

### Shopping Features
- **Shopping Cart**: Add, remove, and update cart items
- **Cart Persistence**: Cart items saved across sessions
- **Real-time Updates**: AJAX-powered cart updates without page refresh
- **Stock Validation**: Prevents over-ordering and shows stock availability

### Advanced Database Features
- **MySQL Joins**: Complex queries joining multiple tables for product displays
- **Subqueries**: Used for statistics, product counts, and user analytics
- **Database Triggers**: Automatic updates for stock, login tracking, and search history
- **Search History**: Tracks user searches with result counts
- **Order Management**: Complete order tracking and history

## Database Schema

### Tables
1. **users** - User account information
2. **categories** - Product categories
3. **products** - Medicine/product catalog
4. **cart** - Shopping cart items
5. **orders** - Order headers
6. **order_items** - Order line items
7. **user_sessions** - Active user sessions
8. **search_history** - User search tracking

### Advanced SQL Features

#### Joins Used
```sql
-- Product display with category information
SELECT p.*, c.category_name 
FROM products p 
LEFT JOIN categories c ON p.category_id = c.category_id

-- Cart items with product details
SELECT c.*, p.product_name, p.price 
FROM cart c 
INNER JOIN products p ON c.product_id = p.product_id
```

#### Subqueries
```sql
-- User statistics with subqueries
SELECT u.*,
    (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.user_id) as total_orders,
    (SELECT SUM(o.total_amount) FROM orders o WHERE o.user_id = u.user_id) as total_spent
FROM users u
```

#### Triggers
1. **update_last_login** - Updates user's last login time when session is created
2. **update_stock_after_order** - Automatically reduces product stock after order
3. **log_search_history** - Maintains search history and cleans old entries

## Installation

### Prerequisites
- Web server (Apache/Nginx)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Modern web browser

### Setup Instructions

1. **Clone/Download the project** to your web server directory

2. **Database Setup**:
   ```sql
   -- Create database
   CREATE DATABASE e_pharmacy;
   
   -- Import the schema
   SOURCE database/schema.sql;
   ```

3. **Configure Database Connection**:
   Edit `config/config.php`:
   ```php
   private $host = 'localhost';
   private $db_name = 'e_pharmacy';
   private $username = 'your_username';
   private $password = 'your_password';
   ```

4. **Set Permissions**:
   Ensure web server has read/write access to the project directory

5. **Access the Website**:
   Open `http://localhost/e-pharmacy/` in your browser

## Demo Credentials

**Username**: john_doe  
**Password**: password123

## File Structure

```
e-pharmacy/
├── config/
│   └── config.php          # Database configuration
├── css/
│   └── style.css           # Main stylesheet
├── js/
│   └── script.js           # JavaScript functionality
├── api/
│   ├── cart.php            # Cart management API
│   └── search_suggestions.php # Search autocomplete
├── database/
│   └── schema.sql          # Database schema and sample data
├── images/                 # Product and site images
├── index.php               # Homepage
├── login.php               # User login
├── register.php            # User registration
├── products.php            # Product catalog
├── search.php              # Search functionality
├── cart.php                # Shopping cart
├── profile.php             # User profile
├── logout.php              # User logout
└── README.md               # This file
```

## Key Features Explained

### 1. Advanced Search
- Full-text search using MySQL MATCH AGAINST
- Search term highlighting in results
- Search history tracking
- Auto-complete suggestions
- Relevance scoring

### 2. Shopping Cart
- AJAX-powered for smooth user experience
- Real-time stock validation
- Quantity controls with stock limits
- Cart persistence across sessions
- Visual feedback for all actions

### 3. User Profile
- Complete profile management
- User statistics using subqueries
- Recent order history
- Search history display
- Account activity tracking

### 4. Database Triggers
- **Stock Management**: Automatically update product stock when orders are placed
- **User Tracking**: Log user login times and activity
- **Data Cleanup**: Maintain search history limits automatically

### 5. Security Features
- Password hashing using PHP's password_hash()
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- Session security with database storage
- CSRF protection ready (tokens can be added)

## Technical Highlights

### Complex SQL Queries
The application demonstrates advanced SQL techniques:
- **Multi-table JOINs** for related data
- **Subqueries** for calculated fields
- **Aggregate functions** for statistics
- **Full-text search** with relevance
- **Conditional logic** in queries

### Modern Web Technologies
- **Responsive Design** with CSS Grid and Flexbox
- **AJAX** for dynamic content updates
- **Progressive Enhancement** for better UX
- **Semantic HTML** for accessibility
- **Modern JavaScript** (ES6+ features)

### Database Design
- **Normalized structure** to 3NF
- **Foreign key constraints** for data integrity
- **Indexes** for performance optimization
- **Triggers** for automated operations
- **Transaction safety** for critical operations

## Browser Compatibility
- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## License
This project is for educational purposes. Feel free to use and modify for learning.

## Support
For questions or issues, please check the code comments or create an issue in the repository.
