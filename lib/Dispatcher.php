<?php

namespace ICanBoogie\MessageBus;

use Throwable;

/**
 * A message dispatcher.
 */
interface Dispatcher
{
    /**
     * @param object $message
     *   The message to dispatch.
     *
     * @return mixed
     *   Result type depends on the handler.
     *
     * @throws HandlerNotFound
     *   The handler for the message cannot the found.
     * @throws Throwable
     *   Whatever the handler throws is passed on.
     */
    public function dispatch(object $message);
}
