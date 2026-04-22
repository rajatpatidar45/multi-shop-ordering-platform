# Multi Shop Ordering Platform

Laravel 12 application for multi-shop storefront ordering with an admin panel.

## 1. Prerequisites
1. PHP `>= 8.2`
2. Composer `>= 2.x`
3. Node.js `>= 20` and npm
4. A database engine:
- SQLite (default in `.env.example`)
- or MySQL

## 2. Clone and Install
1. Clone the repository.
2. Go into the project folder.
3. Install backend dependencies:
```bash
composer install
```
4. Install frontend dependencies:
```bash
npm install
```

## 3. Environment Configuration
1. Create `.env` from `.env.example`:
```bash
cp .env.example .env
```
If you are on Windows PowerShell:
```powershell
Copy-Item .env.example .env
```
2. Generate app key:
```bash
php artisan key:generate
```
3. Update these important values in `.env`:
```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

ADMIN_DOMAIN=localhost
BASE_DOMAIN=localhost
LOCAL_SHOP_ID=1
```
4. For local development, you can disable external checks until keys are available:
```env
ABSTRACT_EMAIL_ENABLED=false
TURNSTILE_ENABLED=false
```

## 4. Database Setup
### Option A: SQLite (recommended for quick local setup)
1. Ensure these `.env` values:
```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```
2. Create sqlite file:
```powershell
New-Item -ItemType File database\database.sqlite -Force
```

### Option B: MySQL
1. Set `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=multi_shop_ordering_platform
DB_USERNAME=root
DB_PASSWORD=
```
2. Create the database in MySQL before migration.

## 5. Run Migrations
```bash
php artisan migrate
```

## 6. Seed Initial Data
Seed validation messages:
```bash
php artisan db:seed --class=ValidationMessageSeeder
```
Seed sample shops/products:
```bash
php artisan db:seed --class=JumboGiftBasketSeeder
```

After seeding, verify shop IDs:
```bash
php artisan tinker --execute="App\\Models\\Shop::query()->select('id','name','domain_host')->get();"
```
If needed, update `LOCAL_SHOP_ID` in `.env`, then run:
```bash
php artisan optimize:clear
```

## 7. Create Admin User (for login)
Create a super admin user:
```bash
php artisan tinker --execute="App\\Models\\User::updateOrCreate(['email'=>'admin@example.com'],['name'=>'Admin','password'=>'Admin@12345','role'=>'super_admin']);"
```

## 8. Storage Link
```bash
php artisan storage:link
```

## 9. Run the Project
Use one command (recommended):
```bash
composer run dev
```
This starts:
1. Laravel server (`php artisan serve`)
2. Queue listener
3. Laravel logs (pail)
4. Vite dev server

## 10. Access URLs
1. Storefront: `http://localhost:8000/`
2. Admin Login: `http://localhost:8000/login`
3. Admin Dashboard (after login): `http://localhost:8000/admin`

## 11. Build and Test
Run tests:
```bash
php artisan test
```
Or:
```bash
composer test
```
Build frontend assets:
```bash
npm run build
```

## 12. Common Issues
1. `404 Shop not found`
- Set a valid `LOCAL_SHOP_ID` in `.env`.
- Run `php artisan optimize:clear`.

2. Admin routes not opening
- Ensure `ADMIN_DOMAIN=localhost` for local.
- Run `php artisan optimize:clear`.

3. Vite manifest/assets error
- Run `npm run dev` during development, or `npm run build` for production assets.

4. Queue-dependent actions not running
- Keep queue listener running (`composer run dev` handles this).

## 13. Optional Integrations
Enable these only when credentials are ready:
1. Stripe
- Stripe keys are managed from the admin panel, not from `.env`.
- Go to `Admin Panel > Shop > Settings > App Setting > Stripe Settings`.
- Add `Stripe Publishable Key`, `Stripe Secret Key`, and `Stripe Webhook Secret` there.
- `STRIPE_WEBHOOK_SECRET` in `.env` is only a fallback/default.

2. Abstract Email Validation
- Set `ABSTRACT_EMAIL_ENABLED=true`
- Set `ABSTRACT_EMAIL_API_KEY`
