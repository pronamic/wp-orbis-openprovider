# Orbis Openprovider

The Orbis Openprovider plugin can check domains against Orbis subscriptions.

## Features

- **Openprovider page** (Subscriptions → Openprovider): compares the domains in Openprovider with the active Orbis subscriptions of products named like `Domeinnaam`, with the Openprovider status and autorenew setting.
- **DNS records**: shows the Openprovider DNS records, and a zone file export without the SOA and NS records, on `orbis_domain_name` pages in the Orbis theme (`orbis_after_main_content`).
- **Settings**: the Openprovider username and password are entered on the Orbis settings page (`orbis_openprovider_username` and `orbis_openprovider_password` options).

## Capabilities

- `read_orbis_openprovider`: access to the Openprovider page.

## Documentation

- https://doc.openprovider.eu/

## Requirements

- PHP 8.2+
- WordPress 6.7+
- Composer
- Node.js / npm

## Installation

```sh
composer install
npm install
```

## Development

### Local environment (wp-env)

```sh
npx wp-env start
npx wp-env stop
```

The `.wp-env.json` maps the plugin twice into the WordPress environment:

| Mount path | Source | Purpose |
|---|---|---|
| `wp-content/plugins/orbis-openprovider-dev` | `./` | Live development (including dev files) |
| `wp-content/plugins/orbis-openprovider` | `./build/orbis-openprovider/` | Built distribution version |

### Build

```sh
composer run build
```

### Deploy

```sh
composer run deploy
```

Deploys with [Deployer](https://deployer.org/) using `deploy.php`: the plugin is built locally (`composer run build`), uploaded as a new release and symlinked into the plugins directory. The hosts and paths are imported from `$HOME/deployer.php`, override this with the `DEPLOYER_IMPORT` environment variable.

### Translations

```sh
composer run make-pot
```

### Linting & analysis

```sh
composer run phpcs
composer run phpstan
```

## Architecture & Conventions

This plugin follows the [Pronamic WordPress Coding Standards](https://github.com/pronamic/wp-coding-standards) and the [SolveBeam WordPress plugin boilerplate](https://github.com/solvebeam/solvebeam-wordpress-plugin-boilerplate): `declare(strict_types=1);` in every file, a flat `Pronamic\Orbis\Openprovider` namespace in `psr-4/`, `final` classes, fully qualified function calls and first-class callable syntax for hooks.

## Directory Structure

```
orbis-openprovider/
├── orbis-openprovider.php        # Main plugin file (bootstrap)
├── psr-4/
│   ├── Plugin.php                # Singleton entry point
│   ├── Client.php                # Openprovider XML API client
│   ├── AdminController.php       # Settings and Openprovider page
│   └── TemplateController.php    # DNS records on domain name pages
├── admin/
│   └── page-domains.php
├── templates/
│   └── domain-name-dns-records.php
└── languages/
```

## License

GPL-2.0-or-later
