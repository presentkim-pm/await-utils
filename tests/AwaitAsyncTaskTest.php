<?php

declare(strict_types=1);

namespace kim\present\awaitutils\tests;

use kim\present\awaitutils\AwaitAsyncTask;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use pocketmine\scheduler\AsyncPool;
use pocketmine\scheduler\AsyncTask;
use SOFe\AwaitGenerator\Await;

final class DoubleTask extends AwaitAsyncTask{
    public function __construct(private readonly int $value){}

    public function onRun() : void{
        $this->setResult($this->value * 2);
    }
}

#[CoversClass(AwaitAsyncTask::class)]
final class AwaitAsyncTaskTest extends TestCase{
    public function testSubmitReturnsResultOnCompletion() : void{
        /** @var list<AsyncTask> $submitted */
        $submitted = [];
        $pool = $this->createStub(AsyncPool::class);
        $pool->method("submitTask")->willReturnCallback(static function(AsyncTask $task) use (&$submitted) : int{
            $submitted[] = $task;
            return 0;
        });

        $result = null;
        Await::f2c(function() use ($pool, &$result) : \Generator{
            $result = yield from (new DoubleTask(21))->submit($pool);
        });
        self::assertCount(1, $submitted);
        self::assertNull($result);

        // what the pool does: run on a worker, then complete on the main thread
        $submitted[0]->onRun();
        $submitted[0]->onCompletion();
        self::assertSame(42, $result);
    }
}
