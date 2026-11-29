<?php

namespace ICanBoogie\MessageBus\Symfony;

use Acme\MenuService\Application\MessageBus\CreateMenu;
use Acme\MenuService\Application\MessageBus\CreateMenuHandler;
use Acme\MenuService\Application\MessageBus\DeleteMenu;
use Acme\MenuService\Presentation\Security\Voters\IsAdmin;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class MessageBusPassWithAttributesTest extends TestCase
{
    private ContainerBuilder $container;

    protected function setUp(): void
    {
        parent::setUp();

        $this->container = new ContainerBuilder();
    }

    public function test_defined_services_are_autowired(): void
    {
        $this->process();

        $this->assertTrue($this->container->getDefinition(CreateMenuHandler::class)->isAutowired());
        $this->assertTrue($this->container->getDefinition(IsAdmin::class)->isAutowired());
    }

    public function test_existing_definition_is_kept(): void
    {
        $expected = $this->container->register(CreateMenuHandler::class)->setArguments([ 'probe' ]);

        $this->process();

        $actual = $this->container->getDefinition(CreateMenuHandler::class);
        $this->assertSame($expected, $actual);
        $this->assertSame([ 'probe' ], $actual->getArguments());
        $this->assertFalse($actual->isAutowired());
        $this->assertSame(
            [ [ 'message' => CreateMenu::class ] ],
            $actual->getTag(MessageBusPass::DEFAULT_TAG_FOR_HANDLER)
        );
        $this->assertSame(
            [ [ 'permission' => 'is_admin' ], [ 'permission' => 'can_write_menu' ] ],
            $actual->getTag(MessageBusPass::DEFAULT_TAG_FOR_PERMISSION)
        );
    }

    public function test_configured_handler_tags_take_precedence(): void
    {
        $this->container->register(CreateMenuHandler::class)
            ->addTag(MessageBusPass::DEFAULT_TAG_FOR_HANDLER, [ 'message' => DeleteMenu::class ])
            ->addTag(MessageBusPass::DEFAULT_TAG_FOR_PERMISSION, [ 'permission' => 'can_write_menu' ]);

        $this->process();

        $definition = $this->container->getDefinition(CreateMenuHandler::class);
        $this->assertSame(
            [ [ 'message' => DeleteMenu::class ] ],
            $definition->getTag(MessageBusPass::DEFAULT_TAG_FOR_HANDLER)
        );
        // The permissions are those of the configured message, added to the configured ones.
        $this->assertSame(
            [
                [ 'permission' => 'can_write_menu' ],
                [ 'permission' => 'is_admin' ],
                [ 'permission' => 'can_manage_menu' ],
            ],
            $definition->getTag(MessageBusPass::DEFAULT_TAG_FOR_PERMISSION)
        );
    }

    public function test_configured_voter_tag_takes_precedence(): void
    {
        $this->container->register(IsAdmin::class)
            ->addTag(MessageBusPass::DEFAULT_TAG_FOR_VOTER, [ 'permission' => 'configured' ]);

        $this->process();

        $actual = $this->container->getDefinition(IsAdmin::class)->getTag(MessageBusPass::DEFAULT_TAG_FOR_VOTER);

        $this->assertSame([ [ 'permission' => 'configured' ] ], $actual);
    }

    public function test_aliased_definition_is_kept(): void
    {
        $definition = $this->container->register('handler.create_menu', CreateMenuHandler::class);
        $this->container->setAlias(CreateMenuHandler::class, 'handler.create_menu');

        $this->process();

        $this->assertFalse($this->container->hasDefinition(CreateMenuHandler::class));
        $this->assertTrue($definition->hasTag(MessageBusPass::DEFAULT_TAG_FOR_HANDLER));
    }

    public function test_excluded_definition_is_replaced(): void
    {
        $this->container->register(CreateMenuHandler::class)->setAbstract(true)->addTag('container.excluded');

        $this->process();

        $actual = $this->container->findTaggedServiceIds(MessageBusPass::DEFAULT_TAG_FOR_HANDLER);

        $this->assertArrayHasKey(CreateMenuHandler::class, $actual);
    }

    private function process(): void
    {
        new MessageBusPassWithAttributes()->process($this->container);
    }
}
