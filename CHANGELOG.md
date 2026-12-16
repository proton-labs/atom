# Changelog

All notable changes to this project will be documented in this file.

## - 2026-12-16

Complete rewrite targeting **PHP 8.6+** and **Symfony 7.2 / 8.0** integrating `proton-labs/proton` and `proton-labs/neutron`.

### Features

- **bundle**: add `AtomBundle` and `AtomExtension` registering `CommandBus`, `QueryBus`, and `EventBus` with optional PSR-3 `LoggingMiddleware`
- **di**: add `RegisterProtonHandlersPass` compiler pass for zero-overhead compile-time registration of `#[AsCommandHandler]`, `#[AsQueryHandler]`, and `#[AsEventListener]`
- **command**: add `atom:projections:rebuild` Symfony console command for rebuilding `proton-labs/neutron` read-model projections

### Tooling & Quality

- Add PHP 8.6 Docker & Docker Compose development environment
- Add PHPStan (`level: max` + `strict-rules`), Deptrac architecture verification, and PHPUnit 12 functional test suite
- Add C4 architecture model diagrams, Architecture Decision Records (ADRs), and automated GitHub Actions CI/Release workflows
