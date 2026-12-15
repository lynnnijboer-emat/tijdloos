# Laravel + Vue Monorepo Template

A team-focused monorepo with a Laravel 13 backend (+ Filament v5 admin panel) and a Vue 3 + TypeScript frontend using Inertia.js v3, powered by DDEV for local development.

## Prerequisites

- [DDEV](https://ddev.readthedocs.io/en/stable/users/install/) (v1.24+)
- [Node.js](https://nodejs.org/) (v22+)
- Docker (Docker Desktop or Colima)

## Quick Start

```bash
git clone <repo-url> && cd laravel-vue-monorepo-template

# Copy environment file
cp .env.example .env

# Configure access to the private Packeton repository (see "Private Packages" below)
cp auth.json.example auth.json  # then edit auth.json with your Packeton credentials

ddev start

# Install PHP dependencies, generate app key and run migrations
ddev composer install
ddev artisan key:generate
ddev artisan migrate

# Install frontend dependencies and build (inside the DDEV container,
# so you don't need Node/PHP on your host)
ddev exec npm install
ddev exec npm run build

# Create a Filament admin user
ddev artisan make:filament-user
```

For local development with hot-reloading, run `ddev exec npm run dev` (or `make dev`) instead of the build step.

Then run `ddev describe` to see your project URLs. By default:
- **Laravel app**: https://laravel-vue-monorepo.ddev.site (port may vary)
- **Filament admin**: `/admin` on the same URL
- **Mailpit** (email testing): https://laravel-vue-monorepo.ddev.site:8026

## Project Structure

```
├── .ddev/                  # DDEV configuration
├── app/                    # Laravel application code
├── database/               # Migrations, seeders, factories
├── resources/
│   ├── js/                 # Vue 3 + TypeScript (Inertia)
│   │   ├── pages/          # Inertia page components
│   │   ├── layouts/        # App, Auth & Settings layouts
│   │   ├── components/     # Shared components (shadcn-vue)
│   │   ├── composables/    # Vue composables
│   │   ├── types/          # TypeScript type definitions
│   │   ├── wayfinder/      # Generated route functions
│   │   ├── app.ts          # Client entry point
│   │   └── ssr.ts          # SSR entry point
│   ├── css/                # Tailwind CSS v4
│   └── views/              # Blade templates
├── routes/
│   └── web.php             # Inertia routes
├── vite.config.ts          # Vite (Laravel + Vue + Tailwind + Wayfinder)
├── tsconfig.json           # TypeScript config
├── eslint.config.js        # ESLint config
├── package.json            # Node dependencies & scripts
├── composer.json           # PHP dependencies
├── boost.json              # Laravel Boost config
└── CLAUDE.md               # AI assistant context (includes Boost guidelines)
```

## Private Packages (Packeton)

This project pulls some Composer packages (e.g. `elektramat/sso-socialite-provider`) from the private Packeton repository at **https://packages.elektramat.tech**. `composer install` will fail with an HTTP 401 until you configure credentials.

Pick one of the two options below.

### Option A — Global (recommended)

Add Packeton to your host-wide Composer auth, so every project you work on picks it up automatically:

```bash
composer global config http-basic.packages.elektramat.tech <username> <token>
```

This writes to `~/.composer/auth.json`. DDEV does **not** read this file by default, so also run:

```bash
mkdir -p ~/.ddev/homeadditions/.composer
cp ~/.composer/auth.json ~/.ddev/homeadditions/.composer/auth.json
ddev restart
```

`~/.ddev/homeadditions/` is DDEV's per-user global overlay — its contents are copied into every DDEV container's home directory, so `ddev composer ...` authenticates without a project-local file.

### Option B — Project-local `auth.json`

If you'd rather keep credentials scoped to this repo (or you don't want to touch your global DDEV config):

```bash
cp auth.json.example auth.json
# edit auth.json, fill in username + token
```

`auth.json` is gitignored. DDEV reads `/var/www/html/auth.json` inside the container, so `ddev composer ...` will authenticate automatically after this.

### Getting credentials

Ask in #dev on Slack, or generate a personal API token in your Packeton profile at https://packages.elektramat.tech.

## Daily Development

| Task | Command |
|------|---------|
| Start environment | `ddev start` |
| Run migrations | `ddev artisan migrate` |
| Start Vite dev server | `ddev exec npm run dev` (of `make dev`) |
| Build frontend | `ddev exec npm run build` |
| Build SSR | `npm run build:ssr` |
| Type check | `npm run types:check` |
| Lint frontend | `npm run lint` |
| Format frontend | `npm run format` |
| Format PHP | `ddev exec vendor/bin/pint --dirty` |
| Run tests | `ddev artisan test --compact` |
| Open DB CLI | `ddev mysql` |
| Create admin user | `ddev artisan make:filament-user` |
