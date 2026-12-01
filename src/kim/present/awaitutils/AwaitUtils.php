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

use pocketmine\plugin\Plugin;
use RuntimeException;

/** Holds the plugin whose scheduler and event registration {@see AwaitSleep} and {@see AwaitEvent} use by default */
final class AwaitUtils{
    private static ?Plugin $plugin = null;

    private function __construct(){
    }

    /** Register the default plugin (the last registered plugin wins) */
    public static function register(Plugin $plugin) : void{
        self::$plugin = $plugin;
    }

    /** Forget the default plugin */
    public static function unregister() : void{
        self::$plugin = null;
    }

    /** Check if a default plugin is registered */
    public static function isRegistered() : bool{
        return self::$plugin !== null;
    }

    /** Returns the registered plugin, or null */
    public static function getPlugin() : ?Plugin{
        return self::$plugin;
    }

    /**
     * Returns the given plugin, or the registered one when null
     *
     * @throws RuntimeException when no plugin is given and none is registered
     */
    public static function resolvePlugin(?Plugin $plugin = null) : Plugin{
        return $plugin ?? self::$plugin ?? throw new RuntimeException("AwaitUtils is not registered, call AwaitUtils::register() or pass a plugin");
    }
}
