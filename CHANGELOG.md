# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Abilities for the Orbis MCP server: search domains, get a domain, check availability, get DNS records, update nameservers, update DNS records, update autorenew and transfer lock, and request auth codes. Changes are recorded as a comment on the Orbis domain name.
- Capabilities `edit_orbis_openprovider_nameservers`, `edit_orbis_openprovider_dns_records`, `edit_orbis_openprovider_domain_settings` and `request_orbis_openprovider_auth_codes`.
- The administrator role gets all Openprovider capabilities, including `read_orbis_openprovider`, once.

### Changed

- Follow the [SolveBeam WordPress plugin boilerplate](https://github.com/solvebeam/solvebeam-wordpress-plugin-boilerplate): `Pronamic\Orbis\Openprovider` namespace in `psr-4/`, Jetpack autoloader, PHPStan, Rector and wp-env.
- Requires PHP 8.2 and WordPress 6.7, and no longer depends on the `Orbis_Plugin` class of Orbis.
- Text domain changed from `orbis_openprovider` to `orbis-openprovider`.
- Openprovider errors are shown on the domains page and the domain name page instead of causing a fatal error.
- Deployment hosts are imported through `DEPLOYER_IMPORT` instead of being defined in `deploy.php`.

### Fixed

- Updating DNS records failed with Openprovider error 808 "Invalid record type", because the NS records of the zone were sent along. The change is now refused when the zone has other records that cannot be sent, such as the NS records of a delegated subdomain.
- The minimum TTL of DNS records is 600 seconds, the minimum of Openprovider.

### Removed

- Grunt and Travis CI.

## [1.0.0]

### Added

- Initial release.

[unreleased]: https://github.com/pronamic/wp-orbis-openprovider/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/pronamic/wp-orbis-openprovider/releases/tag/v1.0.0
