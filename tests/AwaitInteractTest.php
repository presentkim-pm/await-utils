<?php

declare(strict_types=1);

namespace kim\present\awaitutils\tests;

use kim\present\awaitutils\AwaitInteract;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use pocketmine\item\VanillaItems;

#[CoversClass(AwaitInteract::class)]
final class AwaitInteractTest extends TestCase{
    public function testToolTag() : void{
        $stick = VanillaItems::STICK();
        $tool = AwaitInteract::tagTool($stick, "wand");
        self::assertTrue(AwaitInteract::isTool($tool, "wand"));
        self::assertFalse(AwaitInteract::isTool($tool, "other"));
        self::assertFalse(AwaitInteract::isTool($stick, "wand"), "the original item is not changed");
    }
}
