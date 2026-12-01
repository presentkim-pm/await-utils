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
use pocketmine\plugin\Plugin;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskHandler;
use pocketmine\Server;
use RuntimeException;
use SOFe\AwaitGenerator\Await;

final class AwaitSleep{
    /** Same as {@see AwaitUtils::register()} */
    public static function register(Plugin $plugin) : void{
        AwaitUtils::register($plugin);
    }

    /** Same as {@see AwaitUtils::unregister()} */
    public static function unregister() : void{
        AwaitUtils::unregister();
    }

    /** Same as {@see AwaitUtils::isRegistered()} */
    public static function isRegistered() : bool{
        return AwaitUtils::isRegistered();
    }

    /**
     * Task based fake sleep for a given number of ticks.
     *
     * A value of 0 or less resumes on the next tick. The generator is NOT resumed when the scheduler
     * cancels the task (for example when the registered plugin is disabled), it is simply left suspended.
     * When the sleeping generator is interrupted (for example by losing {@see timeout()}), the task is cancelled.
     *
     * @param Plugin|null $plugin the plugin whose scheduler runs the task, the registered plugin when null
     * @phpstan-return Generator<mixed, mixed, mixed, void>
     */
    public static function sleep(int $ticks, ?Plugin $plugin = null) : Generator{
        $plugin ??= AwaitUtils::getPlugin();
        if($plugin === null){
            throw new RuntimeException("AwaitSleep is not registered");
        }
        $scheduler = $plugin->getScheduler();

        /** @var TaskHandler<ClosureTask>|null $handler */
        $handler = null;
        try{
            yield from Await::promise(static function(Closure $resolve) use ($scheduler, $ticks, &$handler) : void{
                $handler = $scheduler->scheduleDelayedTask(new ClosureTask(static fn() => $resolve()), $ticks);
            });
        }finally{
            if($handler !== null && !$handler->isCancelled()){
                $handler->cancel();
            }
        }
    }

    /**
     * Runs the generator and returns its result, or throws {@see TimeoutException} when it has not finished
     * after the given number of ticks.
     *
     * On timeout the generator is interrupted with {@see \SOFe\AwaitGenerator\RaceLostException}, so it can clean
     * up in a `finally` block.
     *
     * @param Plugin|null $plugin the plugin whose scheduler counts the ticks, the registered plugin when null
     * @phpstan-template T
     * @phpstan-param Generator<mixed, mixed, mixed, T> $generator
     * @phpstan-return Generator<mixed, mixed, mixed, T>
     * @throws TimeoutException
     */
    public static function timeout(Generator $generator, int $ticks, ?Plugin $plugin = null) : Generator{
        [$which, $result] = yield from Await::safeRace([
            "value" => $generator,
            "timeout" => self::sleep($ticks, $plugin)
        ]);
        if($which === "timeout"){
            throw new TimeoutException("Timed out after $ticks ticks");
        }
        /** @phpstan-var T $result */
        return $result;
    }

    /** Converts seconds to server ticks (20 ticks per second), rounded to the nearest tick */
    public static function seconds(float $seconds) : int{
        return (int) round($seconds * Server::TARGET_TICKS_PER_SECOND);
    }
}
