# C4 Architecture Model — Atom

This document describes the architecture of **proton-labs/atom** using the **C4 Model** (Levels 1–3).

---

## Level 1: System Context

```mermaid
flowchart TD
    dev["<b>Symfony Developer</b><br/><i>[Person]</i><br/>Builds CQRS & Event-Sourced apps in Symfony 7.2 / 8.0"]
    app["<b>Symfony Application</b><br/><i>[Software System]</i><br/>Controllers, Command/Query Handlers, Aggregates & Projectors"]
    atom["<b>proton-labs/atom</b><br/><i>[Software System]</i><br/>Symfony Bundle wiring Proton & Neutron into DI and Console"]
    proton["<b>proton-labs/proton</b><br/><i>[Core Dependency]</i><br/>CQRS contracts, Buses, Attributes & Middleware"]
    neutron["<b>proton-labs/neutron</b><br/><i>[Optional Extension]</i><br/>EventStore, Snapshots & ProjectionManager"]

    dev -->|Develops| app
    app -->|Configures & runs| atom
    atom -->|Autoconfigures & boots| proton
    atom -->|Wires projections & CLI| neutron

    classDef person fill:#08427b,stroke:#052e56,color:#ffffff
    classDef system fill:#1168bd,stroke:#0b4884,color:#ffffff
    classDef ext fill:#2b7a78,stroke:#17252a,color:#ffffff

    class dev person
    class app,atom system
    class proton,neutron ext
```

---

## Level 2: Container & Ecosystem Diagram

```mermaid
flowchart TD
    symfony_di["<b>Symfony DI Container & Console</b><br/><i>[Container: Symfony 7.2 / 8.0]</i><br/>Compiles services, injects PSR-3 logger, runs CLI commands"]
    atom_pkg["<b>Atom Symfony Bundle</b><br/><i>[Container: PHP 8.6+]</i><br/>AtomBundle, AtomExtension, RegisterProtonHandlersPass, RebuildProjectionsCommand"]
    proton_pkg["<b>Proton CQRS Core</b><br/><i>[Container: PHP 8.6+]</i><br/>InMemoryCommandBus, InMemoryQueryBus, InMemoryEventBus, AttributeBusRegistrar"]
    neutron_pkg["<b>Neutron Event Store</b><br/><i>[Container: PHP 8.6+]</i><br/>EventStore, ProjectionManager, Projector"]

    symfony_di -->|Boots| atom_pkg
    atom_pkg -->|Registers & wires| proton_pkg
    atom_pkg -->|Conditionally wires| neutron_pkg

    classDef container fill:#438dd5,stroke:#2e6295,color:#ffffff
    class symfony_di,atom_pkg,proton_pkg,neutron_pkg container
```

---

## Level 3: Component Diagram (Internal Layers)

Maps directly to the layers inside `src/` enforced by **`deptrac.yaml`**.

```mermaid
flowchart TD
    subgraph atom_src ["Atom Bundle (src/) — Deptrac Enforced Layers"]
        direction TB

        bundle["<b>Bundle Layer</b><br/><i>[Atom\AtomBundle]</i><br/>Registers compiler pass and boots AttributeBusRegistrar"]
        di["<b>DependencyInjection Layer</b><br/><i>[Atom\DependencyInjection\*]</i><br/>Configuration, AtomExtension, RegisterProtonHandlersPass"]
        cmd["<b>Console Command Layer</b><br/><i>[Atom\Command\*]</i><br/>RebuildProjectionsCommand (atom:projections:rebuild)"]

        bundle -->|Registers & boots| di
        di -->|Wires conditionally| cmd
    end

    classDef component fill:#85bbf0,stroke:#5d82a8,color:#000000
    class bundle,di,cmd component
```
