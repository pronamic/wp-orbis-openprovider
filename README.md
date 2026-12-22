# Orbis Openprovider

The Orbis Openprovider plugin can check domains against Orbis subscriptions.

## Features

- **Openprovider page** (Subscriptions → Openprovider): compares the domains in Openprovider with the active Orbis subscriptions of products named like `Domeinnaam`, with the Openprovider status and autorenew setting.
- **DNS records**: shows the Openprovider DNS records, and a zone file export without the SOA and NS records, on `orbis_domain_name` pages in the Orbis theme (`orbis_after_main_content`).
- **Settings**: the Openprovider username and password are entered on the Orbis settings page (`orbis_openprovider_username` and `orbis_openprovider_password` options).

## Abilities

The plugin registers [WordPress abilities](https://developer.wordpress.org/news/2025/11/introducing-the-wordpress-abilities-api/) in the `orbis-openprovider` category and adds them to the tools of the [Orbis MCP server](https://github.com/pronamic/orbis-mcp-server) (`orbis_mcp_server_tools` filter).

| Ability | Openprovider command | Capability |
|---|---|---|
| `orbis-openprovider/search-domains` | `searchDomainRequest`, compared with the Orbis domain name subscriptions | `read_orbis_openprovider` |
| `orbis-openprovider/get-domain` | `retrieveDomainRequest` | `read_orbis_openprovider` |
| `orbis-openprovider/check-domains` | `checkDomainRequest` | `read_orbis_openprovider` |
| `orbis-openprovider/get-dns-records` | `searchZoneRecordDnsRequest`, with a zone file export | `read_orbis_openprovider` |
| `orbis-openprovider/update-nameservers` | `modifyDomainRequest` (`nameServers` or `nsGroup`) | `edit_orbis_openprovider_nameservers` |
| `orbis-openprovider/update-dns-records` | `modifyZoneDnsRequest` | `edit_orbis_openprovider_dns_records` |
| `orbis-openprovider/update-domain-settings` | `modifyDomainRequest` (`autorenew`, `isLocked`) | `edit_orbis_openprovider_domain_settings` |
| `orbis-openprovider/request-auth-code` | `requestAuthCodeDomainRequest` | `request_orbis_openprovider_auth_codes` |

- `update-dns-records` takes records to `add` and `remove`. Openprovider replaces the complete zone on every change, so the ability reads the current records, applies the changes and sends all records (without the SOA record, with the NS records). The change is refused as a whole when a record to remove does not exist or a record to add already exists.
- The abilities that change something require the `ai` input (AI provider and model), and add a comment with the change to the matching `orbis_domain_name` post, with the same `_orbis_ai_*` comment meta as the Orbis MCP server. When the Orbis domain names plugin or the post is missing, no comment is added; posts are not created.
- `request-auth-code` returns the auth code; the comment only records that it was requested.

## Capabilities

The plugin adds these capabilities to the administrator role once (tracked with the `orbis_openprovider_capabilities_version` option, so it also happens after a deployment without reactivation). Capabilities that are revoked later, for example with a role editor, stay revoked. Grant them to other roles or users with a role editor.

- `read_orbis_openprovider`: access to the Openprovider page and the read abilities.
- `edit_orbis_openprovider_nameservers`: change the nameservers of domains.
- `edit_orbis_openprovider_dns_records`: add and remove DNS records.
- `edit_orbis_openprovider_domain_settings`: change the autorenew setting and transfer lock of domains.
- `request_orbis_openprovider_auth_codes`: request auth (EPP) codes for transfers.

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
│   ├── AbilitiesController.php   # Abilities for the Orbis MCP server
│   ├── AdminController.php       # Settings and Openprovider page
│   ├── AuditTrail.php            # Comments about changes on domain name posts
│   ├── OrbisSubscriptions.php    # Orbis domain name subscriptions
│   ├── TemplateController.php    # DNS records on domain name pages
│   └── ZoneFile.php              # Zone file export
├── admin/
│   └── page-domains.php
├── templates/
│   └── domain-name-dns-records.php
└── languages/
```

## License

GPL-2.0-or-later
