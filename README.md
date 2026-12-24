# LINKMETRICS

LINKMETRICS is a Laravel-based SEO publishing marketplace. It includes a Blade public homepage, advertiser/publisher registration, email verification and password recovery, role-protected workspaces, account settings, publisher website submissions, admin approval/rejection, an approved-only publisher directory, checkout/order records, and order-scoped buyer/publisher messaging.

Administrators can create and manage SEO blog posts in the protected admin workspace. Published posts are listed at `/blog`, individual articles have canonical URLs and Article structured data, and `/blog/sitemap.xml` lists published articles.

## Requirements

- PHP 8.5 or newer with `curl`, `dom`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, and `zip`
- Composer
- MySQL 8 or compatible
- Node.js and npm

The frontend uses Blade, Bootstrap 5 CSS, custom CSS, and vanilla JavaScript. No SPA framework or Bootstrap JavaScript is used.

## Local setup with XAMPP

1. Start Apache and MySQL from the XAMPP Control Panel.
2. Create a MySQL database named `linkmetrix` with `utf8mb4` character set and collation (or run the SQL below in phpMyAdmin):

   ```sql
   CREATE DATABASE linkmetrix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. Copy `.env.example` to `.env`. Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` to match your local MySQL account. The example values use XAMPP's common `root` account with no password; do not use those credentials in production.
4. Install dependencies and initialize the app:

   ```powershell
   composer install
   php artisan key:generate
   npm install
   php artisan migrate
   npm run build
   ```

5. Start the Laravel development server:

   ```powershell
   php artisan serve
   ```

   Open `http://127.0.0.1:8000`. Use `npm run dev` in a separate terminal when changing CSS or JavaScript.

Local mail uses Laravel's `log` mailer by default. Verification and reset links are written to `storage/logs/laravel.log`. Configure a trusted SMTP provider in `.env` before enabling real email delivery.

## Roles and access

Public registration permits only `advertiser` and `publisher` roles. Privileged roles are never selectable from registration. A trusted operator grants super administrator access to a verified account through a controlled deployment/maintenance process. Existing `admin` role records remain a backward-compatible full-access alias. Role-specific dashboards require authentication and verified email; suspended accounts are logged out of protected areas.

To grant local super administrator access, create an account normally, verify its email, then run `php artisan app:make-admin your-email@example.com` and confirm the prompt. Sign in at `/login` with that account's own email and password, then open `/admin/dashboard`. There are no built-in administrator credentials; do not add shared default passwords or publish credentials in the repository.

Advertisers can place an order through Stripe Checkout. INR listings also support Razorpay Checkout and the buyer wallet. Payment success is accepted only from provider-side verification/webhooks; successful payments are recorded as escrowed and orders wait for admin approval. Commission is snapshotted at checkout using **Admin → Payment settings**. Razorpay Route transfers can be initiated by an admin only after the setting is enabled and the publisher's bank details and linked account have been reviewed and verified. Transfer state stays pending until Razorpay confirms it in its API response or signed webhook; confirmed failures may be retried, while ambiguous network outcomes are locked against retry to avoid duplicate transfers. Configure `/razorpay/webhook` for `payment.captured`, `payment.failed`, `refund.processed`, `refund.failed`, `transfer.processed`, `transfer.failed`, and `transfer.reversed`. Configure Stripe webhooks for `checkout.session.completed`, `checkout.session.expired`, and `refund.updated`. Full refunds use the original provider and are not recorded as refunded until provider confirmation; wallet-funded portions are returned to the buyer wallet. Stripe and wallet-only purchases do not support publisher marketplace transfers through Razorpay Route and remain unpaid out; use a payout provider/API with platform-funded transfers to automate those cases. Razorpay Route transfers also cannot exceed the Razorpay-captured portion of a wallet-split payment. Sensitive bank, UPI, and provider-linked account values are encrypted at rest; account numbers are masked in admin and publisher dashboards. Order and payout attempts are recorded in payment and history ledgers.

Manual UPI is an additional INR checkout option. Configure the receiving UPI ID and payee under **Admin → Payment settings**. Buyers submit the bank-generated UTR and screenshot; an administrator must verify the actual bank credit before the order activates. Verified payments are allocated in the internal ledger using the order's snapshotted commission and publisher percentages; this does not split or transfer bank funds. Publisher funds stay held until work is submitted, the buyer approves it, and the snapshotted release delay passes. Disputes pause the release. Publishers request withdrawals to a UPI ID, and an administrator records the actual payout UTR after manually paying.

## Marketplace data

