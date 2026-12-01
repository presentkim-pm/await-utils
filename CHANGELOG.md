# Changelog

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
