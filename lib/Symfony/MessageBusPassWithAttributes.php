<?php

namespace ICanBoogie\MessageBus\Symfony;

use ICanBoogie\MessageBus\Attribute;
use LogicException;
use olvlvl\ComposerAttributeCollector\Attributes;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

use function array_column;
use function assert;
use function class_exists;
use function in_array;

/**
 * Creates handler and voter services according to their attributes.
 *
 * A service that is already defined keeps its definition, the tags are added to it. A configured handler or voter
 * tag takes precedence over the attribute. The permissions of the message are added to the configured ones.
 *
 * This compiler pass is meant to run before {@see MessageBusPass}.
 */
final class MessageBusPassWithAttributes implements CompilerPassInterface
{
    public function __construct(
        private string $tagForHandler = MessageBusPass::DEFAULT_TAG_FOR_HANDLER,
        private string $attributeForMessage = MessageBusPass::DEFAULT_ATTRIBUTE_FOR_MESSAGE,
        private string $tagForPermission = MessageBusPass::DEFAULT_TAG_FOR_PERMISSION,
        private string $attributeForPermission = MessageBusPass::DEFAULT_ATTRIBUTE_FOR_PERMISSION,
        private string $tagForVoter = MessageBusPass::DEFAULT_TAG_FOR_VOTER,
    ) {
    }

    /**
     * @throws ReflectionException
     */
    public function process(ContainerBuilder $container): void
    {
        // olvlvl/composer-attribute-collector is optional.
        if (!class_exists(Attributes::class)) {
            return;
        }

        /**
         * @var array<class-string, string[]> $permissions
         *     Where _key_ is a command and _value_ its associated permissions.
         */
        $permissions = [];

        foreach (Attributes::findTargetClasses(Attribute\Permission::class) as $targetClass) {
            $permissions[$targetClass->name][] = $targetClass->attribute->permission;
        }

        foreach (Attributes::findTargetClasses(Attribute\Handler::class) as $targetClass) {
            $handler = $targetClass->name;
            $definition = self::obtainDefinition($container, $handler);

            if (!$definition->hasTag($this->tagForHandler)) {
                $message = self::resolveMessage($handler);
                $definition->addTag($this->tagForHandler, [ $this->attributeForMessage => $message ]);
            }

            // The configured message may differ from the one of the handler. If it's missing, MessageBusPass fails.
            /** @var string $message */
            // @phpstan-ignore offsetAccess.nonOffsetAccessible
            $message = $definition->getTag($this->tagForHandler)[0][$this->attributeForMessage] ?? '';

            $configured = array_column($definition->getTag($this->tagForPermission), $this->attributeForPermission);

            foreach ($permissions[$message] ?? [] as $permission) {
                if (!in_array($permission, $configured, true)) {
                    $definition->addTag($this->tagForPermission, [ $this->attributeForPermission => $permission ]);
                }
            }
        }

        foreach (Attributes::findTargetClasses(Attribute\Vote::class) as $targetClass) {
            $definition = self::obtainDefinition($container, $targetClass->name);

            if (!$definition->hasTag($this->tagForVoter)) {
                $permission = $targetClass->attribute->permission;
                $definition->addTag($this->tagForVoter, [ $this->attributeForPermission => $permission ]);
            }
        }
    }

    /**
     * Returns the definition of a service, so that its configuration is kept, or registers an autowired one.
     *
     * An excluded definition is replaced, because its tags are ignored.
     *
     * @param class-string $class
     */
    private static function obtainDefinition(ContainerBuilder $container, string $class): Definition
    {
        if ($container->has($class)) {
            $definition = $container->findDefinition($class);

            if (!$definition->hasTag('container.excluded')) {
                return $definition;
            }
        }

        return $container->register($class, $class)->setAutowired(true);
    }

    /**
     * @param class-string $handler
     *
     * @return class-string
     *
     * @throws ReflectionException
     */
    private static function resolveMessage(string $handler): string
    {
        $type = (new ReflectionMethod($handler, '__invoke'))
            ->getParameters()[0]
            ->getType() ?? throw new LogicException("Expected a type for the first argument");

        assert($type instanceof ReflectionNamedType);

        // @phpstan-ignore-next-line
        return $type->getName();
    }
}
