# IRME membership module — deployment & operations

This document supports **Phase 5** go-live checks for the standalone membership system (apply, pay, renew, certificates, bulletins, reminders). It does **not** replace shop deployment steps.

## 1. Database — SQL order

Run on the target database (e.g. phpMyAdmin or `mysql` CLI), in order:

1. `membership/sql/install_membership_schema.sql` — core tables (`memberships`, `membership_payments`, `membership_renewals`, logs, `membership_benefits` shell).
2. `membership/sql/phase4_membership_content.sql` — benefits columns, `membership_updates`, `membership_broadcast_batches`, widened `template_key`.
3. `membership/sql/membership_fee_config.sql` — fee amounts editable in **Admin → Membership → Membership fees**.
4. `membership/sql/membership_rights_suspended.sql` — adds `rights_suspended` for **Suspend / Unsuspend** (blocks verify-as-active, certificate, portal, renewal, bulletins & reminders).
5. Optional: `membership/sql/optional_link_shop_orders_fk.sql` — only if you intentionally add the FK to `shop_orders`.

**Permanent delete OTP:** a 6-digit code is emailed to **`s7037444888@gmail.com`** by default (override with env **`MEMBERSHIP_DELETE_OTP_EMAIL`**). Requires working shop SMTP (`shop/includes/mail_config.php`).

If `phase4` `ALTER membership_benefits` fails (duplicate column), add only missing columns manually.

## 2. Secrets & environment (production)

| Purpose | Environment variable | Notes |
|--------|------------------------|--------|
| Resume payment links | `MEMBERSHIP_RESUME_SECRET` | **Set on production** (long random string). Until set, the admin dashboard warns you; resume links use a default signing key from code. |
| Web/cron reminder tool | `MEMBERSHIP_CRON_SECRET` | Optional. If set, `membership/tools/send-renewal-reminders.php` can be hit over HTTPS with `?key=...`. If empty, web access returns 403 (CLI still works) — dashboard shows an informational warning. |
| CLI email links in reminders | `MEMBERSHIP_PUBLIC_SITE_URL` | e.g. `https://irme.in` |
| Path prefix on local mirrors | `MEMBERSHIP_PUBLIC_PATH_PREFIX` | e.g. `/irme.in` when CLI builds links |

### Membership fees (INR)

**Preferred:** **Admin → Membership → Membership fees** (requires `membership_fee_config` table from `membership/sql/membership_fee_config.sql`).

Fallback order: **database** → environment variables → `const` defaults in `membership/includes/membership_constants.php`.

| Env variable (optional) | Meaning |
|-------------------------|---------|
| `MEMBERSHIP_FEE_REGULAR_INR` | Standard new-member fee. |
| `MEMBERSHIP_FEE_BOOK_BUYER_INR` | Book-buyer discounted fee. |
| `MEMBERSHIP_RENEWAL_FEE_INR` | Renewal fee. |

**Razorpay** keys come from the main site `include/config.php` (same as shop) — ensure **live** keys are set for production, not test keys.

### Composer (PDF certificate attachments in emails)

From **`public_html`** (site root, same folder as `composer.json`), run:

`php composer.phar install`  
(if you copied `composer.phar` there), or `composer install` if Composer is global.

That creates **`vendor/`** with **Dompdf**. **Upload the whole `vendor/` directory** if you deploy by FTP and do not run Composer on the server.

Without `vendor/autoload.php`, emails still send but the certificate attaches as **HTML** only. After install, ensure **`membership/uploads/dompdf_work/`** is writable (created automatically; blocked from web by `.htaccess`).

## 3. Writable directories

- `membership/uploads/certificates/` — must be writable by the web server for admin “generate certificate file”. Contains `.htaccess` denying direct HTTP access; files are served only through application logic where applicable.

### PIN lookup (“Service unavailable” on membership apply or shop checkout)

1. **Upload root `.htaccess`** to the live document root (with the rest of the site). It must **not** rewrite away real files; this project’s rules already pass through `/shop/api/pincode.php`.

