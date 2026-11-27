---
type: Runbook
title: Testing
description: Pest suite against AVFoundation in a scratch copy, files and a local HTTP server, php84 and zhp.
resource: tests/
tags: [avkit, pest]
status: draft
generated: { by: claude-opus/5.5, at: 2026-11-27T04:39:32Z }
sources:
  - id: pest
    resource: tests/Pest.php
    title: tests/Pest.php
---

# Overview

`tests/AvkitPlayerTest.php` drives a real `AVPlayer`; nothing is shown on screen. The fixtures are `tests/fixtures/clip.mp4` (1.2 s 160 x 120 H.264) and `tone.m4a` (1 s AAC), the same files venusian-qt, venusian-raven and venusian-appkit use, played from disk and over HTTP from PHP's built-in server on 127.0.0.1 (`fixtures/serve.php` answers byte ranges, which AVPlayer asks for and the built-in server alone does not).[^pest]

AVPlayer reports while the main run loop turns: every wait pumps `NSApplication`'s events (`pumpUntil`, `pumpFor`). `HeardReports` is a listener that writes down what it is told.

Covers: loading paused, playing to the end (a file, audio, both over HTTP), a pause, an exact seek (0.55 s reads 0.55 s), playing again after the end, looping with no end, controls and muting, five sources that fail with a reason, a source left behind that reports nothing, unloading and release.

1. Copy the package (no vendor) to a scratch dir.
2. `composer install`; `php84 vendor/bin/pest` and `zhp vendor/bin/pest`. ext-appkit and ext-avkit must be installed in both.

Delete the copy after.

[^pest]: tests/Pest.php
