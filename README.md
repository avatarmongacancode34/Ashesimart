## Team & Links

- **Team:** Team 6 — Aluong Leek Alier Leek (`aluong.leek`), Fida Ukwishaka (`fida.ukwishaka`), Kwasi Bekae Ackonor (`kwasi.ackonor`), Shaun Mongameli Sibanda (`shaun.sibanda`), Trevor Tumfo (`trevor.tumfo`)
- **SDGs Addressed:** SDG 1 (No Poverty) & SDG 17 (Partnerships for the Goals)
- **Live Demo (School Server):** `http://169.239.251.102:341/~shaun.sibanda/ashesimart/`
- **GitHub Repository:** `https://github.com/avatarmongacancode34/Ashesimart`
- **Video Demo (YouTube Unlisted):** `http://169.239.251.102:341/~shaun.sibanda/ashesimart/`
- **School Server Database:** Hosted on Shaun M Sibanda's (`shaun.sibanda`) school server MySQL account.

# Ashesimart

A campus marketplace for Ashesi students. Buyers order from student vendors, then contact them on WhatsApp, Instagram or Snapchat to pay and pick up. **There is no in-app payment.**

Built with plain PHP 8 + MySQL (PDO), Bootstrap 5 (CDN) and vanilla JavaScript. No Composer, no npm, no frameworks.

## Setup (XAMPP)

1. Copy the `ashesimart` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, go to **Import**, and import `database.sql`.
4. If your MySQL user or password is not `root` / empty, edit `config/database.php`.
5. Visit `http://localhost/ashesimart/`.

Test accounts (password for all: `Password123`):

| Role   | Email                        |
|--------|------------------------------|
| Admin  | admin@ashesi.edu.gh          |
| Vendor | ama.mensah@ashesi.edu.gh     |
| Vendor | kofi.boateng@ashesi.edu.gh   |
| Buyer  | esi.owusu@ashesi.edu.gh      |

## Folder structure

```
ashesimart/
├── config/database.php      Database class: one shared PDO connection
├── classes/
│   ├── Model.php            Parent class: $db, findById, findAll, countAll, deleteById
│   ├── User.php             register, login, Ashesi email check
│   ├── Shop.php             vendor's shop, approve, contact links
│   ├── Product.php          search, vendor CRUD, cart details, final price
│   └── Order.php            checkout (transaction), order lists, status changes
├── includes/
│   ├── helpers.php          e(), redirect(), formatPrice(), flash messages
│   ├── auth.php             session, login/role checks, CSRF, cart count
│   ├── upload.php           uploadImage(), deleteImage()
│   ├── header.php           <head>, Bootstrap, CSRF meta tag, flash message
│   ├── navbar.php           menu that changes by role
│   └── footer.php           footer, Bootstrap JS, app.js
├── api/
│   ├── search.php           JSON: live search/filter for the storefront
│   └── cart.php             JSON: add / update / remove cart items
├── assets/css/style.css     red-and-white theme
├── assets/js/app.js         AshesimartApp class (fetch + JSON)
├── assets/img/placeholder.svg
├── uploads/                 uploaded images (.htaccess blocks PHP here)
├── index.php                storefront (all users)
├── register.php, login.php, logout.php
├── cart.php, checkout.php, orders.php                  buyer pages
├── vendor_dashboard.php, vendor_shop.php,
│   product_form.php, product_delete.php, vendor_orders.php   vendor pages
├── admin.php                admin dashboard
└── database.sql             tables + seed data
```

## How the files connect

**Every page follows the same pattern:**

```php
require_once 'includes/auth.php';     // session + helpers + security functions
require_once 'classes/Product.php';   // the classes this page needs
requireRole('vendor');                // stop anyone who should not be here
// ... handle POST (requireCsrf(), validate, save, redirect) ...
$pageTitle = '...';
require 'includes/header.php';        // also loads navbar.php
// ... HTML for this page, every value printed with e() ...
require 'includes/footer.php';        // also loads app.js
```

**Classes (OOP inheritance):**

```
Database (config/database.php)  — creates the PDO connection once
   ▲ used by
Model (abstract)  — $db, $table, findById(), findAll(), countAll(), deleteById()
   ▲ extended by
User   Shop   Product   Order    — each sets $table and adds its own methods
```

**Live search (AJAX):**
`index.php` has an empty `#product-grid` → `app.js` calls `fetch('api/search.php?q=...&category=...&sort=...')` → `search.php` calls `Product->search()` → returns JSON → `app.js` builds the product cards (escaping every value).

**Cart (AJAX):**
"Add to cart" button → `app.js` sends `POST api/cart.php` with JSON `{action, product_id, quantity, csrf_token}` → `cart.php` checks the buyer role + CSRF token, checks stock, updates `$_SESSION['cart']` → returns JSON with the new count/totals → `app.js` updates the badge or table.

**Checkout:**
`cart.php` → `checkout.php` (summary) → POST → `Order->createFromCart()` creates **one order per shop** inside a **transaction** (all or nothing), copies each product's name and price into `order_items`, and reduces stock → cart is emptied → `orders.php` shows the orders with the vendor's WhatsApp/Instagram/Snapchat links.

**Order status:**
On `vendor_orders.php` the vendor clicks "Mark as …" → `Order->advanceStatus()` moves it one step: Pending → Accepted → Ready → Completed.

**Admin:**
`admin.php` approves shops (only approved shops appear on the storefront), removes shops, deletes products, and lists users.

## Security checklist (where to find each one)

| Rule | Where |
|------|-------|
| SQL injection: prepared statements everywhere | every method in `classes/` uses `prepare()` + `execute()` |
| ORDER BY cannot use `?`, so it uses a whitelist | `Product::search()` |
| Ashesi email only | `User::isAshesiEmail()`, used in `register.php` |
| Password hashing | `User::register()` (`password_hash`), `User::login()` (`password_verify`) |
| New session ID on login | `logInUser()` in `includes/auth.php` |
| Users cannot sign up as admin | `User::SIGNUP_ROLES` check in `register.php` |
| Role checks | `requireRole()` at the top of every protected page; role check in `api/cart.php` |
| Ownership checks | `... AND vendor_id = ?` / `AND shop_id = ?` in `Shop`, `Product`, `Order` |
| XSS | `e()` (htmlspecialchars) on every printed value; `escapeHtml()` and `textContent` in `app.js` |
| CSRF | `csrfField()` in every POST form + `requireCsrf()`; token sent in the JSON body for `api/cart.php` |
| Image uploads | `includes/upload.php`: 2MB limit, jpg/jpeg/png/webp only, `getimagesize()`, random new name; `uploads/.htaccess` |
| Hidden database errors | `config/database.php` and `checkout.php` log errors instead of showing them |
