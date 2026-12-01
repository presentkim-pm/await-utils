<?php

declare(strict_types=1);

namespace kim\present\awaitutils\tests;

use kim\present\awaitutils\AwaitEvent;
use kim\present\awaitutils\AwaitSleep;
use kim\present\awaitutils\AwaitUtils;
use kim\present\awaitutils\TimeoutException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use pocketmine\event\Event;
use pocketmine\event\HandlerListManager;
use pocketmine\plugin\Plugin;
use pocketmine\scheduler\TaskScheduler;
use SOFe\AwaitGenerator\Await;

final class TestEvent extends Event{
    public function __construct(public readonly int $value){}
}

#[CoversClass(AwaitEvent::class)]
final class AwaitEventTest extends TestCase{
    private TaskScheduler $scheduler;

    protected function setUp() : void{
        $this->scheduler = new TaskScheduler("test");
        $plugin = $this->createStub(Plugin::class);
        $plugin->method("isEnabled")->willReturn(true);
        $plugin->method("getScheduler")->willReturn($this->scheduler);
        AwaitUtils::register($plugin);
    }

    protected function tearDown() : void{
        AwaitUtils::unregister();
        HandlerListManager::global()->getListFor(TestEvent::class)->clear();
    }

    private function listenerCount() : int{
        return count(HandlerListManager::global()->getHandlersFor(TestEvent::class));
    }

    public function testNextReturnsFirstMatchingEventAndUnregisters() : void{
        $received = [];
        Await::f2c(function() use (&$received) : \Generator{
            $event = yield from AwaitEvent::next(TestEvent::class, fn(TestEvent $e) : bool => $e->value > 1);
            $received[] = $event->value;
        });
        self::assertSame(1, $this->listenerCount());
        (new TestEvent(1))->call();
        (new TestEvent(2))->call();
        (new TestEvent(3))->call();
        self::assertSame([2], $received);
        self::assertSame(0, $this->listenerCount());
    }

    public function testTimeoutRemovesListener() : void{
        $timedOut = false;
        Await::f2c(function() use (&$timedOut) : \Generator{
            try{
                yield from AwaitSleep::timeout(AwaitEvent::next(TestEvent::class), 5);
            }catch(TimeoutException){
                $timedOut = true;
            }
        });
        self::assertSame(1, $this->listenerCount());
        $this->scheduler->mainThreadHeartbeat(5);
        self::assertTrue($timedOut);
        self::assertSame(0, $this->listenerCount());
    }
}
