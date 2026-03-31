# Razorpay Webhook Setup (IRME Shop)

## 1. Webhook URL

Use your **full site URL** + path:

- **Live:** `https://irme.in/razorpay/webhook.php`
- **Local (XAMPP):** `http://localhost/irme.in/razorpay/webhook.php`

## 2. Razorpay Dashboard Configuration

1. Log in to [Razorpay Dashboard](https://dashboard.razorpay.com/).
2. Go to **Settings** → **Webhooks** (or **Developers** → **Webhooks**).
3. Click **+ Add New Webhook**.
4. **Webhook URL:** Enter the URL from above (e.g. `https://irme.in/razorpay/webhook.php`).
5. **Secret:** Generate/copy the secret. You will use this in step 3.
6. **Active Events** – subscribe at least:
   - `payment.captured`
   - `payment.failed`
   - `refund.created` (optional; for marking orders as refunded)
   - Any other `refund.*` you need (e.g. `refund.processed`).
7. Save. Razorpay will send a test event; you can check **Admin → Shop → Razorpay Webhooks** to see if it was received.

## 3. Store Webhook Secret on Server

- **Option A (recommended):** In `include/config.php`, set the constant after the existing Razorpay keys:
  ```php
  define('RAZORPAY_WEBHOOK_SECRET', 'your_webhook_secret_here');
  ```
  Or keep it empty in the file and set via environment (see Option B).

- **Option B:** Set environment variable `RAZORPAY_WEBHOOK_SECRET` on the server (e.g. in Apache/nginx or `.env` if you load it). The config uses it when the constant is not defined:
  ```php
  if (!defined('RAZORPAY_WEBHOOK_SECRET')) {
      define('RAZORPAY_WEBHOOK_SECRET', getenv('RAZORPAY_WEBHOOK_SECRET') ?: '');
  }
  ```

**Security:** Do not commit the real secret to version control. Keep it in server config or a local-only config override.

## 4. Database Migration (one-time)

Run once to create the webhook events table and add order columns:

- **Browser (localhost only):** Open  
  `http://localhost/irme.in/shop/migrate-razorpay-webhook.php`
- **Or run the SQL manually:** Execute the statements in  
  `shop/migrate-razorpay-webhook.sql`  
  (If your MySQL does not support `ADD COLUMN IF NOT EXISTS`, use the PHP migration script or add columns only if they are missing.)

After running, you can remove or protect `shop/migrate-razorpay-webhook.php` on production.

## 5. Events Handled

| Event              | Action |
|--------------------|--------|
| `payment.captured` | Find order by `razorpay_order_id`, validate amount (paise), set `status=paid`, `paid_at`, `razorpay_payment_id`, `webhook_verified=1`. Update coupon usage. |
| `payment.failed`   | Set order `status=failed` (only if still `pending`). |
| `refund.*`         | Set order `status=refunded` where `razorpay_payment_id` matches refund’s payment. |

Idempotency is enforced using `x-razorpay-event-id`: each event ID is stored in `razorpay_webhook_events`. If the same event ID is received again, the endpoint returns `200` without reprocessing.

## 6. Admin Debug Page

- **URL:** `/admin/payments/webhooks.php`  
  (e.g. `https://irme.in/admin/payments/webhooks.php`)
- Lists the **last 50** webhook events with event ID, event name, order ID, payment ID, received time, and processed status.
- Ensure you are logged in as admin.

## 7. Logs

Webhook errors (e.g. invalid signature, DB errors) are appended to:

- `logs/razorpay_webhook.log`

Ensure this file is writable by the web server and not publicly accessible (e.g. block `/logs/` in `.htaccess` if needed).

---

## 8. What to Upload / Deploy to Live

Upload or deploy these **files and folders** (leave out migration runner after first run if you prefer):

| Path | Purpose |
|------|--------|
| `include/config.php` | Contains `RAZORPAY_WEBHOOK_SECRET` (set the value on server; do not commit real secret). |
| `razorpay/webhook.php` | Webhook endpoint. |
| `shop/migrate-razorpay-webhook.php` | One-time migration (run once then delete or restrict). |
| `shop/migrate-razorpay-webhook.sql` | Optional; reference SQL for manual migration. |
| `shop/verify-payment.php` | Updated to set `paid_at`. |
| `shop/api/update-order-status.php` | Updated to allow `refunded` status. |
| `admin/payments/webhooks.php` | Admin debug page. |
| `admin/partials/admin_sidebar.php` | Sidebar link to Razorpay Webhooks. |
| `logs/` | Ensure directory exists and is writable; create `razorpay_webhook.log` if needed. |
| `docs/RAZORPAY_WEBHOOK_SETUP.md` | This setup guide. |

**On the server (one-time):**

1. Run migration: open `https://irme.in/shop/migrate-razorpay-webhook.php` (or run the SQL in `migrate-razorpay-webhook.sql`).
2. In Razorpay Dashboard, add webhook URL `https://irme.in/razorpay/webhook.php` and subscribe to `payment.captured`, `payment.failed`, `refund.created` (and any other `refund.*` you need).
3. Set `RAZORPAY_WEBHOOK_SECRET` in `include/config.php` (or via env) to the secret shown in the Dashboard for that webhook.
4. Optionally remove or password-protect `shop/migrate-razorpay-webhook.php` after migration.
