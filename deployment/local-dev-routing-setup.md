# Local Dev Routing Fix — irme.in (XAMPP)

**Date:** 14 June 2026
**Goal:** Stop local requests from 301-redirecting to `https://irme.in`, while keeping production HTTPS/apex canonicalisation intact.

---

## Root cause

`.htaccess` forced HTTPS + apex for **every** non-HTTPS request:

```apache
# BEFORE (lines 66–69)
# Canonical URL: HTTPS + apex host (preserve path and query string, e.g. ?city=…)
RewriteCond %{HTTPS} !=on [OR]
RewriteCond %{HTTP_HOST} ^www\.irme\.in$ [NC]
RewriteRule ^ https://irme.in%{REQUEST_URI} [R=301,L,QSA]
```

Because `http://127.0.0.1/...` is "not HTTPS", the first condition matched and Apache replied
`301 → https://irme.in/irme.in/db_connection_test.php`.

## Fix applied (project `.htaccess`)

The redirect is now scoped to the **production host only**; local hosts are never redirected:

```apache
# AFTER
# Canonical URL: force HTTPS + apex host ONLY for the production domain.
# Local dev hosts (localhost, 127.0.0.1, irme.local) are never redirected.
# 1) www.irme.in (http or https) -> https://irme.in  (apex canonicalisation)
RewriteCond %{HTTP_HOST} ^www\.irme\.in$ [NC]
RewriteRule ^ https://irme.in%{REQUEST_URI} [R=301,L,QSA]
# 2) irme.in over http -> https://irme.in  (force HTTPS on production apex)
RewriteCond %{HTTP_HOST} ^irme\.in$ [NC]
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://irme.in%{REQUEST_URI} [R=301,L,QSA]
```

Production behaviour preserved exactly:
- `http://irme.in/...`  → `https://irme.in/...`  (rule 2)
- `http://www.irme.in/...` → `https://irme.in/...`  (rule 1)
- `https://www.irme.in/...` → `https://irme.in/...`  (rule 1)
- `https://irme.in/...` → served (no redirect)

Local behaviour: `localhost`, `127.0.0.1`, `irme.local` → **no redirect**.

## Fix applied (`include/config.php`)

`irme.local` added to the local-host detection so the vhost uses the **local** DB (not the production DB branch):

```php
// BEFORE
$isLocalHost = in_array($hostNoPort, ['localhost', '127.0.0.1', '::1'], true);
// AFTER
$isLocalHost = in_array($hostNoPort, ['localhost', '127.0.0.1', '::1', 'irme.local'], true);
```

This has **no production effect** (a live request's host is never `irme.local`).

---

## Manual steps you must apply (outside the project folder — I cannot edit these from here)

### 1. Apache virtual host
Add to `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    ServerName irme.local
    DocumentRoot "D:/xampp/htdocs/irme.in"
    <Directory "D:/xampp/htdocs/irme.in">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
```

Ensure `httpd-vhosts.conf` is included by `C:\xampp\apache\conf\httpd.conf`
(the line `Include conf/extra/httpd-vhosts.conf` is uncommented). Then **restart Apache** from the XAMPP control panel.

### 2. Windows hosts file
Edit `C:\Windows\System32\drivers\etc\hosts` (as Administrator) and add:

```text
127.0.0.1 irme.local
```

> If MySQL is on port 3310, no vhost change is needed for the DB — `config.php`'s local branch already tries ports 3310 then 3306.

---

## Tests (run locally after restarting Apache)

```bat
curl -I http://irme.local/db_connection_test.php
curl    http://irme.local/db_connection_test.php
curl -I http://irme.local/
curl -I http://irme.local/contact.php
curl -I http://irme.local/enquiry.php
```

Expected:
- `db_connection_test.php` → **HTTP/1.1 200 OK** + JSON diagnostic, **no** `Location: https://irme.in`.
- `/`, `/contact.php`, `/enquiry.php` → **200** (or normal app status), staying on `irme.local`.

You can also keep using `http://127.0.0.1/irme.in/...` directly — with the `.htaccess` fix it no longer redirects either (note the URL keeps the `/irme.in/` subfolder prefix; the `irme.local` vhost serves the project at the web root without that prefix).

Production was not accessed or modified; only the project `.htaccess` and `include/config.php` were changed, plus this documentation.
