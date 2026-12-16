<?php

declare(strict_types=1);

namespace Atom\Tests\Functional;

use Atom\AtomBundle;
use Atom\Command\RebuildProjectionsCommand;
use Neutron\EventStore\InMemoryEventStore;
use Neutron\Projection\AbstractProjector;
use Neutron\Projection\ProjectionManager;
use PHPUnit\Framework\TestCase;
use Proton\Attribute\AsCommandHandler;
use Proton\Attribute\AsEventListener;
use Proton\Attribute\AsQueryHandler;
use Proton\Command\Command;
use Proton\Command\CommandBus;
use Proton\Event\DomainEvent;
use Proton\Event\EventBus;
use Proton\Query\Query;
use Proton\Query\QueryBus;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class AtomBundleTest extends TestCase
{
    public function testCompilesContainerAndAutoconfiguresAnnotatedHandlers(): void
    {
        $container = new ContainerBuilder();
        $bundle = new AtomBundle();

        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);
        $extension->load([['logging_middleware' => false]], $container);
        $container->register(\Neutron\EventStore\EventStore::class, InMemoryEventStore::class);

        $container->register(SampleCommandHandler::class)->setAutowired(true)->setAutoconfigured(true);
        $container->register(SampleQueryHandler::class)->setAutowired(true)->setAutoconfigured(true);
        $container->register(SampleProjector::class)->setAutoconfigured(true)->setPublic(true);

        $bundle->build($container);
        $container->compile();

        $bundle->setContainer($container);
        $bundle->boot();

        /** @var CommandBus $commandBus */
        $commandBus = $container->get(CommandBus::class);
        /** @var QueryBus $queryBus */
        $queryBus = $container->get(QueryBus::class);
        /** @var SampleProjector $projector */
        $projector = $container->get(SampleProjector::class);

        $commandBus->dispatch(new CreateGreetingCommand('World'));

        self::assertSame('Hello, World!', $queryBus->ask(new GetGreetingQuery()));
        self::assertSame(['World'], $projector->greeted);
    }

    public function testRebuildProjectionsConsoleCommandReplaysEventsFromStore(): void
    {
        $store = new InMemoryEventStore();
        $store->append('g-1', [new GreetingCreatedEvent('g-1', 'Symfony')]);

        $projector = new SampleProjector();
        $consoleCommand = new RebuildProjectionsCommand(
            new ProjectionManager($store),
            ['sample' => $projector],
        );

        $tester = new CommandTester($consoleCommand);
        $exitCode = $tester->execute([]);

        self::assertSame(0, $exitCode);
        self::assertSame(['Symfony'], $projector->greeted);
    }

    public function testAutoRegistersProjectionManagerAndRebuildCommandWhenNeutronIsPresent(): void
    {
        $container = new ContainerBuilder();
        $bundle = new AtomBundle();
        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);

        $extension->load([['logging_middleware' => false]], $container);
        $container->register(\Neutron\EventStore\EventStore::class, InMemoryEventStore::class);
        $bundle->build($container);
        $container->compile();

        self::assertTrue($container->has(RebuildProjectionsCommand::class));
        self::assertInstanceOf(RebuildProjectionsCommand::class, $container->get(RebuildProjectionsCommand::class));
    }

    public function testCompilesCleanlyWhenNeutronIsInstalledWithoutEventStoreService(): void
    {
        $container = new ContainerBuilder();
        $bundle = new AtomBundle();
        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);

        $extension->load([['logging_middleware' => false]], $container);
        $container->register(SampleProjector::class)->setAutoconfigured(true)->setPublic(true);

        $bundle->build($container);
        $container->compile();

        self::assertFalse($container->has(\Neutron\Projection\ProjectionManager::class));
        self::assertFalse($container->has(RebuildProjectionsCommand::class));
        self::assertFalse($container->getDefinition(SampleProjector::class)->hasTag(\Atom\DependencyInjection\AtomExtension::TAG_PROJECTOR));
    }

    public function testAutoconfiguresMethodLevelHandlersAndListeners(): void
    {
        $container = new ContainerBuilder();
        $bundle = new AtomBundle();
        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);

        $extension->load([['logging_middleware' => false]], $container);
        $container->register(MethodLevelService::class)->setAutowired(true)->setAutoconfigured(true)->setPublic(true);

        $bundle->build($container);
        $container->compile();

        $bundle->setContainer($container);
        $bundle->boot();

        /** @var CommandBus $commandBus */
        $commandBus = $container->get(CommandBus::class);
        /** @var QueryBus $queryBus */
        $queryBus = $container->get(QueryBus::class);
        /** @var MethodLevelService $service */
        $service = $container->get(MethodLevelService::class);

        $commandBus->dispatch(new CreateGreetingCommand('MethodAttribute'));

        self::assertSame(['MethodAttribute'], $service->receivedEvents);
        self::assertSame('Method: MethodAttribute', $queryBus->ask(new GetGreetingQuery()));
    }
}

final readonly class CreateGreetingCommand implements Command
{
    public function __construct(public string $name) {}
}

final readonly class GetGreetingQuery implements Query {}

final readonly class GreetingCreatedEvent extends DomainEvent
{
    public function __construct(string $aggregateId, public string $name)
    {
        parent::__construct($aggregateId);
    }
}

#[AsCommandHandler]
final readonly class SampleCommandHandler
{
    public function __construct(private EventBus $eventBus) {}

    public function __invoke(CreateGreetingCommand $command): void
    {
        $this->eventBus->publish(new GreetingCreatedEvent('g-1', $command->name));
    }
}

#[AsQueryHandler]
final readonly class SampleQueryHandler
{
    public function __construct(private SampleProjector $projector) {}

    public function __invoke(GetGreetingQuery $query): string
    {
        $last = $this->projector->greeted !== [] ? $this->projector->greeted[array_key_last($this->projector->greeted)] : 'Guest';

        return sprintf('Hello, %s!', $last);
    }
}

#[AsEventListener(event: GreetingCreatedEvent::class, method: 'handle')]
final class SampleProjector extends AbstractProjector
{
    /** @var list<string> */
    public array $greeted = [];

    public function reset(): void
    {
        $this->greeted = [];
    }

    protected function applyGreetingCreatedEvent(GreetingCreatedEvent $event): void
    {
        $this->greeted[] = $event->name;
    }
}

final class MethodLevelService
{
    /** @var list<string> */
    public array $receivedEvents = [];

    public function __construct(private readonly EventBus $eventBus) {}

    #[AsCommandHandler]
    public function handleCommand(CreateGreetingCommand $command): void
    {
        $this->eventBus->publish(new GreetingCreatedEvent('m-1', $command->name));
    }

    #[AsQueryHandler]
    public function handleQuery(GetGreetingQuery $query): string
    {
        $last = $this->receivedEvents !== [] ? $this->receivedEvents[array_key_last($this->receivedEvents)] : 'None';

        return sprintf('Method: %s', $last);
    }

    #[AsEventListener]
    public function onGreetingCreated(GreetingCreatedEvent $event): void
    {
        $this->receivedEvents[] = $event->name;
    }
}
