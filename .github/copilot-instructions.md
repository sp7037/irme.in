**Purpose**
- **Context**: This repository is a monolithic PHP website (plain PHP + includes) serving the IRME institute site and an admin panel. Use these notes to understand architecture, patterns, and safe editing practices before making changes.

**Quick Architecture**
- **Entry points**: `index.php` (public site) and files under `admin/` (admin UI). Many pages are assembled via PHP `include()` calls from the `include/` directory (e.g., `include/navigation.php`, `include/footer.php`).
- **Config & secrets**: `include/config.php` holds DB credentials and third-party keys (Razorpay). Treat it as sensitive — do not publish changes containing live credentials.
- **Data layer**: Raw `mysqli_*` queries are used across the admin and setup scripts (e.g., `admin/index.php`, `create_marksheet_table.php`). Expect minimal abstraction and direct SQL string concatenation.

**Developer workflows**
- **Run locally**: This is a PHP/Apache + MySQL app. Easiest on Windows with XAMPP: place the repo in `htdocs`, start Apache and MySQL via the XAMPP Control Panel. Example PowerShell to try when services exist:
  - `Start-Service -Name 'Apache2.4' -ErrorAction SilentlyContinue`
  - `Start-Service -Name 'mysql' -ErrorAction SilentlyContinue`
- **Database**: Schema/migration helpers are present as web scripts (e.g., `create_marksheet_table.php`, `migrate_marksheet_table.php`). Inspect and run these from a browser in a controlled environment. Back up DB before running.
- **Debugging**: Check `error_log` files at the repo root and `admin/error_log`. Many scripts use `@` suppression and `die()` — enabling `error_reporting(E_ALL)` and `display_errors` in `php.ini` or temporarily in `include/config.php` helps while debugging.

**Patterns & conventions (project-specific)**
- **Modular HTML via includes**: Page fragments live in `include/` and are pulled into top-level pages with `include(__DIR__.'/include/fragment.php')` (example: `index.php` loads hero, courses, footer). When editing UI, update both the fragment and any CSS in `/css`.
- **Asset loading**: CSS in `/css`, images in `/images` or `/img`, JS in `/js`. `index.php` uses preloads, a CSP nonce, and lazy-loading classes (`.lazy-section`) — keep ordering and nonce usage consistent when adding inline scripts.
- **No framework routing**: `api.php` is a tiny router that switches on `$_SERVER['REQUEST_URI']`. Expect many ad-hoc endpoints rather than a centralized API layer.
- **Bundled vendors**: Several third-party libraries are checked in (e.g., `admin/vendors/`, `razorpay-php/`, `buy/wp-content/plugins/...`). Avoid editing vendor copies unless fixing a specific bug; prefer upstream updates where possible.

**Security & code-safety notes for agents**
- **Credentials present**: `include/config.php` contains DB user and Razorpay keys — do not expose them in commits or logs. If you need local overrides, create `include/config.local.php` and load it conditionally (document changes in the PR).
- **SQL injection hotspots**: Many places build SQL with string interpolation (example: `admin/index.php` executes `select * from admin where username='".$username."' and password='".$password."'`). Prefer parameterized queries when changing code and add tests when possible.
- **Third-party JS loading**: `index.php` defers third-party scripts (Tawk.to) until user interaction or timeout. Preserve this behavior when integrating other analytics/chat scripts.

**Files to inspect first when working on features/bugs**
- `include/config.php` — DB + keys (first stop for environment changes).
- `index.php` — public page assembly, CSP nonce, lazy loading patterns.
- `admin/index.php` and `admin/dashboard.php` — admin auth and common SQL usage.
- `create_marksheet_table.php`, `migrate_marksheet_table.php` — DB migration helpers; useful for schema work.
- `error_log` and `admin/error_log` — first place to look for runtime issues.

**Testing & CI**
- There is no automated test suite or CI configured for the project root. Vendor packages may include their own tests in their subfolders, but do not assume project-level tests exist.

**PR guidance for agents**
- Keep changes small and focused; show exact file references in PR descriptions.
- When touching DB code, include SQL migration steps (or reference `create_marksheet_table.php`) and list manual verification steps (page to visit, query to run).
- If removing or replacing credentials in `include/config.php`, provide a safe migration: add `.gitignore` entry and an example `include/config.example.php` with placeholders.

**If unclear, inspect**
- Example queries and patterns: open `admin/index.php` and `create_marksheet_table.php` for typical DB/SQL patterns.
- To understand page fragments: open `include/navigation.php`, `include/footer.php`, and `include/hero.php` referenced from `index.php`.

If any section here is unclear or you want the instructions to emphasize other files or workflows, tell me which area and I'll iterate.
