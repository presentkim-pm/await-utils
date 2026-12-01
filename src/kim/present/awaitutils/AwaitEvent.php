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
use pocketmine\event\Event;
use pocketmine\event\EventPriority;
use pocketmine\event\HandlerListManager;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\RegisteredListener;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginException;
use pocketmine\timings\Timings;
use SOFe\AwaitGenerator\Await;
use Throwable;

final class AwaitEvent{
    private function __construct(){
    }

    /**
     * Waits for the next event of the given class that passes the filter, and returns it.
     *
     * The listener is registered when the generator starts and removed as soon as it finishes or is interrupted
     * (for example by losing {@see AwaitSleep::timeout()}). The generator is resumed inside the event call, so at
     * MONITOR priority (the default) it must not change the event. When the plugin is disabled, its listeners are
     * removed and the generator is never resumed, like {@see AwaitSleep::sleep()}.
     *
     * @param Plugin|null $plugin the plugin that owns the listener, the registered plugin when null
     *
     * @phpstan-template TEvent of Event
     * @phpstan-param class-string<TEvent>         $event
     * @phpstan-param (Closure(TEvent) : bool)|null $filter
     * @phpstan-return Generator<mixed, mixed, mixed, TEvent>
     * @throws PluginException when the plugin is not enabled
     */
    public static function next(
        string $event,
        ?Closure $filter = null,
        ?Plugin $plugin = null,
        int $priority = EventPriority::MONITOR,
        bool $handleCancelled = false
    ) : Generator{
        $plugin = AwaitUtils::resolvePlugin($plugin);
        if(!$plugin->isEnabled()){
            throw new PluginException("Cannot wait for $event, the plugin is not enabled");
        }

        $handlerList = HandlerListManager::global()->getListFor($event);
        /** @phpstan-var RegisteredListener<TEvent>|null $listener */
        $listener = null;
        try{
            return yield from Await::promise(static function(Closure $resolve, Closure $reject) use (
                $event, $filter, $plugin, $priority, $handleCancelled, $handlerList, &$listener
            ) : void{
                $done = false;
                $handler = static function(Event $called) use ($filter, $resolve, $reject, &$done) : void{
                    if($done){
                        return;
                    }
                    /** @phpstan-var TEvent $typed */
                    $typed = $called;
                    try{
                        $matches = $filter === null || $filter($typed);
                    }catch(Throwable $throwable){
                        $done = true;
                        $reject($throwable);
                        return;
                    }
                    if($matches){
                        $done = true;
                        $resolve($called);
                    }
                };
                $timings = Timings::getEventHandlerTimings($event, "await-utils:AwaitEvent", $plugin->getDescription()->getFullName());
                /** @phpstan-var RegisteredListener<TEvent> $listener */
                $listener = new RegisteredListener($handler, $priority, $plugin, $handleCancelled, $timings);
                $handlerList->register($listener);
            });
        }finally{
            if($listener !== null){
                $handlerList->unregister($listener);
            }
        }
    }

    /**
     * Runs the generator and returns its result, or throws {@see PlayerQuitException} when the player leaves first.
     *
     * When the player leaves, the generator is interrupted with {@see \SOFe\AwaitGenerator\RaceLostException}, so it
     * can clean up in a `finally` block.
     *
     * @param Plugin|null $plugin the plugin that owns the quit listener, the registered plugin when null
     *
     * @phpstan-template T
     * @phpstan-param Generator<mixed, mixed, mixed, T> $generator
     * @phpstan-return Generator<mixed, mixed, mixed, T>
     * @throws PlayerQuitException
     */
    public static function untilQuit(Player $player, Generator $generator, ?Plugin $plugin = null) : Generator{
        if(!$player->isConnected()){
            throw new PlayerQuitException("{$player->getName()} is not connected");
        }
        [$which, $result] = yield from Await::safeRace([
            "value" => $generator,
            "quit" => self::next(PlayerQuitEvent::class, static fn(PlayerQuitEvent $event) : bool => $event->getPlayer() === $player, $plugin)
        ]);
        if($which === "quit"){
            throw new PlayerQuitException("{$player->getName()} left");
        }
        /** @phpstan-var T $result */
        return $result;
    }
}
