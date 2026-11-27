<?php

declare(strict_types=1);

use Jovian\Media\Avkit\AvkitPlayer;

beforeEach(function (): void {
    $this->reports = new HeardReports();
    $this->player = new AvkitPlayer($this->reports);
    $this->player->setMuted(true);
});

afterEach(function (): void {
    $this->player->release();
});

function loaded(AvkitPlayer $player): void
{
    expect(pumpUntil(fn (): bool => ! is_null($player->duration()), 10.0))->toBeTrue();
}

it('is an AVPlayerView with a player, nothing loaded, no controls', function (): void {
    expect($this->player->view())->toBeInstanceOf(AVPlayerView::class)
        ->and($this->player->view()->player())->toBeInstanceOf(AVPlayer::class)
        ->and($this->player->position())->toBe(0.0)
        ->and($this->player->duration())->toBeNull()
        ->and($this->player->isPlaying())->toBeFalse()
        ->and($this->player->hasControls())->toBeFalse();
});

it('loads paused at the start, then plays to the end', function (string $source, float $length): void {
    $this->player->load(str_starts_with($source, 'http:') ? servedUrl(substr($source, 5)) : fixtureUrl($source));
    loaded($this->player);
    pumpFor(0.3);
    $before = [$this->reports->take(), $this->player->position()];
    $this->player->play();
    pumpUntil(fn (): bool => in_array('ended', $this->reports->heard, true), 10.0);

    expect($before)->toBe([[], 0.0])
        ->and($this->reports->take())->toBe(['playing', 'ended'])
        ->and($this->player->duration())->toEqualWithDelta($length, 0.1)
        ->and($this->player->isPlaying())->toBeFalse();
})->with([
    'a file' => ['clip.mp4', 1.2],
    'an audio file' => ['tone.m4a', 1.0],
    'a clip over HTTP' => ['http:clip.mp4', 1.2],
    'audio over HTTP' => ['http:tone.m4a', 1.0],
]);

it('reports a pause, and seeks to the time asked for', function (): void {
    $this->player->load(fixtureUrl('tone.m4a'));
    loaded($this->player);
    $this->player->play();
    pumpUntil(fn (): bool => $this->reports->heard !== [], 5.0);
    $this->player->pause();
    pumpUntil(fn (): bool => count($this->reports->heard) > 1, 5.0);
    $this->player->seek(0.55);
    pumpFor(0.3);

    expect($this->reports->take())->toBe(['playing', 'paused'])
        ->and($this->player->position())->toBe(0.55);
});

it('plays again from the start after the end', function (): void {
    $this->player->load(fixtureUrl('clip.mp4'));
    loaded($this->player);
    $this->player->play();
    pumpUntil(fn (): bool => in_array('ended', $this->reports->heard, true), 10.0);
    $this->reports->take();
    $this->player->play();
    pumpUntil(fn (): bool => $this->reports->heard !== [], 5.0);

    expect($this->reports->take())->toBe(['playing'])
        ->and($this->player->position())->toBeLessThan(1.0);
});

it('loops with no end, and keeps playing', function (): void {
    $this->player->setLoop(true);
    $this->player->load(fixtureUrl('clip.mp4'));
    loaded($this->player);
    $this->player->play();
    pumpFor(2.5);

    expect($this->reports->take())->toBe(['playing'])
        ->and($this->player->isPlaying())->toBeTrue()
        ->and($this->player->isLooping())->toBeTrue();
});

it('shows controls, and mutes', function (): void {
    $this->player->setControls(true);
    $shown = [$this->player->hasControls(), $this->player->view()->controlsStyle()];
    $this->player->setControls(false);
    $this->player->setMuted(false);

    expect($shown)->toBe([true, AVPlayerViewControlsStyle::INLINE])
        ->and($this->player->hasControls())->toBeFalse()
        ->and($this->player->isMuted())->toBeFalse();
});

it('reports a source it cannot play, with a reason', function (Closure $source): void {
    $this->player->load($source());
    pumpUntil(fn (): bool => $this->reports->heard !== [], 10.0);
    pumpFor(0.3);

    expect($this->reports->take())->toBe(['failed'])
        ->and($this->reports->reasons[0])->toBeString()->not->toBe('');
})->with([
    'a file that is not there' => fn () => 'file:///nonexistent/avkit-player-test.mp4',
    'a file that is not media' => fn () => fixtureUrl('serve.php'),
    'a server that refuses' => fn () => 'http://127.0.0.1:9/clip.mp4',
    'a page that is not there' => fn () => servedUrl('nothing.mp4'),
    'not a URL' => fn () => 'not a url at all',
]);

it('reports nothing for a source it moved on from', function (): void {
    $this->player->load(fixtureUrl('clip.mp4'));
    loaded($this->player);
    $this->player->play();
    pumpUntil(fn (): bool => $this->reports->heard !== [], 5.0);
    $this->reports->take();
    $this->player->load(fixtureUrl('tone.m4a'));
    pumpFor(2.0);

    expect($this->reports->take())->toBe([])
        ->and($this->player->duration())->toEqualWithDelta(1.0, 0.1)
        ->and($this->player->position())->toBe(0.0);
});

it('unloads, and reports nothing once released', function (): void {
    $this->player->load(fixtureUrl('clip.mp4'));
    $this->player->play();
    $this->player->load(null);
    $unloaded = [$this->player->duration(), $this->player->position()];
    $this->player->load(fixtureUrl('clip.mp4'));
    $this->player->play();
    $this->player->release();
    pumpFor(1.5);

    expect($unloaded)->toBe([null, 0.0])
        ->and($this->reports->take())->toBe([])
        ->and($this->player->view()->player())->toBeNull();
});
