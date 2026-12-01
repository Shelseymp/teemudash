# TeemüDash — CMPS 3420-01 Fall 2026

Food delivery app with discounted surplus listings. PHP + MariaDB on Artemis.

## Setup (once per Artemis account)

1. Clone the repo **inside `~/public_html`** (Apache only serves PHP from there):
   ```bash
   cd ~/public_html
   git clone github:Shelseymp/teemudash.git
   chmod 700 teemudash/.git          # hide git history from the web
   ```
   App URL: `https://artemis.cs.csub.edu/~YOUR_USERNAME/teemudash/`
2. Create `~/teemudash_db.ini` in your **home folder** (NOT in the repo):
   ```ini
   [database]
   host=localhost
   user=YOUR_USERNAME
   password=YOUR_MARIADB_PASSWORD
   name=YOUR_DATABASE
   ```
   Then `chmod 644 ~/teemudash_db.ini` (PHP runs as `www-data` and must read it).
3. If your database still has plain-text passwords, run once:
   `php sql/hash_passwords.php`

## Folder layout

| Folder | Contents |
|---|---|
| `includes/` | `db.php` (connection + query helpers), `auth.php` (login, roles, security), `header.php` / `footer.php` (layout) |
| `customer/`, `employee/`, `driver/` | Pages for each user group |
| `reports/` | Report pages |
| `css/`, `js/` | Shared styling, per-page JavaScript |
| `sql/` | Database scripts and migrations |

## Adding a page (template)

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('customer');          // or 'employee', 'driver'

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        db_call("CALL SomeProcedure(?, ?)", [$a, $b]);
        flash('Saved!');
    } catch (mysqli_sql_exception $e) {
        flash(db_friendly_error($e), 'error');
    }
    redirect('customer/this_page.php');    // Post/Redirect/Get
}

$rows = db_select("SELECT * FROM SomeView WHERE CustomerID = ?", [$user['customer_id']]);

$pageTitle   = 'Page title';
$pageScripts = [];                          // e.g. ['mypage.js'] from js/
require __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h1>Page title</h1>
    <!-- print every value with h() -->
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
```

Add the page to the nav bar in `$NAV` inside `includes/header.php`.

## Helper reference

| Helper | Use |
|---|---|
| `db_select($sql, $params)` | SELECT from tables/views → array of rows |
| `db_execute($sql, $params)` | INSERT/UPDATE/DELETE → rows changed |
| `db_call($sql, $params)` | CALL a procedure → array of result sets |
| `db_friendly_error($e)` | Safe error text (shows our SIGNAL messages) |
| `require_role('employee')` | Blocks other user groups (403) |
| `$user['customer_id']`, `['restaurant_id']`, `['driver_id']` | IDs of the logged-in user |
| `csrf_field()` / `csrf_check()` | Put in every POST form / check at top of POST handling |
| `flash($msg, 'success'\|'error')` | One-time message on the next page |
| `h($text)` | Escape any value before printing it |
| `BASE_URL` | App root URL for links |

**Rules:** always use `?` placeholders (never put variables inside SQL strings),
always print with `h()`, and never commit passwords or `.ini` files.

## Git workflow

- Commit and push from your **personal** account on your own branch.
- The **teemudash** group account only pulls `main` and deploys.
