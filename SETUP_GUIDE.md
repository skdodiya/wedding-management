# Setup Guide

## Requirements

- Laragon with PHP 8.4+, Composer, MySQL 8, Node.js
- Google Chrome or Microsoft Edge for Gujarati invitation rendering

## Project location

`C:\laragon\www\wedding-manager`

## Environment

The app uses:

- `APP_URL=http://wedding-manager.test`
- `DB_DATABASE=wedding_manager`
- `DB_USERNAME=root`
- `DB_PASSWORD=` (Laragon default; do not guess a different password)

## Install

```powershell
cd C:\laragon\www\wedding-manager
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
npm install
npm run build
```

Start Laragon Apache/MySQL. If `wedding-manager.test` does not resolve, add this hosts entry as Administrator:

```
127.0.0.1 wedding-manager.test
```

A vhost file is at `C:\laragon\etc\apache2\sites-enabled\wedding-manager.test.conf` and points to `public`.

## Demo login

After seeding:

- Email: `owner@wedding.test`
- Password: `password`

A viewer account created during local verification:

- Email: `viewer@wedding.test`
- Password: `password`

## Queue

Local `.env` uses `QUEUE_CONNECTION=sync` so invitation generation runs immediately. For queued bulk generation:

```
QUEUE_CONNECTION=database
php artisan queue:work
```

## Tests and build

```
php artisan test
npm run types
npm run build
```

## Mail

Password reset uses `MAIL_MAILER=log`. Reset links are written to `storage/logs/laravel.log` until SMTP is configured.

## WhatsApp

Personal WhatsApp cannot provide reliable delivered/read status. The app records share started separately from sent confirmed. WhatsApp Business API is not required.
