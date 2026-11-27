<?php

namespace Jovian\Media\Avkit;

use NSURL;
use NSError;
use NSObject;
use AVPlayer;
use WeakReference;
use AVPlayerItem;
use AVPlayerView;
use ObjCObserver;
use NSNotification;
use NSOperationQueue;
use NSNotificationCenter;
use AVPlayerItemStatus;
use AVPlayerActionAtItemEnd;
use AVPlayerTimeControlStatus;
use AVPlayerViewControlsStyle;
use NSRect;

/**
 * One AVPlayer shown in an AVPlayerView. Each source is a new AVPlayerItem, loaded paused at
 * its start. A file URL and an http or https URL both play; AVPlayer buffers a remote source
 * itself and starts once it has enough of it.
 *
 * Reports go to the listener: the player's timeControlStatus (KVO) gives playing and paused,
 * the item's status (KVO) a source that cannot become ready, the failed-to-play-to-end
 * notification a source that fails once started, and the end notification the end. AVPlayer
 * pauses itself at the end: that pause is the end, not a pause. Looping sets the end action to
 * none and seeks back to the start at the end, so the player never stops and posts no end.
 * play() at the end starts again from the start. A seek is exact (both tolerances zero). Each
 * start and each stop is reported once.
 *
 * The observer and the notification blocks hold the player weakly; the listener is held weakly
 * too. release() takes every observer away, so a released player reports nothing.
 */
final class AvkitPlayer
{
    /** The KVO context every registration is made and removed with. */
    private const int KVO_CONTEXT = 0;

    /** How near the end, in seconds, counts as the end: the pause AVPlayer makes there. */
    private const float END_SLACK = 0.05;

    private AVPlayerView $view;

    private AVPlayer $player;

    private ?AVPlayerItem $item = null;

    private ObjCObserver $observer;

    /** @var list<NSObject> the item's notification tokens */
    private array $tokens = [];

    /** @var WeakReference<AvkitPlayerListener> */
    private WeakReference $listener;

    private bool $looping = false;

    /** Playing was reported, and nothing has stopped it since: each start and stop is reported once. */
    private bool $playing = false;

    private bool $released = false;

    public function __construct(AvkitPlayerListener $listener)
    {
        $this->listener = WeakReference::create($listener);
        $this->view = AVPlayerView::initWithFrame(new NSRect(0.0, 0.0, 0.0, 0.0));
        $this->view->setControlsStyle(AVPlayerViewControlsStyle::NONE);
        $this->player = AVPlayer::playerWithPlayerItem(null);
        $this->player->setActionAtItemEnd(AVPlayerActionAtItemEnd::PAUSE);

        $self = WeakReference::create($this);
        $this->observer = new ObjCObserver(static function (string $path) use ($self): void {
            $path === 'status' ? $self->get()?->statusChanged() : $self->get()?->controlChanged();
        });
        $this->observer->observe($this->player, 'timeControlStatus', ObjCObserver::OPTION_NEW, self::KVO_CONTEXT);
        $this->view->setPlayer($this->player);
    }

    public function view(): AVPlayerView
    {
        return $this->view;
    }

    /**
     * Load the media at $url (null: unload), paused at its start. What the old item reports
     * after this is not heard.
     */
    public function load(?string $url): void
    {
        $this->playing = false;
        $this->player->pause();
        $this->forgetItem();

        if (! is_null($url)) {
            $target = NSURL::URLWithString($url);
            if (is_null($target)) {
                $this->player->replaceCurrentItemWithPlayerItem(null);
                $this->listener->get()?->avkitFailed("AVFoundation cannot read '{$url}' as a URL.");

                return;
            }
            $this->item = AVPlayerItem::playerItemWithURL($target);
            $this->observer->observe($this->item, 'status', ObjCObserver::OPTION_NEW, self::KVO_CONTEXT);

            $self = WeakReference::create($this);
            $center = NSNotificationCenter::defaultCenter();
            $this->tokens = [
                $center->addObserverForNameObjectQueueUsingBlock(AVPlayerItemDidPlayToEndTimeNotification, $this->item, NSOperationQueue::mainQueue(), static function () use ($self): void {
                    $self->get()?->reachedEnd();
                }),
                $center->addObserverForNameObjectQueueUsingBlock(AVPlayerItemFailedToPlayToEndTimeNotification, $this->item, NSOperationQueue::mainQueue(), static function (NSNotification $note) use ($self): void {
                    $error = $note->userInfo()[AVPlayerItemFailedToPlayToEndTimeErrorKey] ?? null;
                    $self->get()?->report($error instanceof NSError ? $error->localizedDescription() : null);
                }),
            ];
        }

        $this->player->replaceCurrentItemWithPlayerItem($this->item);
    }

