# Atom

Symfony 7.2 / 8.0 integration bundle for **Proton** CQRS and **Neutron** Event Sourcing on PHP 8.6+.

## Installation

```bash
composer require proton-labs/atom
```

## Setup

Register `Atom\AtomBundle::class => ['all' => true]` in `config/bundles.php`.

## Usage

### Handlers & Projectors

```php
<?php

declare(strict_types=1);

use Proton\Attribute\AsCommandHandler;
use Proton\Command\Command;
use Proton\Event\EventBus;

#[AsCommandHandler]
final readonly class CreateOrderHandler
{
    public function __construct(private EventBus $bus) {}

    public function __invoke(CreateOrder $cmd): void
    {
        $this->bus->publish(new OrderCreated($cmd->id));
    }
}
```

### Rebuild Projections

```bash
php bin/console atom:projections:rebuild
```

## Documentation

- [C4 Architecture](docs/architecture/c4-model.md)
- [ADRs](docs/adr/README.md)
- [Layer Rules](deptrac.yaml)

## Quality Checks

```bash
docker compose run --rm php composer check
```

## License

MIT