2. **`include/config.php` — `$isLocal` must be false on live.** It is now derived **only** from `HTTP_HOST` (`localhost` / `127.0.0.1` / `::1`). Previously, some hosts set `SERVER_ADDR` to `127.0.0.1`, which incorrectly forced `/irme.in/shop/...` URLs on `https://irme.in` and broke `fetch()` to the PIN API.

3. **Quick test in the browser:** open `https://yoursite.com/shop/api/pincode.php?pincode=110001`  
   - You should see JSON with `"success":true`.  
   - If you see HTML (404/login page), the URL path is wrong or the file is missing.

4. **SSL on the server:** `shop/api/pincode.php` tries a verified HTTPS request first, then (only on known SSL cURL errors) retries without peer verification, then tries `file_get_contents`. For maximum strictness, place Mozilla’s [`cacert.pem`](https://curl.se/ca/cacert.pem) as `shop/api/cacert.pem` or `include/cacert.pem`.

## 4. Cron jobs (recommended)

| Task | Suggested schedule | How |
|------|-------------------|-----|
| Expiry reminder emails | Daily (e.g. 09:00 server time) | `php /path/to/membership/tools/send-renewal-reminders.php` **or** HTTPS GET with `MEMBERSHIP_CRON_SECRET` (document URL only internally). |
| Stale unpaid cleanup | Weekly (manual review) | Use **Admin → Membership → Stale cleanup**; optional future cron if you add a CLI wrapper. |

**Do not** expose the reminder URL publicly without `MEMBERSHIP_CRON_SECRET`.

## 5. Security notes

- **Admin** membership POST actions use session CSRF (`admin_membership_csrf.php`).
- **Public** apply/renew payment flow uses `membership_csrf.php`; **member portal** gates use `membership_gate_csrf.php` so tokens do not fight payment flows.
- **Membership certificate** is delivered by **email** (and admin **Resend** on the member list); public `certificate.php` / `download-certificate.php` redirect to verify (no public download).
- **Member access** (bulletins) uses membership number + email and a time-limited session; no password vault.
- **Broadcast** sends log per recipient in `membership_notifications_log`; duplicate skip uses `member_update_delivery:{updateId}`.

## 6. Testing checklist (pre-live)

- [ ] New membership — **regular** fee — Razorpay success → success page → verify page → email received.
- [ ] New membership — **discounted** book buyer (valid linked shop order / logic) — correct fee.
- [ ] Invalid discount attempt — should **not** get discounted fee without evidence.
- [ ] **Email** — payment success → applicant receives confirmation with certificate attachment; payment fail → incomplete / renewal notice once per session.
- [ ] **Admin list** — **Email** button resends confirmation for paid, approved members.
- [ ] **Verify** page — no public certificate download; legacy certificate URLs redirect to verify with notice.
- [ ] **Renewal** — lookup → pay → `renew-success.php`.
- [ ] **Reminders** — admin **dry run** then small live test list.
- [ ] **Bulletin** — admin **dry run** then send to tiny audience; check `broadcasts.php` and notification log.
- [ ] **Member access** — login → see updates matching `access_level`.
- [ ] **Verify** page — public fields only, no PII leak.
- [ ] **Admin** — approve / activate / cancel / stale archive / generate cert file.
- [ ] **Shop checkout** — regression: cart and payment still work (membership must not alter shop).

## 7. What stays manual / future

- WhatsApp Business API (only placeholders / `whatsapp_text` on updates).
- Automated stale cancellation cron (admin tool exists; cron optional).
- Full audit timeline UI (Phase 5 adds snapshot + logs on detail).

## 8. Support references

- Membership constants & tuning: `membership/includes/membership_constants.php` (`MEMBERSHIP_STALE_PENDING_DAYS`, reminder day arrays, fees).
- Path safety for uploads: `membership/includes/membership_path_security.php`.

---

*Last updated: Phase 5 hardening.*
