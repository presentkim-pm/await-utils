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
use pocketmine\event\EventPriority;
use pocketmine\event\player\PlayerEntityInteractEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\item\Item;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;

/**
 * Waits for a player's next click on a block or an entity, built on {@see AwaitEvent::next()}.
 *
 * Combine with {@see AwaitSleep::timeout()} for a time limit and {@see AwaitEvent::untilQuit()} to stop when the player
 * leaves. Tool items tagged with {@see tagTool()} let a flow react only to clicks made with that tool.
 */
final class AwaitInteract{
    public const TAG_TOOL = "await-utils:tool";

    private function __construct(){
    }

    /**
     * Returns the player's next block click (left or right) that passes the filter
     *
     * @param string|null $tool   only clicks made with an item tagged with this tool id ({@see tagTool()})
     * @param bool        $cancel cancel the matching click so it does not break or use the block (listens at HIGHEST
     *                            priority), otherwise only watch it at MONITOR priority
     * @param Plugin|null $plugin the plugin that owns the listener, the registered plugin when null
     *
     * @phpstan-param (Closure(PlayerInteractEvent) : bool)|null $filter
     * @phpstan-return Generator<mixed, mixed, mixed, PlayerInteractEvent>
     */
    public static function block(
        Player $player,
        ?Closure $filter = null,
        ?string $tool = null,
        bool $cancel = true,
        ?Plugin $plugin = null
    ) : Generator{
        return yield from AwaitEvent::next(
            PlayerInteractEvent::class,
            static function(PlayerInteractEvent $event) use ($player, $filter, $tool, $cancel) : bool{
                if(
                    $event->getPlayer() !== $player
                    || ($tool !== null && !self::isTool($event->getItem(), $tool))
                    || ($filter !== null && !$filter($event))
                ){
                    return false;
                }
                if($cancel){
                    $event->cancel();
                }
                return true;
            },
            $plugin,
            $cancel ? EventPriority::HIGHEST : EventPriority::MONITOR
        );
    }

    /**
     * Returns the player's next right click on an entity that passes the filter
     *
     * @param string|null $tool   only clicks made with an item tagged with this tool id ({@see tagTool()})
     * @param bool        $cancel cancel the matching click (listens at HIGHEST priority), otherwise only watch it
     * @param Plugin|null $plugin the plugin that owns the listener, the registered plugin when null
     *
     * @phpstan-param (Closure(PlayerEntityInteractEvent) : bool)|null $filter
     * @phpstan-return Generator<mixed, mixed, mixed, PlayerEntityInteractEvent>
     */
    public static function entity(
        Player $player,
        ?Closure $filter = null,
        ?string $tool = null,
        bool $cancel = true,
        ?Plugin $plugin = null
    ) : Generator{
        return yield from AwaitEvent::next(
            PlayerEntityInteractEvent::class,
            static function(PlayerEntityInteractEvent $event) use ($player, $filter, $tool, $cancel) : bool{
                if(
                    $event->getPlayer() !== $player
                    || ($tool !== null && !self::isTool($player->getInventory()->getItemInHand(), $tool))
                    || ($filter !== null && !$filter($event))
                ){
                    return false;
                }
                if($cancel){
                    $event->cancel();
                }
                return true;
            },
            $plugin,
            $cancel ? EventPriority::HIGHEST : EventPriority::MONITOR
        );
    }

    /** Returns a copy of the item tagged as the given tool */
    public static function tagTool(Item $item, string $toolId) : Item{
        $item = clone $item;
        $nbt = $item->getNamedTag();
        $nbt->setString(self::TAG_TOOL, $toolId);
        $item->setNamedTag($nbt);
        return $item;
    }

    /** Whether the item is tagged as the given tool */
    public static function isTool(Item $item, string $toolId) : bool{
        return $item->getNamedTag()->getString(self::TAG_TOOL, "") === $toolId;
    }
}
