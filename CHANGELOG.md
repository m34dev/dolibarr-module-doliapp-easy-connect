# DoliApp Easy Connect Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-01

### Added
- Connection QR code holding the server address and the user's API key, to scan from DoliApp
- DoliApp tab on user cards with a prerequisites summary and the user's own connection QR code
- API key created automatically when a user without one shows their connection QR code
- Live API connection test, run on demand from the prerequisites page
- API settings checks: IP address restriction, maintenance lock and API compression

### Changed
- Supported Dolibarr versions updated to v18 up to v25, with a warning for newer untested versions
- API login check and activation use API_ENABLE_LOGIN_API on Dolibarr v24 and later
- Server address check uses the Dolibarr address and flags local addresses, private networks and missing HTTPS
- Setup actions changing the configuration now check the security token
- Activate API module and Activate API login buttons show their label instead of a bin icon
- Update check and release links point to the GitHub repository

## [1.0.10] - 2025-09-15

### Changed
- Updated README

## [1.0.9] - 2025-09-13

### Changed
- Updated CI release pipeline
- Updated last version URL

## [1.0.8] - 2025-09-13

### Changed
- Updated CI release pipeline

## [1.0.7] - 2025-09-12

### Changed
- Updated CI release pipeline

## [1.0.6] - 2025-09-12

### Changed
- Fixed CI release pipeline

## [1.0.5] - 2025-09-12

### Changed
- Fixed CI release pipeline

## [1.0.4] - 2025-09-12

### Changed
- Fixed CI pipeline

## [1.0.3] - 2025-09-12

### Changed
- Fixed symlinks

## [1.0.2] - 2025-09-12

### Changed
- Updated CI pipeline

## [1.0.1] - 2025-09-11

### Changed
- Updated CI pipeline

## [1.0.0] - 2025-09-11

Initial version containing DoliApp prerequisites checks
