# ClickMart — E-Commerce & Inventory Management System

PHP + MySQL (XAMPP). Folder name: `clickmart`

## Setup

1. Copy folder to `C:\xampp\htdocs\clickmart`
2. Start **Apache** + **MySQL** in XAMPP
3. phpMyAdmin → create database **`clickmart_db`**
4. Import **`database.sql`**
5. Open http://localhost/clickmart/

## Demo accounts

| Role | Email | Password | Staff auth code |
|------|-------|----------|-----------------|
| Customer | maya@email.com | customer123 | — |
| Seller | seller@clickmart.com | seller123 | SELL-4921 |
| Warehouse | warehouse@clickmart.com | warehouse123 | WHSE-7730 |
| Customer Service | support@clickmart.com | support123 | CSVC-5518 |
| Finance | finance@clickmart.com | finance123 | FIN-8842 |
| Administrator | admin@clickmart.com | admin123 | ADMIN-9910 |

Register new customers at `register.php`.

## Modules

- Product catalog + search + design/color options
- Shopping cart (login required to order)
- Checkout (Card / GCash / COD)
- Order management (status flow)
- Inventory + non-negative stock + audit trail
- Warehouse shipping
- Returns & Finance refund approval
- Customer complaints
- Promotions
- Sales reports
- User management (Admin)
- Role-separated dashboards
- Admin/Seller product image URL update (homepage photos)

## Notes

- Staff login requires **email + password + authentication code**
- Cancelled orders restore stock; inventory changes write audit records
- Design/color picker remains on product preview; update main product image from Admin → Products
