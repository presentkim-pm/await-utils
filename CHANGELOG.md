# Changelog

## 1.2.0

### ✨ Features
- `AwaitInteract::block()` and `AwaitInteract::entity()`: wait for the player's next block or entity click, optionally
  only with a tool item, and cancel it by default.
- `AwaitInteract::tagTool()` and `AwaitInteract::isTool()`: mark an item as a tool with an NBT tag and check it.

## 1.1.0

### ✨ Features
- `AwaitEvent::next()`: waits for the next event of a class that passes a filter. The listener is removed as soon as the
  generator finishes or is interrupted, so it combines with `AwaitSleep::timeout()`.
- `AwaitEvent::untilQuit()`: runs a generator until the player leaves, then throws `PlayerQuitException`.
- `AwaitAsyncTask`: an `AsyncTask` whose result is awaited with `yield from $task->submit()`.
- `AwaitablePromise::all()` and `AwaitablePromise::any()` (rejects with `AllRejectedException`).
- `AwaitSleep::sleep()`, `AwaitSleep::timeout()`, `asleep()` and `timeout()` take an optional plugin, for plugins that
  share one unshaded copy of the library.

### 🔄 Changes
- The registered plugin moved to the new `AwaitUtils` class (`register()`, `unregister()`, `isRegistered()`). The
  `AwaitSleep` methods of the same names still work and forward to it.
- PHPStan (level 8) runs in CI; the generic types of `AwaitablePromise` and `AwaitCommand` were tightened accordingly.

## 1.0.0

First release. Merges [await-sleep](https://github.com/presentkim-pm/await-sleep) 2.0.0,
[await-command](https://github.com/presentkim-pm/await-command) 2.0.0 and
[awaitable-promise](https://github.com/presentkim-pm/awaitable-promise) 2.0.0 into one package.

### ⚠️ Breaking changes
- The namespaces `kim\present\awaitsleep`, `kim\present\awaitcommand` and `kim\present\awaitablepromise` are now
  `kim\present\awaitutils`. Class, method and function names are unchanged.
- The message of the `RuntimeException` thrown by `AwaitSleep::sleep()` without registration is now
  `AwaitSleep is not registered`.

### ✨ Features
- `AwaitSleep::timeout()` (and `timeout()`): runs a generator with a time limit and throws `TimeoutException` when it
  is hit; the generator is interrupted so it can clean up in `finally`.
- `AwaitSleep::seconds()` (and `seconds()`): converts seconds to ticks.

### 🔄 Changes
- An interrupted `sleep()` cancels its scheduler task instead of leaving it to fire later.
