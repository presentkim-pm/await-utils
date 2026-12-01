<?php

/**
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\awaitutils;

use Closure;
use Generator;
use pocketmine\scheduler\AsyncPool;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use SOFe\AwaitGenerator\Await;

/**
 * AsyncTask whose result is awaited with `yield from $task->submit()` instead of being handled in onCompletion().
 *
 * Set the result in {@see AsyncTask::onRun()} with {@see AsyncTask::setResult()} as usual. An exception thrown in
 * onRun() crashes the worker like with any AsyncTask, so report failures through the result instead.
 */
abstract class AwaitAsyncTask extends AsyncTask{
    private const TLS_KEY_RESOLVE = "await-utils.resolve";

    /**
     * Submits the task and returns its result once it completed on the main thread.
     *
     * @param AsyncPool|null $pool the pool to submit to, the server's async pool when null
     * @phpstan-return Generator<mixed, mixed, mixed, mixed>
     */
    final public function submit(?AsyncPool $pool = null) : Generator{
        return yield from Await::promise(function(Closure $resolve) use ($pool) : void{
            $this->storeLocal(self::TLS_KEY_RESOLVE, $resolve);
            ($pool ?? Server::getInstance()->getAsyncPool())->submitTask($this);
        });
    }

    final public function onCompletion() : void{
        /** @phpstan-var Closure(mixed) : void $resolve */
        $resolve = $this->fetchLocal(self::TLS_KEY_RESOLVE);
        $resolve($this->getResult());
    }
}
