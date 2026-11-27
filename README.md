# Venusian AVKit

[![Tests](https://github.com/jovian-packages/venusian-avkit/actions/workflows/tests.yml/badge.svg)](https://github.com/jovian-packages/venusian-avkit/actions/workflows/tests.yml)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/jovian/venusian-avkit.svg)](https://packagist.org/packages/jovian/venusian-avkit)
[![Total Downloads](https://img.shields.io/packagist/dt/jovian/venusian-avkit.svg)](https://packagist.org/packages/jovian/venusian-avkit)
[![License](https://img.shields.io/packagist/l/jovian/venusian-avkit.svg)](LICENSE)

## About Venusian AVKit

> **Note:** This repository contains the AVKit media player for the Venusian framework. If you want to build an application using Venusian, visit the main [Venusian skeleton repository](https://github.com/VenusianPHP/venusian).

Venusian AVKit plays video and audio on macOS the way the Mac does it: an `AVPlayer` shown in an `AVPlayerView`, through [ext-avkit](https://github.com/php-io-extensions/avkit), all in the Laravel-like syntax you already know.

Got a file on disk, or an mp4 on a web server? Hand the player its URL and it loads paused at the start, buffers what it needs, and tells you when it plays, pauses, reaches the end or cannot play it, with AVFoundation's own reason. Seeks land on the time you ask for, looping never stops the picture, and AVKit's own transport is one call away.

Building with Venusian AppKit? Set `appkit.video.driver` to `avkit` and every video view plays through this player instead of a web view.

Got a Mac? That's all it takes. Venusian AVKit is macOS only.

> **Built with AI assistance.** This package was developed LLM-assisted — not vibe-coded. Generated code was deliberately prompted and reviewed by a professional software engineer. See [AI-assisted development](#ai-assisted-development).

## Learning Venusian AVKit

Venusian AVKit has documentation and guides on the [Venusian website](https://venusian.projectsaturnstudios.com/docs/0.11.x/ecosystem/jovian/venusian-avkit/overview).

## AI-assisted development

This codebase was built with LLM assistance under human direction. Prompts, reviews, and architectural decisions were owned by a professional software engineer — the model accelerates drafting and exploration; it does not replace judgment on APIs, dependency direction, or what ships.

## Contributing

Thank you for considering contributing to Venusian AVKit! The contribution guide can be found in the [Venusian documentation](https://venusian.projectsaturnstudios.com/docs/contributions).

## Code of Conduct

In order to ensure that the Venusian community is welcoming to all, please review and abide by the [Code of Conduct](https://venusian.projectsaturnstudios.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

Please review [our security policy](https://github.com/jovian-packages/venusian-avkit/security/policy) on how to report security vulnerabilities.

## License

Venusian AVKit is open-sourced software licensed under the [MIT license](LICENSE).
