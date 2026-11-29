<?php

namespace ICanBoogie\MessageBus;

use Throwable;

interface RestrictedDispatcher
{
    /**
     * @throws PermissionNotGranted
     *   The permission to dispatch the message is not granted.
     * @throws HandlerNotFound
     *   The handler for the message cannot be found.
     * @throws Throwable
     *   Whatever the handler throws is passed on.
     */
    public function dispatch(object $message, Context $context): mixed;
}
