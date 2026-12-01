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
 */

declare(strict_types=1);

namespace kim\present\awaitutils;

use Generator;
use pocketmine\plugin\Plugin;

/** Task based fake sleep for a given number of ticks, see {@see AwaitSleep::sleep()} */
function asleep(int $ticks, ?Plugin $plugin = null) : Generator{
    return yield from AwaitSleep::sleep($ticks, $plugin);
}

/**
 * Runs the generator with a time limit, see {@see AwaitSleep::timeout()}
 *
 * @throws TimeoutException
 */
function timeout(Generator $generator, int $ticks, ?Plugin $plugin = null) : Generator{
    return yield from AwaitSleep::timeout($generator, $ticks, $plugin);
}

/** Converts seconds to server ticks, see {@see AwaitSleep::seconds()} */
function seconds(float $seconds) : int{
    return AwaitSleep::seconds($seconds);
}
