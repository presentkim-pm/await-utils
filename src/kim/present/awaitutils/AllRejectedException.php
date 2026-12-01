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

use RuntimeException;
use Throwable;

/** Rejection of {@see AwaitablePromise::any()} when every given promise was rejected */
final class AllRejectedException extends RuntimeException{
    /** @param array<array-key, Throwable> $throwables */
    public function __construct(private readonly array $throwables){
        parent::__construct("All " . count($throwables) . " promises were rejected", 0, $throwables === [] ? null : $throwables[array_key_last($throwables)]);
    }

    /**
     * The throwable of each promise, with the keys of the given array
     *
     * @return array<array-key, Throwable>
     */
    public function getThrowables() : array{
        return $this->throwables;
    }
}
