# CHANGELOG

## v7.0.0

### New Requirements

- PHP 8.4+

### New features

- Added `Context::has()`, to check the availability of an object type.

### Backward Incompatible Changes

- `MessageBusPassWithAttributes` no longer replaces the services that are already defined: they keep
  their definition, the tags are added to it. A configured handler or voter tag takes precedence
  over the attribute.

### Deprecated Features

None

### Other Changes

- `Dispatcher::dispatch()` and `RestrictedDispatcher::dispatch()` declare `@throws Throwable`,
  because they pass on whatever the handler throws. Static analyzers no longer report catching a
  handler exception as dead code.
- Replaced PHP Code Sniffer with PHP-CS-Fixer.
- `MessageBusPassWithAttributes` autowires the handlers and voters it defines.
- `MessageBusPassWithAttributes` does nothing when olvlvl/composer-attribute-collector is not
  installed, instead of failing.
- Tooling updated: PHPUnit 13.4, PHPStan 2.3, CI tests the lowest and the latest dependencies.
- Require `composer/pcre` ^3.2 for development, to avoid the PHP 8.4 deprecations of the older
  versions that `composer/class-map-generator` allows.



## v3.0.0

### New Requirements

None

### New features

- Added `HandlerProviderWithChain`, which allows chaining multiple handler providers. They are
  queried in turn until a handler is found.
- Handlers, Permissions, and Voters can now be defined using PHP 8 attributes instead of YAML. Added
  `MessageBusPassWithAttributes`, and the attributes `Handler`, `Permission`, and `Vote`.

### Backward Incompatible Changes

- `HandlerProvider::getHandlerForMessage()` can now return `null`, undefined handlers are handled in
  one single location now, that is `DispatcherWithHandlerProvider`.
- Dropped `HandlerProviderPass`, `CommandDispatcher`, `CommandHandlerProvider`,
  `CommandHandlerProviderPass`, `QueryDispatcher`, `QueryHandlerProvider`,
  `QueryHandlerProviderPass` in favor of `MessageBusPass`.
- Dropped `ContainerHandlerProvider` in favor of `HandlerProviderWithContainer`.
- Dropped `AssertingDispatcher` in favor of `RestrictedDispatcher`.
- Dropped `SimpleHandlerProvider` in favor of `HandlerProviderWithHandlers`.
- Dropped `SimpleDispatcher` in favor of `DispatcherWithHandlerProvider`.
- Dropped `NotFound` in favor of `HandlerNotFound`.

### Deprecated Features

None

### Other Changes

None



## v2.1.0

### New Requirements

None

### New features

- Add support for permissions and voters.
- Add `MessageBusPass` that takes care of handlers, commands, permissions, and voters. This time
  around the compiler pass generates parameters instead of fulfilled services, offering more
  flexibility in how they are used. Unlike `HandlerProviderPass`, `MessageBusPass` uses the tag
  `message_bus.handler` instead of `message_dispatcher.handler`.
- Add a `services.yaml` sample file, that can be used as is with Symfony's DIC.
- Add `Safe`, a way to identify safe messages.
- Add `DispatcherWithHandlerProvider`, a replacement for `SimpleDispatcher`.
- Add `HandlerProviderWithContainer`, a replacement for `ContainerHandlerProvider`.
- Add `HandlerProviderWithHandlers`, a replacement for `SimpleHandlerProvider`.
- Add `HandlerNotFound`, a replacement for `NotFound`.

### Backward Incompatible Changes

None

### Deprecated Features

- Deprecate `HandlerProviderPass`, `CommandDispatcher`, `CommandHandlerProvider`,
  `CommandHandlerProviderPass`, `QueryDispatcher`, `QueryHandlerProvider`,
  `QueryHandlerProviderPass` in favor of `MessageBusPass`.
- Deprecate `AssertingDispatcher` in favor of `RestrictedDispatcher`.
- Deprecate `SimpleDispatcher` in favor of `DispatcherWithHandlerProvider`.
- Deprecate `SimpleHandlerProvider` in favor of `HandlerProviderWithHandlers`.
- Deprecate `ContainerHandlerProvider` in favor of `HandlerProviderWithContainer`.
- Deprecate `NotFound` in favor of `HandlerNotFound`.

### Other Changes

None



## v2.0.0

### New Requirements

- Require [PHP 8.0](https://www.php.net/releases/8.0/en.php)+
- Compatible with [psr/container](https://github.com/php-fig/container) 1.0 and 2.0
- Compatible with [Symfony 6.0](https://symfony.com/releases/6.0)

### New features

None

### Backward Incompatible Changes

None

### Deprecated Features

None

### Other Changes

None



## v1.0.0

The biggest change in this release is the signature of the `HandlerProvider` interface. If you
implemented this interface, you'll have to change `__invoke(object $message)` to
`getHandlerForMessage(object $message): callable`. The change was inspired by [PSR-14][] and its
`ListenerProviderInterface` interface.

The exception `NoHandlerForMessage` was renamed as `NotFound`, if you were catching that exception,
you'll have to update.

Other changes are mostly under the hood and shouldn't be noticed.

### New Requirements

None

### New features

- Added `HandlerProviderPass::DEFAULT_PROVIDER_CLASS`.

### Backward Incompatible Changes

- Changed `HandlerProvider::__invoke(object $message)` to `getHandlerForMessage(object $message): callable`.
- `ContainerHandlerProvider` expects container first, mapping second.
- `ContainerHandlerProvider` not longer extends `SimpleHandlerProvider`.
- Renamed `HandlerProviderPass::DEFAULT_QUERY_PROPERTY` as `DEFAULT_MESSAGE_PROPERTY`.
- Reworked `NoHandlerForMessage` and renamed as `NotFound`.
- Removed `Handler` interface.

### Deprecated Features

None

### Other Changes

- Simplified `CommandHandlerProviderPass` and `QueryHandlerProviderPass`.
- Simplified `SimpleDispatcher`.
- `Exception` extends `Throwable`.



<!--

### New Requirements

None

### New features

None

### Backward Incompatible Changes

None

### Deprecated Features

None

### Other Changes

None

-->
