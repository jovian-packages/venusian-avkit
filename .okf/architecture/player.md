---
type: Module
title: Player
description: AvkitPlayer - one AVPlayer shown in an AVPlayerView, an AVPlayerItem per source, the KVO and notifications it reports from, exact seeks, looping and release.
resource: src/AvkitPlayer.php
tags: [avkit, avfoundation, media, player]
status: draft
generated: { by: claude-opus/5.5, at: 2026-11-27T04:39:32Z }
sources:
  - id: player
    resource: src/AvkitPlayer.php
    title: AvkitPlayer
  - id: listener
    resource: src/AvkitPlayerListener.php
    title: AvkitPlayerListener
  - id: ext-avkit
    resource: ../../php-io-extensions/avkit/stubs/AVFoundation.stub.php
    title: ext-avkit AVPlayer, AVPlayerItem (5be15ec adds the exact seek and the failed-to-play notification)
---

# Overview

`AvkitPlayer` is a player with no opinion about who uses it: it knows nothing about Topside or a toolkit. It takes a URL (a file URL, or http or https) and reports to an `AvkitPlayerListener`: `avkitPlaying`, `avkitPaused`, `avkitEnded`, `avkitFailed(?string)`.[^listener]

| Call | AVFoundation |
|---|---|
| construct | `AVPlayerView initWithFrame:` (controls NONE), `AVPlayer playerWithPlayerItem:` nil, end action PAUSE, `setPlayer:`; KVO on the player's `timeControlStatus` |
| `load($url)` | pause, drop the old item (its KVO and notification tokens), `AVPlayerItem playerItemWithURL:`, KVO on its `status`, the end and failed-to-play-to-end notifications on the main queue, `replaceCurrentItemWithPlayerItem:`. Null unloads. A string `NSURL URLWithString:` refuses is reported as a failure at once |
| `play()`, `pause()` | `play`, `pause`; `play()` at the end seeks to 0 first |
| `seek($seconds)` | `seekToTime:toleranceBefore:toleranceAfter:` with both tolerances zero: the time asked for, not the key frame `seekToTime:` may pick |
| `setMuted()` | `setMuted:` |
| `setLoop()` | end action NONE, and a seek to 0 at the end notification; PAUSE when off |
| `setControls()` | `AVPlayerView controlsStyle` INLINE or NONE |
| `position()`, `duration()` | `currentTime` (0 with nothing loaded); the item's `duration` once its status is READY_TO_PLAY, else null |
| `release()` | pause, drop the item, nil item, stop the player's KVO, `setPlayer:` nil |

# Reports

* Playing: `timeControlStatus` PLAYING. "Waiting to play" (buffering, or a seek while playing) is not reported. Each start and each stop is reported once.
* Paused: `timeControlStatus` PAUSED short of the end (more than 0.05 s before the duration). AVPlayer pauses itself at the end with end action PAUSE: that pause is the end.
* Ended: `AVPlayerItemDidPlayToEndTimeNotification`. With looping on there is no end: the player seeks back and plays on.
* Failed: the item's `status` FAILED with `error.localizedDescription` (measured: a missing file "The operation could not be completed", a file that is not media "Cannot Open", a refused connection "Could not connect to the server.", a 404 "The requested URL was not found on this server."), or `AVPlayerItemFailedToPlayToEndTimeNotification` with the `NSError` under `AVPlayerItemFailedToPlayToEndTimeErrorKey` for a source that fails once it plays.
* A new `load()` drops the old item's observers first, so the old source reports nothing.

# Lifetime

ext-appkit's `ObjCObserver` runs its handler only on the thread that made it (the main thread here); AVPlayer posts the KVO this player watches there. The notification blocks are queued on `NSOperationQueue::mainQueue()`, as AVPlayerItem may post from any thread. The observer's handler and the blocks hold the player through a `WeakReference`; the listener is held weakly too, so the player never keeps its user alive.

[^listener]: AvkitPlayerListener
