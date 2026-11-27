<?php

namespace Jovian\Media\Avkit;

/**
 * What an AvkitPlayer reports about its media.
 */
interface AvkitPlayerListener
{
    /** The media started playing. */
    public function avkitPlaying(): void;

    /** The media stopped short of its end. */
    public function avkitPaused(): void;

    /** The media reached its end. */
    public function avkitEnded(): void;

    /** The media cannot be played; $reason is AVFoundation's error text. */
    public function avkitFailed(?string $reason): void;
}
