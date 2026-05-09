# Web Builder
editor login
username:admin
password:admin

Web Builder is a Vvveb CMS based website-builder workspace configured for local Docker development and generated theme editing. It includes the Vvveb application code, bundled themes, plugins, database install scripts, and a generated `foyr-design-studio` theme that is currently selected in `config/sites.php`.

This repository is intended to be shared without local runtime state. Dependencies, database files, cache output, compiled templates, logs, and generated backups are ignored by Git.

## Features

- Vvveb CMS application with admin, REST, GraphQL, install, plugin, and theme modules.
- Docker Compose setup for MySQL, Vvveb/PHP, phpMyAdmin, and a Composer helper container.
- Generated design-studio theme support under `public/themes/`.
- Optional compose override for a sibling website-generator workflow.
- Local development defaults that can be customized through `.env`.

## Requirements

- Docker Desktop or Docker Engine with Docker Compose v2.
- Git.
- Optional: Composer and PHP 7.4+ if you prefer installing PHP dependencies outside Docker.

## Quick Start

Clone the repository and enter the project:

```powershell
git clone https://github.com/BaliBot2/web-builder.git
cd web-builder
```

Create local configuration files:

```powershell
Copy-Item .env.example .env
Copy-Item config\db.example.php config\db.php
```

Install PHP dependencies into `vendor/`:

```powershell
docker compose run --rm composer install --no-interaction --prefer-dist
```

Start the stack:

```powershell
docker compose up -d
```

Open the app:

- Site: http://127.0.0.1:8080/
- Installer: http://127.0.0.1:8080/install/
- Admin: http://127.0.0.1:8080/admin/
- phpMyAdmin: http://127.0.0.1:8081/

Stop the stack:

```powershell
docker compose down
```

## Configuration

Local settings live in `.env` and `config/db.php`. Both files are intentionally ignored by Git because they contain machine-specific runtime settings.

The default Docker database values are:

- Database host: `db`
- Database name: `vvveb`
- Database user: `vvveb`
- Database password: `vvveb`
- Database engine: `mysqli`

These values are for local development only. Change them in `.env` before using the stack on a shared or public machine.

## First Install

If this is a fresh database, go to http://127.0.0.1:8080/install/ and complete the Vvveb installer.

Use these database settings during install:

- Host: `db`
- Database: `vvveb`
- User: `vvveb`
- Password: `vvveb`
- Engine: `mysqli`

After installation, use the admin credentials you created to sign in at http://127.0.0.1:8080/admin/.

## Theme Workflow

Themes are stored in `public/themes/`. The active site theme is configured in `config/sites.php`; this workspace currently points the default site to `foyr-design-studio`.

Useful local URLs:

- Current site: http://127.0.0.1:8080/
- Theme preview: `http://127.0.0.1:8080/?theme=foyr-design-studio`
- Editor: `http://127.0.0.1:8080/admin/index.php?module=editor/editor&theme=foyr-design-studio`

Backup files inside `public/themes/**/backup/` are ignored so editor snapshots do not pollute commits.

Local experiment themes are also ignored by default. Remove the relevant entries from `.gitignore` if you decide to publish one of those generated drafts.

## Optional Generator Integration

The previous local workflow mounted sibling folders from a separate generator project. Those mounts are not enabled by default because they make the repository harder to clone and run.

To enable that workflow locally:

```powershell
Copy-Item docker-compose.generator.example.yaml docker-compose.generator.yaml
docker compose -f docker-compose.yaml -f docker-compose.generator.yaml up -d
```

Edit `docker-compose.generator.yaml` if your `templates` or `generator` folders live somewhere else.

## Project Structure

```text
admin/        Admin controllers, templates, SQL, and components
app/          Front-of-site controllers, templates, validators, and components
config/       Application configuration; local db.php is ignored
docker/       Local PHP container configuration
graphql/      GraphQL endpoint and controllers
install/      Installer controllers, templates, and SQL schemas
plugins/      Vvveb plugins
public/       Web root, static assets, themes, media, and admin assets
rest/         REST endpoint and controllers
storage/      Runtime cache, compiled templates, logs, local DB, and generated models
system/       Core framework and CMS services
```

## Git Hygiene

Do commit:

- Source code in `admin/`, `app/`, `config/`, `graphql/`, `install/`, `plugins/`, `public/`, `rest/`, and `system/`.
- Theme source files under `public/themes/`.
- Documentation and Docker configuration.

Do not commit:

- `.env` or `config/db.php`.
- `vendor/` or `node_modules/`.
- `storage/cache/`, `storage/compiled-templates/`, `storage/logs/`, `storage/sqlite/*.db`, or `storage/model/` generated files.
- `public/page-cache/`, `public/assets-cache/`, `public/image-cache/`, or theme `backup/` snapshots.

## Publishing

This repository is configured for:

```powershell
git remote add origin https://github.com/BaliBot2/web-builder.git
git branch -M main
git push -u origin main
```

If the remote already has commits, pull or merge the remote history before pushing.

## License

This project is based on Vvveb CMS and keeps the upstream AGPL license. See `LICENSE` for details.