Only active websites with `status = approved` and a successful ownership verification appear in public search or on the homepage. An administrator can explicitly override verification when approving a listing; the reason and administrator are recorded in the audit log. Listing approval and technical ownership verification are separate decisions. Publisher listings include category and language choices, accepted categories, manual DA/DR/spam/traffic metrics, publishing requirements, sample article URLs, article-writing availability, general service prices, and independent Grey Niche prices. Listings can be saved as drafts; only enabled Grey Niche prices are shown to buyers and accepted at checkout. Prices use integer cents in the existing website currency convention. Do not seed invented metrics or use sample listings as live inventory.

## Publisher workspace

Verified publishers can edit their business profile, save website listing drafts, preview and submit listings for approval, and edit their own listings; administrators can manage any listing from **Admin → Website reviews**. The listing editor includes the website description, custom category/language values, accepted categories, manual metrics, link and word-count requirements, sponsored status, writing availability, USD prices, six separately enabled Grey Niche prices, sample URLs, and editorial requirements. Disabled Grey Niche prices remain saved for later but are unavailable to customers. The existing ownership verification workflow remains available from the listing edit page: add the displayed `<meta name="yourmarketplace-verification" content="...">` tag to the homepage `<head>` (WordPress, Laravel Blade, and custom HTML are supported), publish the homepage, then select **Verify website**. A successful check displays a **Verified** status and timestamp; a missing tag or mismatched token displays an error, and the publisher can retry after one minute. Listing approval and ownership verification remain separate. Publishers can save bank details and an optional Razorpay linked account in **Profile → Bank details**; account holder names, account numbers, and linked account IDs are encrypted at rest. The **Payments & payouts** workspace shows earnings by currency and payment history, and allows eligible balances to be submitted as admin-reviewed payout requests. Administrators review payments and payout requests at **Admin → Payments & payouts**. Manual payouts are marked paid with their bank transfer reference after the transfer is completed outside LINKMETRICS. Order conversations are available from **Orders & messages** in the publisher workspace and **My orders** in the advertiser workspace; messages are private to the buyer and assigned publisher, support polling, read receipts, in-app notifications, optional email alerts, and private image/PDF/DOC/DOCX attachments.

## Publisher SEO analysis

Publisher website submissions can check a normalized domain and fetch Moz and Ahrefs metrics asynchronously. The editor displays DA, PA, spam score, DR, UR, organic traffic, backlinks, referring domains, organic keywords, top countries, each metric's source, and its fetch time. API values fill empty fields; manually entered values are tracked and preserved on refresh. Duplicate listings are rejected, requests are deduplicated and cached per domain, and failed or unavailable data is never estimated.

Configure credentials in **Admin → SEO provider settings**, where they are encrypted at rest and can be connection-tested, or use the server environment variables `AHREFS_API_KEY` and `MOZ_API_TOKEN` (legacy Moz credentials `MOZ_ACCESS_ID` and `MOZ_SECRET_KEY` are also supported). The keys are never sent to the browser. With `QUEUE_CONNECTION=database`, run a worker such as `php artisan queue:work --tries=2`; requests remain pending until a worker processes them. `SEO_PROVIDER_TIMEOUT` sets request timeouts and `SEO_METRICS_CACHE_MINUTES` sets the successful-result cache duration. After changing environment credentials, clear cached Laravel configuration with `php artisan config:clear` (or rebuild it with `php artisan config:cache`).

## Content writer workflow

Run migrations and seed the starter article categories with `php artisan migrate` and `php artisan db:seed --class=Database\Seeders\ArticleCategorySeeder`. A super administrator can create SEO manager and content writer accounts at `/admin/writers`; Laravel sends the normal email verification notification, and each person signs in through the existing `/login` page. SEO managers create briefs, assign writers, manage keywords and metadata, and approve or request changes. Writers can only edit their assigned draft or changes-requested articles and submit them for review. Only a super administrator (including existing legacy `admin` accounts) can publish an SEO-approved article. The article editor provides visual paragraph, heading, list, quote, image and divider blocks with a sandboxed preview. Content is sanitized on save and render; featured images are stored on Laravel's public disk, so configure `php artisan storage:link` for local image URLs.

## Local demo accounts

To populate a local development database with demo admin, publisher, and seller (advertiser) accounts plus sample listings, set `DEMO_ACCOUNT_PASSWORD` in `.env` to a strong password of at least 12 characters, then run:

```powershell
php artisan db:seed --class=Database\Seeders\DemoDataSeeder
```

