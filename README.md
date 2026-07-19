# 🌿 Online Nursery and Gardening Management System

A complete web-based nursery management system with **Expert Consultation**, built with PHP 8, MySQL (PDO) and Bootstrap 5. Designed to run on XAMPP.

## Features

### Customer Module
- Register / Login
- Browse and search plants, seeds, herbs and tools (with category filter)
- Product detail pages with plant care guides
- Shopping cart (add, update quantity, remove)
- Checkout with Cash on Delivery
- Order history and order tracking (Pending → Processing → Shipped → Delivered)
- Ask gardening questions to experts and read answers

### Admin Module
- Dashboard with live statistics and low-stock alerts
- Product management (add / edit / remove, stock and price control)
- Order management (status updates with automatic stock restore on cancellation)
- User management (change roles, delete users)
- Reports: sales summary, monthly sales, orders by status, top-selling products, inventory value — printable

### Gardening Expert Module
- Expert dashboard with pending question queue
- Answer customer questions
- Write, edit and delete gardening articles / seasonal guides / plant care guides

## Installation (XAMPP)

1. Clone this repository into your XAMPP `htdocs` folder:
   ```bash
   git clone https://github.com/<your-username>/<your-repo>.git nursery
   ```
   (or download the ZIP and extract it into `htdocs` as a folder named `nursery`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/nursery/install.php` in your browser.
   The installer creates the `nursery_db` database, all tables and demo data automatically.
4. Open `http://localhost/nursery/` and enjoy!

> **Note:** database settings live in `config.php` (defaults to host `127.0.0.1`, user `root`, empty password — the standard XAMPP setup). Change these before deploying anywhere public.

## Demo Accounts

| Role     | Email                | Password    |
|----------|----------------------|-------------|
| Admin    | admin@nursery.com    | admin123    |
| Expert   | expert@nursery.com   | expert123   |
| Customer | customer@nursery.com | customer123 |

## Technology Stack

- **Frontend:** HTML5, CSS3, Bootstrap 5, Bootstrap Icons
- **Backend:** PHP 8 (PDO, prepared statements, password hashing)
- **Database:** MySQL / MariaDB
- **Server:** XAMPP (Apache)

## Database Tables

`users`, `products`, `orders`, `order_items`, `questions`, `articles`

## Security Highlights

- All SQL uses prepared statements (SQL-injection safe)
- Passwords hashed with `password_hash()` / `password_verify()`
- All output escaped with `htmlspecialchars()` (XSS safe)
- Role-based access control for admin / expert pages
- Session regeneration on login
