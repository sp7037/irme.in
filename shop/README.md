# IRME Shop - CMS ED Book Store

Simple shopping cart for selling the CMS ED book. Uses MySQL, PHP, Razorpay, and existing site email config.

## Setup

1. **Run install** (local only): Visit `/shop/install.php` to create tables and seed default product.
2. **Admin**: `/shop/admin/products.php` — password: `irme_shop_2024` (change in code for production)
3. **Manage**: Add/edit product, set price, discount %, image URL. Add coupons (code, % or fixed, min order).

## Flow

- User clicks "Buy Now" → Shop product page → Checkout
- Checkout: Name, Email, Phone | **PIN first** → auto-fills State & City (India Post API) | Street address | Coupon
- Proceed to Pay → Razorpay → Verify → Thank you + Email

## PIN Code API

Uses `api.postalpincode.in` (India Post) — no API key required. Proxied via `/shop/api/pincode.php`.

## Admin Reminders & Dispatch

- **Admin email**: Set `SHOP_ADMIN_EMAIL` in `shop/includes/mail_config.php` (default: info@irme.in)
- **New order**: Admin receives email when order is paid (Razorpay/PhonePe)
- **Reminders**: Every 12 hours until dispatched. Run cron: `php /path/to/shop/cron_admin_reminders.php` every hour, or call `/shop/cron_admin_reminders.php` via web cron
- **Migration**: Run `/shop/migrate-admin-reminders-dispatch.php` once to add reminder columns and dispatch table
- **Dispatch**: Admin must enter courier service, tracking ID, dispatch date before marking dispatched. Optional: remark, courier receipt upload

## Security

- CSRF: Add token for production
- Install: Disabled on non-localhost; delete `install.php` after first run on live
- Admin: Add proper auth (e.g. site admin session)
