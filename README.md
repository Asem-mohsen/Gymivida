# Gymivida

Gym discovery, booking, and gym-management marketing site for Gymivida (`gymivida.pyraven.com`), built with Laravel 12.

Public site languages: **English** (`/en`) and **Arabic** (`/ar`). English is the application and email fallback.

## Feature map

| Feature | Purpose | Location |
| --- | --- | --- |
| Locale routing & middleware | Serve `/en` and `/ar`, set app locale from URL | `routes/web.php`, `app/Http/Middleware/LocaleMiddleware.php`, `app/Support/Localization.php` |
| Email localization | EN/AR transactional mail that survives queues and admin resends | `app/Services/EmailLocaleResolver.php`, `app/Mail/LocalizedMailable.php`, `lang/{en,ar}/mail.php` |
| Contact form | Capture inquiries; notify admin; store initiating locale | `app/Services/ContactUsService.php`, `app/Mail/*`, `resources/views/emails/*` |
| Gym registration | Multi-step owner registration against the gym platform API | `app/Services/GymRegistrationService.php`, `app/Http/Controllers/Registration*` |
| Social sign-up | "Continue with Google/Facebook" on step 1; OAuth runs on the gym platform, this site redeems a single-use code. Off until `SOCIAL_REGISTRATION_ENABLED=true` | `app/Services/SocialRegistrationService.php`, `app/Http/Controllers/SocialRegistrationController.php` |
| Documentation downloads | Locale-aware PDF demos | `app/Services/DocumentationService.php`, `AppLocale` on `documentations` |
| Filament admin | Manage contacts, FAQs, products, docs, sitemap | `app/Filament/` |
| Sitemap | Generate locale-prefixed URLs | `app/Console/Commands/GenerateSitemap.php` |

## Email language rules (summary)

- Action on `/ar` → Arabic user-facing email; action on `/en` → English.  
- Missing/invalid locale → English.  
- Contact locale is stored on `contact_us` so later registration emails stay correct.  

## Stack

Laravel 12, Blade, Filament, MySQL, Laravel localization (`lang/en`, `lang/ar`).

## Tests

`php vendor/bin/phpunit` builds its own in-memory database and refuses to run on any other. No `.env` or MySQL is needed (only an `APP_KEY`).

## Deploying

A push to `main` runs the tests, `composer audit` and the migrations on MySQL, then deploys that commit with `.github/scripts/deploy-remote.sh`: backup, maintenance mode, code, migrations, caches, Horizon restart, sitemap, health check. If a step fails before the migrations, the previous version is put back.

- GitHub secrets: `SSH_KEY`, `SSH_KNOWN_HOSTS` (the server's pinned host key), `PROD_HOST`, `PROD_USER`, `PROD_PATH`.
- The server's `.env` must have `ADMIN_PANEL_EMAILS`. Without it the deploy stops before touching the site.
