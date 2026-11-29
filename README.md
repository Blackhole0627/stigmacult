# STIGMACULT

Directory of tattoo artists, body piercers and studios in Brazil and Portugal, organised by style, technique and city.

Built with Laravel 13, Filament 5 (admin), Livewire 4, Tailwind CSS 4 and MySQL (SQLite for local work).

## Features

- **Profiles** for tattoo artists, body piercers and studios, with a 4-step signup. One profile can be both tattoo artist and body piercer, listed in both directories with one subscription.
- **Master base**: every style, technique, piercing, service and language comes from an admin-managed taxonomy with stable IDs, hierarchy and translations.
- **Directory search** by place, master base filters and name: OR inside a dimension, AND between dimensions, families include their sub-items. Clean URLs double as SEO landing pages (`/pt-br/tatuadores/brasil/sao-paulo/sao-paulo/fine-line`).
- **Studios** are also found by the specialisation of their confirmed artists, and all criteria of one professional type must be met by the same artist.
- **Portfolio, available projects and studio space** galleries, with moderation from the admin.
- **Artist and studio links**, confirmed by both sides.
- **Billing** with Stripe Checkout: each payment buys a listing period. Plans per country and currency, free periods granted from the admin, renewal reminders by email. Payment never affects search ranking.
- **Markets**: countries, regions and cities can be opened or closed; profiles are public only in open markets.
- **Languages**: pt-BR and pt-PT live, EN, ES, IT and FR prepared, with hreflang and a sitemap.
- **Legal pages** written in the admin, daily backups, installable PWA, branded error pages and emails.

## Local setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed        # creates the first admin from ADMIN_EMAIL / ADMIN_PASSWORD
npm run build
php artisan serve
```

The admin panel is at `/admin`.

### Master base

The taxonomy spreadsheet is not part of this repository. Import it from the admin (Base mestra › Itens › import) or with:

```bash
php artisan stigmacult:import-base path/to/spreadsheet.xlsx
```

## Tests

```bash
php artisan test
```

## Deployment

Server provisioning, nginx, queue worker and the release script are in [docs/deploy](docs/deploy/README.md).