All five accounts use the password configured in `DEMO_ACCOUNT_PASSWORD` and have verified email addresses. The current local demo password is `04463DC98F6D6639C1FF5FC991899807D8DA694F`:

| Role | Email | Password |
|---|---|---|
| Super Admin | `demo-admin@linkmetrics.test` | `04463DC98F6D6639C1FF5FC991899807D8DA694F` |
| SEO Manager | `demo-seo-manager@linkmetrics.test` | `04463DC98F6D6639C1FF5FC991899807D8DA694F` |
| Content Writer | `demo-content-writer@linkmetrics.test` | `04463DC98F6D6639C1FF5FC991899807D8DA694F` |
| Publisher | `demo-publisher@linkmetrics.test` | `04463DC98F6D6639C1FF5FC991899807D8DA694F` |
| Seller (Advertiser) | `demo-seller@linkmetrics.test` | `04463DC98F6D6639C1FF5FC991899807D8DA694F` |

Sign in at `/login`. The password column reflects the current local seed data; if you change `DEMO_ACCOUNT_PASSWORD`, reseed the demo data to update the accounts. These credentials are for local development only—do not use them in production or share them publicly. This seeder is restricted to local and testing environments. Its sample websites use reserved `.test` domains, remain pending admin review, and contain no fabricated SEO metrics; they are not exposed as approved public inventory.

## Tests and checks

Tests use an in-memory SQLite database, separate from the configured MySQL database:

```powershell
php artisan test
npm run build
npm audit
```

## Production deployment

### Hostinger shared hosting

The app is ready to deploy, but Hostinger-specific values (database host/name/user, domain, and mail credentials) must come from your hPanel account. Never upload the local `.env` or put production secrets in Git.

1. In hPanel, confirm the hosting plan supports PHP 8.5 or newer and the required PHP extensions (`curl`, `dom`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, and `zip`). Select a MySQL-compatible database and enable HTTPS for the domain.
2. Create a production database and a dedicated database user in hPanel. Grant that user access to the app database and note the exact host, database name, username, and password shown there.
3. Upload the complete Laravel project to a directory outside the web root (for example, `domains/example.com/laravel-app`). The domain's document root must be the project's `public` directory. Never point the domain at the project root.
   - If your plan does not let you set a custom document root, keep the Laravel project outside `public_html`, copy only the contents of its `public` directory into `public_html`, and update `public_html/index.php` paths for `storage/framework/maintenance.php`, `vendor/autoload.php`, and `bootstrap/app.php` to point to the private project directory. Do not copy `.env`, `vendor`, or the rest of the project into `public_html`.
4. Put the production `.env` in the Laravel project root (next to `artisan`), not in `public` or `public_html`. Set at least:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://example.com
   DB_CONNECTION=mysql
   DB_HOST=<host shown in hPanel>
   DB_PORT=3306
   DB_DATABASE=<database name shown in hPanel>
   DB_USERNAME=<database user shown in hPanel>
   DB_PASSWORD=<database password>
   ```

   Use the database port shown in hPanel if it differs. Generate `APP_KEY` once with `php artisan key:generate` and retain it for future deployments; changing it can invalidate sessions and encrypted data. Configure real SMTP credentials before relying on verification or password-reset emails.
5. Build the frontend assets from the project directory (locally or over SSH), then upload the resulting `public/build` directory if you built locally:

   ```sh
   npm ci
   npm run build
   ```

6. Install production PHP dependencies from the project directory. If SSH/Composer is available:

   ```sh
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan db:seed --force
   php artisan storage:link
   php artisan optimize
   ```

   `db:seed` creates the initial website and article categories; it does not create demo accounts. Ensure `storage` and `bootstrap/cache` are writable by PHP. If the `public` directory was copied to `public_html`, make sure its `storage` path serves files from the Laravel project's `storage/app/public` directory; verify this with a test upload.
7. Open the HTTPS domain and test registration, login, email delivery, database-backed sessions, and image uploads. Keep regular database and uploaded-file backups. Do not run the demo-data seeder in production.

The configured queue uses the database driver; queued work needs a worker process. If the hosting plan cannot keep a worker running, configure a supported alternative before relying on queued jobs. For deployment errors, check the Laravel log in `storage/logs` and Hostinger's PHP error log; never enable `APP_DEBUG` on the public site.

Configure a system cron entry to run Laravel's scheduler every minute so approved publisher balances release without a user visiting the site:

```sh
* * * * * cd /path/to/linkmetrics && php artisan schedule:run >> /dev/null 2>&1
```

Financial timestamps are stored in UTC and displayed in the viewer's local timezone.
