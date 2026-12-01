<?php

declare(strict_types=1);

namespace kim\present\awaitutils\tests;

use kim\present\awaitutils\AwaitSleep;
use kim\present\awaitutils\AwaitUtils;
use kim\present\awaitutils\TimeoutException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\TestCase;
use pocketmine\plugin\Plugin;
use pocketmine\scheduler\TaskScheduler;
use SOFe\AwaitGenerator\Await;

use function kim\present\awaitutils\asleep;
use function kim\present\awaitutils\timeout;

#[CoversClass(AwaitSleep::class)]
#[CoversClass(AwaitUtils::class)]
#[CoversFunction("kim\\present\\awaitutils\\asleep")]
#[CoversFunction("kim\\present\\awaitutils\\timeout")]
final class AwaitSleepTest extends TestCase{

    private TaskScheduler $scheduler;

    protected function setUp() : void{
        $this->scheduler = new TaskScheduler("test");
        $plugin = $this->createStub(Plugin::class);
        $plugin->method('getScheduler')->willReturn($this->scheduler);
        AwaitSleep::register($plugin);
    }

    protected function tearDown() : void{
        AwaitSleep::unregister();
    }

    private function tick(int $tick) : void{
        $this->scheduler->mainThreadHeartbeat($tick);
    }

    public function testRegistration() : void{
        self::assertTrue(AwaitSleep::isRegistered());
        AwaitSleep::unregister();
        self::assertFalse(AwaitSleep::isRegistered());
    }

    public function testSleepResumesAfterTicks() : void{
        $log = [];
        Await::f2c(function() use (&$log) : \Generator{
            $log[] = "start";
            yield from AwaitSleep::sleep(5);
            $log[] = "end";
        });
        self::assertSame(["start"], $log);
        $this->tick(1);
        $this->tick(4);
        self::assertSame(["start"], $log);
        $this->tick(5);
        self::assertSame(["start", "end"], $log);
        $this->tick(6);
        self::assertSame(["start", "end"], $log, "resumed only once");
    }

    public function testAsleepFunctionIsAutoloadedAndWorks() : void{
        $done = false;
        Await::f2c(function() use (&$done) : \Generator{
            yield from asleep(2);
            $done = true;
        });
        $this->tick(1);
        self::assertFalse($done);
        $this->tick(2);
        self::assertTrue($done);
    }

    public function testNonPositiveTicksResumeOnNextHeartbeat() : void{
        $done = 0;
        Await::f2c(function() use (&$done) : \Generator{
            yield from AwaitSleep::sleep(0);
            ++$done;
            yield from AwaitSleep::sleep(-3);
            ++$done;
        });
        $this->tick(0);
        self::assertSame(2, $done);
    }

    public function testSleepWithoutRegistrationThrowsInGenerator() : void{
        AwaitSleep::unregister();
        $caught = null;
        Await::f2c(function() use (&$caught) : \Generator{
            try{
                yield from AwaitSleep::sleep(1);
            }catch(\RuntimeException $e){
                $caught = $e;
            }
        });
        self::assertNotNull($caught);
        self::assertSame("AwaitSleep is not registered", $caught->getMessage());
    }

    public function testSleepUsesSchedulerRegisteredAtCallTime() : void{
        $done = false;
        Await::f2c(function() use (&$done) : \Generator{
            yield from AwaitSleep::sleep(1);
            $done = true;
        });
        AwaitSleep::unregister(); // must not break the already scheduled task
        $this->tick(1);
        self::assertTrue($done);
    }

    public function testCancelledSleepIsNeverResumed() : void{
        $done = false;
        Await::f2c(function() use (&$done) : \Generator{
            yield from AwaitSleep::sleep(1);
            $done = true;
        });
        $this->scheduler->shutdown();
        self::assertFalse($done);
    }

    public function testConcurrentSleeps() : void{
        $order = [];
        foreach([3 => "c", 1 => "a", 2 => "b"] as $ticks => $name){
            Await::f2c(function() use ($ticks, $name, &$order) : \Generator{
                yield from AwaitSleep::sleep($ticks);
                $order[] = $name;
            });
        }
        $this->tick(3);
        self::assertSame(["a", "b", "c"], $order);
    }

    public function testTimeoutReturnsResultInTime() : void{
        $result = null;
        Await::f2c(function() use (&$result) : \Generator{
            $result = yield from timeout(AwaitSleep::sleep(2), 5);
            $result ??= "done";
        });
        $this->tick(2);
        self::assertSame("done", $result);
        $this->tick(5);
        self::assertSame("done", $result, "the timeout task was cancelled");
    }

    public function testTimeoutThrowsAndInterruptsGenerator() : void{
        $log = [];
        $slow = (function() use (&$log) : \Generator{
            try{
                yield from AwaitSleep::sleep(10);
                $log[] = "finished";
            }finally{
                $log[] = "cleanup";
            }
        })();
        Await::f2c(function() use ($slow, &$log) : \Generator{
            try{
                yield from AwaitSleep::timeout($slow, 3);
            }catch(TimeoutException){
                $log[] = "timeout";
            }
        });
        $this->tick(3);
        self::assertSame(["cleanup", "timeout"], $log);
        $this->tick(10);
        self::assertSame(["cleanup", "timeout"], $log);
    }

    public function testSeconds() : void{
        self::assertSame(30, AwaitSleep::seconds(1.5));
        self::assertSame(0, AwaitSleep::seconds(0));
    }

    public function testSleepWithPluginArgumentNeedsNoRegistration() : void{
        AwaitSleep::unregister();
        $plugin = $this->createStub(Plugin::class);
        $plugin->method("getScheduler")->willReturn($this->scheduler);
        $done = false;
        Await::f2c(function() use ($plugin, &$done) : \Generator{
            yield from AwaitSleep::sleep(1, $plugin);
            $done = true;
        });
        $this->tick(1);
        self::assertTrue($done);
    }
}