    public function play(): void
    {
        if ($this->atEnd()) {
            $this->seekTo(0.0);
        }
        $this->player->play();
    }

    public function pause(): void
    {
        $this->player->pause();
    }

    /**
     * @param float $seconds from the start
     */
    public function seek(float $seconds): void
    {
        $this->seekTo($seconds);
    }

    public function setMuted(bool $muted): void
    {
        $this->player->setMuted($muted);
    }

    public function isMuted(): bool
    {
        return $this->player->isMuted();
    }

    public function setLoop(bool $loop): void
    {
        $this->looping = $loop;
        $this->player->setActionAtItemEnd($loop ? AVPlayerActionAtItemEnd::NONE : AVPlayerActionAtItemEnd::PAUSE);
    }

    public function isLooping(): bool
    {
        return $this->looping;
    }

    /**
     * Whether the view shows AVKit's transport: inline controls, or none.
     */
    public function setControls(bool $controls): void
    {
        $this->view->setControlsStyle($controls ? AVPlayerViewControlsStyle::INLINE : AVPlayerViewControlsStyle::NONE);
    }

    public function hasControls(): bool
    {
        return $this->view->controlsStyle() !== AVPlayerViewControlsStyle::NONE;
    }

    /**
     * Seconds from the start; 0 with nothing loaded.
     */
    public function position(): float
    {
        $seconds = CMTimeGetSeconds($this->player->currentTime());

        return is_null($this->item) || ! is_finite($seconds) ? 0.0 : max(0.0, $seconds);
    }

    /**
     * Seconds; null until the item is ready to play.
     */
    public function duration(): ?float
    {
        if (is_null($this->item) || $this->item->status() !== AVPlayerItemStatus::READY_TO_PLAY) {
            return null;
        }
        $seconds = CMTimeGetSeconds($this->item->duration());

        return is_finite($seconds) && $seconds > 0 ? $seconds : null;
    }

    public function isPlaying(): bool
    {
        return $this->player->timeControlStatus() === AVPlayerTimeControlStatus::PLAYING;
    }

    /**
     * Playback stopped, every observer gone, the view without its player.
     */
    public function release(): void
    {
        if ($this->released) {
            return;
        }

        $this->released = true;
        $this->player->pause();
        $this->forgetItem();
        $this->player->replaceCurrentItemWithPlayerItem(null);
        $this->observer->stop($this->player, 'timeControlStatus', self::KVO_CONTEXT);
        $this->view->setPlayer(null);
    }

    private function seekTo(float $seconds): void
    {
        $this->player->seekToTimeToleranceBeforeToleranceAfter(CMTimeMakeWithSeconds($seconds, 600), CMTimeMake(0, 1), CMTimeMake(0, 1));
    }

    private function forgetItem(): void
    {
        if (is_null($this->item)) {
            return;
        }

        $this->observer->stop($this->item, 'status', self::KVO_CONTEXT);
        foreach ($this->tokens as $token) {
            NSNotificationCenter::defaultCenter()->removeObserver($token);
        }
        $this->tokens = [];
        $this->item = null;
    }

    private function controlChanged(): void
    {
        if ($this->released || is_null($this->item)) {
            return;
        }

        $status = $this->player->timeControlStatus();
        if ($status === AVPlayerTimeControlStatus::PLAYING && ! $this->playing) {
            $this->playing = true;
            $this->listener->get()?->avkitPlaying();
        } elseif ($status === AVPlayerTimeControlStatus::PAUSED && $this->playing && ! $this->atEnd()) {
            $this->playing = false;
            $this->listener->get()?->avkitPaused();
        }
    }

    private function statusChanged(): void
    {
        if ($this->released || is_null($this->item) || $this->item->status() !== AVPlayerItemStatus::FAILED) {
            return;
        }

        $this->report($this->item->error()?->localizedDescription());
    }

    private function report(?string $reason): void
    {
        $this->playing = false;
        if (! $this->released) {
            $this->listener->get()?->avkitFailed($reason);
        }
    }

    private function reachedEnd(): void
    {
        if ($this->released) {
            return;
        }

        if ($this->looping) {
            $this->seekTo(0.0);

            return;
        }

        $this->playing = false;
        $this->listener->get()?->avkitEnded();
    }

    /**
     * Whether the player stands at the end of its item.
     */
    private function atEnd(): bool
    {
        $duration = $this->duration();

        return ! is_null($duration) && $this->position() >= $duration - self::END_SLACK;
    }
}
