<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## SEPAKAT contract flow

The contract editor uses the existing `contracts.client_id` and `contracts.vendor_id` relationships. Contract documents are browser-printable previews; they do not represent a digital signature or legal review. Payment checkout is enabled only for approved or awaiting-payment contracts and uses Midtrans Snap.

For an isolated local database, first verify `.env` points to that local database (not Supabase), then apply its migrations before using payments:

```powershell
php artisan migrate
php artisan db:seed --class=DemoVendorSeeder
```

The demo seeder is restricted to `local` and `testing`. Do not run migrations or seeders against Supabase unless the target database and changes have been reviewed and explicitly approved. Add `MIDTRANS_SERVER_KEY` to the local `.env` to test checkout against the sandbox; never commit or share the key. Configure Midtrans notifications to call `/payments/midtrans/notification`. A confirmed Midtrans settlement records the contract SHA-256 digest on Sepolia, stores its transaction hash in `sepolia_document_records`, and starts the PDF download on the browser return. The payment result page displays the document hash and Etherscan transaction link. Failed payments show an alert and remain available on the payment result page.

Configure `SEPOLIA_RPC_URL`, `SEPOLIA_PRIVATE_KEY`, and `SEPOLIA_CONTRACT_ADDRESS` in `.env`. The signer must have Sepolia ETH for gas, and the PHP runtime used by the web server must have the GMP extension enabled (`extension=php_gmp.dll` on XAMPP/Windows). The registry submits `recordDocument(bytes32)` and verifies submitted hashes with `verifyDocument(bytes32)`. Run `php artisan migrate` after confirming the database target; this creates `sepolia_document_records` without modifying the existing legacy `blockchain_records` table. The application does not automatically migrate the configured database.

Run the application checks with `php artisan test` and build frontend assets with `npm run build`.

New accounts choose either the `client` or `vendor` role during registration. Sign-in requires the account's stored role; existing `admin` accounts can choose Admin at login. The account pages use the existing `users` fields. Verification uploads keep the existing status at `pending` until an external review process updates it; automatic OSS/KYC checks are not implemented. Profile images, branch records, and server-side notification preferences have no fields in the current schema. Regional and notification preferences are stored in the current browser only.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
