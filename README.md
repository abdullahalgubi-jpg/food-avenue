# Food Avenue

Food Avenue is a Laravel 12 food ordering project. Visitors browse and filter available meals. Customers use a session cart to place Cash on Delivery orders and track their own order history. Administrators manage the menu and update order status.

## Local setup

### Run locally with SQLite

Install PHP 8.2 or newer with PDO SQLite enabled and Composer 2. Run these PowerShell commands from the Food Avenue project directory:

```powershell
composer install

if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
if (-not (Test-Path database/database.sqlite)) {
    New-Item -ItemType File database/database.sqlite | Out-Null
}

php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Open [Food Avenue locally](http://127.0.0.1:8000). Keep `APP_URL=http://127.0.0.1:8000` and `SESSION_SECURE_COOKIE=false` for this HTTP address. The key-generation step is for first setup. Keep the same key for later starts. If `.env` already exists with an empty `APP_KEY`, generate the key once before serving the app.

For local meal uploads, run `php artisan storage:link` once with a terminal that has permission to create a link. The bundled demo photos load from `public/images/demo-meals/`.

### Optional demo data and accounts

To load the menu, set `SEED_DEMO_MENU=true` in your local `.env` and run:

```powershell
php artisan db:seed --class=DemoMenuSeeder
```

To create demo accounts, set `SEED_DEMO_USERS=true` and provide distinct email addresses and strong passwords of 12–72 bytes through `DEMO_ADMIN_EMAIL`, `DEMO_ADMIN_PASSWORD`, `DEMO_CUSTOMER_EMAIL`, and `DEMO_CUSTOMER_PASSWORD`. Then run:

```powershell
php artisan db:seed --class=DemoUsersSeeder
```

Keep the values in your local `.env` or Render's environment settings. Leave the demo flags false when you do not need demo records. The seeder preserves each existing account's password and role. It rejects a configured email that belongs to the wrong role. A newly seeded demo customer gets sample delivery details. For an existing account, fill in any missing delivery details in `/profile` before checkout.

## Student 4 — Session cart and checkout

`CartController` adds, updates, and removes meal quantities in the customer's Laravel session. The cart stores meal IDs and quantities. `CheckoutController` reads the current prices and availability from the database, saves the order and its items in one transaction, and clears the cart after a successful save. The order starts as `Pending` and uses Cash on Delivery. The saved item name and unit price preserve the order history if a meal changes later.

Sign in as a customer, save your delivery details in `/profile`, and add meals from their detail pages. In `/cart`, change a quantity, remove a meal, and submit the order. Compare the saved total with the menu prices and confirm the cart is empty after checkout.

**شرح الطالب 4.** يبدأ الطلب من `CartController`. تحفظ Session رقم الوجبة والكمية. يساعد `Cart.php` في التحقق من دور العميل والكمية وفي تحويل الريالات إلى هللات. عند التأكيد يقرأ `CheckoutController` السعر والتوافر من قاعدة البيانات، ويحفظ `Order` و`OrderItem` داخل معاملة واحدة. تُفرّغ السلة بعد نجاح المعاملة. يُقرأ اسم الوجبة وسعرها في الطلب القديم من البند المحفوظ.

## Student 5 — Order management and verification

`CustomerOrderController` lists orders for the signed-in customer at `/orders`. `AdminOrderController` lists all orders at `/admin/orders` and accepts only `Pending`, `Preparing`, `Completed`, and `Cancelled` as status updates. The home menu filters by meal name and category.

The application uses `users` for accounts, `categories` and `meals` for the menu, `orders` for the customer, delivery details, total, and status, and `order_items` for quantities and the saved meal names and prices. Laravel also creates its framework tables for migrations, sessions, cache, and queues.

**شرح الطالب 5.** يعرض `CustomerOrderController` الطلبات التي يطابق فيها `user_id` رقم العميل الحالي. يستخدم `AdminOrderController` حماية الإدارة الموجودة ويقبل إحدى الحالات الأربع فقط. يبحث استعلام الرئيسية عن الوجبات المتاحة بالاسم والتصنيف. تضيف Seeders القائمة وحسابَي العرض عند التفعيل، ويجهّز Docker الخادم والجداول قبل استقبال الطلبات.

### Verify the app

- Open `/profile` while signed out and check that the app redirects to login.
- Register a customer, then check profile access and logout. Try a wrong password, then log in with the correct one.
- As the customer, open `/admin/dashboard` and confirm access is denied. With an admin account, confirm the dashboard and catalog controls open.
- Check the search and category filters, then create, edit, and delete a temporary meal and category as an administrator.
- Place an order as one customer and sign in as a second customer to confirm the order is private. Update its status as an administrator and confirm the first customer can see the new status.
- In a local HTTP test, verify a state-changing request with a missing or invalid CSRF token returns 419. Submit the original form with its valid token to check the normal path.

