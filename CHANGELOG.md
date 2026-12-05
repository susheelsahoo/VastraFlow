# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project intends to follow [Semantic Versioning](https://semver.org/spec/v2.0.0.html) after its first release.

## [Unreleased]

### Fixed

- Restored the dark desktop admin sidebar background overridden by Bootstrap's responsive offcanvas styles.

### Added

- Secure administrator login/logout with rate limiting, role enforcement, and session regeneration.
- Responsive Bootstrap administration dashboard and navigation shell.
- Interactive `admin:create` command for provisioning administrators without committed credentials.
- Administrator authentication, authorization, output-escaping, throttling, and command feature tests.
- Laravel 13.45 application scaffold with MySQL configuration.
- Composer and npm dependency locks, Vite asset pipeline, and PHPUnit test setup.
- Laravel Boost project guidance and agent configuration.
- Initial project documentation structure.
- Requirements, architecture, database, security, testing, deployment, and status documents.

### Changed

- Confirmed the administration UI on the latest stable Bootstrap release, version 5.3.9.
- Refactored the admin panel into reusable responsive header, sidebar, and content partials with active navigation and flash-message support.
- Reconciled all project documentation with the commercial proposal.
- Expanded delivery scope, exclusions, unresolved assumptions, milestones, team, commercial terms, and support commitments.
- Detailed functional requirements and architecture, database, security, testing, deployment, and status guidance for the agreed two-store system.
- Expanded project status into an ordered, checkable module roadmap with dependencies and definitions of done.

