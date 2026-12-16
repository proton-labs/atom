# 1. Compile-Time Handler Registration and Optional Neutron Integration

Date: 2026-12-16

## Status

Accepted

## Context

Symfony applications rely on dependency injection autowiring and autoconfiguration. Requiring developers to manually wire every CommandHandler, QueryHandler, EventListener, and Projector into `AttributeBusRegistrar` adds repetitive boilerplate. Additionally, not every CQRS application uses Event Sourcing (`proton-labs/neutron`).

## Decision

1. Use Symfony's `registerAttributeForAutoconfiguration()` in `AtomExtension` to tag services annotated with `#[AsCommandHandler]`, `#[AsQueryHandler]`, and `#[AsEventListener]`.
2. Collect tagged service references in `RegisterProtonHandlersPass` at container compile time and register them via `AttributeBusRegistrar` during `AtomBundle::boot()`.
3. Keep `proton-labs/neutron` as an optional dependency: register `ProjectionManager` and `atom:projections:rebuild` only when `Neutron\EventStore\EventStore` is bound in the container.

## Consequences

- **Positive**: Zero-config handler discovery in Symfony projects with full constructor autowiring.
- **Positive**: Clean separation between pure CQRS apps (`proton` + `atom`) and Event-Sourced apps (`proton` + `neutron` + `atom`).
