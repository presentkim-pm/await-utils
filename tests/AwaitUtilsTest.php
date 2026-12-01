<?php

declare(strict_types=1);

namespace kim\present\awaitutils\tests;

use kim\present\awaitutils\AwaitUtils;
use PHPUnit\Framework\TestCase;
use pocketmine\VersionInfo;

final class AwaitUtilsTest extends TestCase{
    public function testGreet() : void{
        self::assertSame("Hello, Steve!", AwaitUtils::greet("Steve"));
    }

    public function testServerDependencyIsAutoloaded() : void{
        self::assertNotSame("", VersionInfo::BASE_VERSION);
    }
}