## Student 5 — Docker, MySQL, and Render

### Build the Docker image

```powershell
docker build -t food-avenue .
docker run --rm food-avenue php artisan key:generate --show
```

Keep the generated value in a secret setting as `APP_KEY`, including its `base64:` prefix. Generate a different key for a new environment. The container uses PHP 8.3 and Apache, serves Laravel from `public/`, and listens on `PORT` (default `10000`). Startup requires an application key, runs outstanding migrations, and runs each demo seeder only when its flag is `true`.

For a local container with a reachable MySQL database, create an ignored `.env.docker` containing the MySQL variables below, plus `APP_ENV=local`, `APP_URL=http://localhost:8080`, `SESSION_SECURE_COOKIE=false`, and your generated `APP_KEY`. If MySQL runs directly on the Docker Desktop host, use `DB_HOST=host.docker.internal`. Run:

```powershell
docker run --rm --name food-avenue --env-file .env.docker -p 127.0.0.1:8080:10000 food-avenue
```

Open [the local Docker instance](http://localhost:8080). Docker disables meal image uploads by default. If you need to test uploads locally, mount persistent storage at `/var/www/html/storage/app/public` and set `MEAL_UPLOADS_ENABLED=true`. The demo photos in `public/images/demo-meals/` ship with every image.

### Prepare a new MySQL database

Use a dedicated MySQL database and a user authorized to run the application's migrations. For a free Render web service, arrange a reachable MySQL instance separately. Render's private MySQL service requires a paid plan. The app and its bundled images can be deployed without purchasing storage. [Render MySQL guide](https://render.com/docs/deploy-mysql) · [Render Free service limits](https://render.com/docs/free#other-limitations)

Two setup paths are available for a new database. Start with an empty database and let container startup run the migrations and the requested demo seeders, or import `database/food_avenue_mysql.sql` into a new MySQL database first. To import the export, choose **Server Import → Import from Self-Contained File** in MySQL Workbench, or run the following in the MySQL client:

```sql
USE food_avenue;
SOURCE database/food_avenue_mysql.sql;
```

Use the name of your own database and the export's actual file path. Use the export on a new database. Set the demo-user values through environment variables when you need demo accounts.

### Prepare a GitHub repository manually

Create an empty GitHub repository for this project. From the clean Food Avenue directory, initialize Git, inspect the staged files, then commit and push when you are ready. Stage only the Food Avenue project folder.

```powershell
git init -b main
git add .
git diff --cached --name-only
git commit -m "Prepare Food Avenue for deployment"
git remote add origin https://github.com/YOUR_ACCOUNT/food-avenue.git
git push -u origin main
```

Review the staged file list before committing. Your private `.env` files, SQLite databases, uploaded customer files, runtime logs, `vendor/`, and `node_modules/` should stay out. Keep `.env.example`, `composer.lock`, the Docker files, the public demo images, and the sanitized submission SQL export in the repository.

### Configure Render

When ready to deploy, create a **Web Service** from the Food Avenue repository, choose **Docker** as the runtime, and use its `Dockerfile`. Set the health check path to `/up`. Provide the actual HTTPS service URL as `APP_URL`. If your repo contains multiple projects, set the Render root directory to the Food Avenue directory. [Render Docker setup](https://render.com/docs/docker) · [Render health checks](https://render.com/docs/health-checks)

| Variable | Value or purpose |
| --- | --- |
| `APP_NAME` | `Food Avenue` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Your stable Laravel key, including `base64:` |
| `APP_URL` | The service's HTTPS URL |
| `PORT` | `10000` by default |
| `LOG_CHANNEL` | `stderr` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | Your MySQL hostname without a URL scheme |
| `DB_PORT` | Your provider's MySQL port, usually `3306` |
| `DB_DATABASE` | Your Food Avenue database name |
| `DB_USERNAME` | Your application's MySQL user |
| `DB_PASSWORD` | The MySQL user's password |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `MEAL_UPLOADS_ENABLED` | `false` on Render Free |
| `SEED_DEMO_MENU` | `true` if you want the bundled demo menu on startup |
| `SEED_DEMO_USERS` | `true` only when you want the demo accounts |
| `DEMO_ADMIN_EMAIL`, `DEMO_ADMIN_PASSWORD` | Private values if demo-user seeding is enabled |
| `DEMO_CUSTOMER_EMAIL`, `DEMO_CUSTOMER_PASSWORD` | Private values if demo-user seeding is enabled |

Use the database provider's TLS requirements. MySQL CA configuration is available through `MYSQL_ATTR_SSL_CA` when the provider requires a CA file. Laravel reads `DB_URL` if you set it. Leave it unset when using the individual settings above. SQLite is supported for local development and is blocked by Docker startup in production. [Render MySQL guide](https://render.com/docs/deploy-mysql)

**Optional PostgreSQL.** Use this option only if the instructor approves it. Set `DB_CONNECTION=pgsql`, use the provider's PostgreSQL hostname, database, username and password, set `DB_PORT` (usually `5432`), and configure `DB_SSLMODE` as the provider requires. Use Laravel migrations with a new PostgreSQL database. The provided SQL export targets MySQL. Free Render PostgreSQL expires after 30 days. [Render database limits](https://render.com/docs/free#free-postgres)

**Images on Render Free.** The demo pictures are bundled under `public/images/demo-meals/`, so they remain available after a rebuild. With `MEAL_UPLOADS_ENABLED=false`, fresh file uploads are disabled. Render Free does not preserve new local files or a local SQLite database across restarts, redeploys or idle spin-down. [Render Free filesystem behavior](https://render.com/docs/free#local-files-lost-on-redeploy)

### Verify after setup

1. Request `/up` and open the home page. Confirm the demo pictures appear if you loaded the menu.
2. Repeat the login, authorization, checkout, and order management checks. On Render, confirm links use HTTPS and the session cookie has the Secure flag.
3. Confirm that the menu and a test order still exist after a container restart against the same external database. For a Free Render setup, confirm that the admin meal form hides file upload fields.

### Local verification results

- PHPUnit on PHP 8.2 and in-memory SQLite passed 14 tests and 106 assertions, including checkout rollback and demo-seeder idempotence.
- The Docker image built with PHP 8.3. Real HTTP checks passed on MySQL 8.4 and PostgreSQL 16, with 15 workflow checks on each. They covered registration, login, logout, CSRF, roles, category and meal CRUD, search, cart and totals, checkout, ownership, status, and the saved item snapshot.
- The MySQL test order, status, item snapshot and bundled images remained after restarting MySQL and replacing the application container. Importing the SQL export into another empty MySQL database yielded three categories and six meals, with no users, sessions, orders, or order items.
- Chromium loaded all six bundled photos. The home page fit a 390-pixel viewport without horizontal overflow.
- Render deployment and the Render HTTPS session were not tested. The public deployment needs a reachable MySQL database, or instructor approval to use PostgreSQL.

### File ownership and integration

| Area | New files |
| --- | --- |
| Student 4 | `app/Http/Controllers/CartController.php`, `app/Http/Controllers/CheckoutController.php`, `app/Support/Cart.php`, `app/Models/Order.php`, `app/Models/OrderItem.php`, `database/migrations/2026_12_04_000001_create_orders_table.php`, `database/migrations/2026_12_04_000002_create_order_items_table.php`, `resources/views/cart/index.blade.php`, `tests/Feature/CheckoutTest.php` |
| Student 5 | `app/Http/Controllers/CustomerOrderController.php`, `app/Http/Controllers/AdminOrderController.php`, `resources/views/orders/index.blade.php`, `resources/views/admin/orders/index.blade.php`, `public/css/ordering.css`, `tests/Feature/OrderManagementTest.php` |
| Student 5 | `config/demo.php`, `database/seeders/DemoMenuSeeder.php`, `database/seeders/DemoUsersSeeder.php`, `database/food_avenue_mysql.sql`, `Dockerfile`, `.dockerignore`, `docker/apache.conf`, `docker/start.sh` |
| Student 5 | Six files in `public/images/demo-meals/` named `beef-burger.webp`, `french-fries.webp`, `garden-salad.webp`, `grilled-chicken.webp`, `iced-tea.webp`, and `orange-juice.webp` |

Shared files updated for navigation and integration are `routes/web.php`, `resources/views/welcome.blade.php`, `resources/views/meal-details.blade.php`, `resources/views/profile/edit.blade.php`, `resources/views/admin/dashboard.blade.php`, and `resources/views/admin/meals/index.blade.php`. Render settings and the upload gate touched `app/Http/Controllers/MealController.php`, `app/Providers/AppServiceProvider.php`, `config/filesystems.php`, `.env.example`, and `.gitignore`. The Laravel starter smoke test in `tests/Feature/ExampleTest.php` now prepares its test database before requesting the menu. This `README.md` records the project setup and ownership.

### Bundled menu photos

The six WebP photos in `public/images/demo-meals/` were created separately with the built-in ImageGen tool. The subjects are grilled chicken with roasted vegetables, a beef burger, French fries, garden salad, orange juice, and iced tea.

Prompt used for each photo, with its dish substituted for `<dish>`:

> Photorealistic restaurant menu photograph for a student restaurant website. One unmistakable subject: <dish>. Centered close food photography on a warm neutral table, simple restaurant presentation, soft natural light, realistic colors, sharp appetizing subject, uncluttered background. Landscape 3:2 composition with room around the subject for a menu-card crop. No hands, no words, no lettering, no logo, no watermark.

