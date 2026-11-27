<?php

declare(strict_types=1);

use Jovian\Media\Avkit\AvkitPlayerListener;

/*
| The player against AVFoundation itself. The fixtures are a 1.2 s 160 x 120 H.264 clip and a
| 1 s AAC tone, played from disk and from PHP's built-in server on 127.0.0.1 with byte ranges
| (fixtures/serve.php). AVPlayer's reports arrive while the main run loop turns, so every wait
| pumps NSApplication's events.
*/

if (! extension_loaded('avkit')) {
    throw new RuntimeException('venusian-avkit tests need ext-avkit loaded.');
}

/** A listener that writes down what it is told. */
final class HeardReports implements AvkitPlayerListener
{
    /** @var list<string> */
    public array $heard = [];

    /** @var list<?string> */
    public array $reasons = [];

    public function avkitPlaying(): void
    {
        $this->heard[] = 'playing';
    }

    public function avkitPaused(): void
    {
        $this->heard[] = 'paused';
    }

    public function avkitEnded(): void
    {
        $this->heard[] = 'ended';
    }

    public function avkitFailed(?string $reason): void
    {
        $this->heard[] = 'failed';
        $this->reasons[] = $reason;
    }

    /** @return list<string> what was heard, taken out */
    public function take(): array
    {
        [$heard, $this->heard] = [$this->heard, []];

        return $heard;
    }
}

/** Turn the main run loop until $done() holds or $seconds pass; say whether it held. */
function pumpUntil(Closure $done, float $seconds = 5.0): bool
{
    $app = NSApplication::sharedApplication();
    $until = microtime(true) + $seconds;
    while (! $done() && microtime(true) < $until) {
        if ($event = $app->nextEventMatchingMaskUntilDateInModeDequeue(NSEventMask::ANY, NSDate::dateWithTimeIntervalSinceNow(0.01), NSDefaultRunLoopMode, true)) {
            $app->sendEvent($event);
        }
    }

    return $done();
}

function pumpFor(float $seconds): void
{
    pumpUntil(fn (): bool => false, $seconds);
}

function fixtureUrl(string $name): string
{
    return NSURL::fileURLWithPath(__DIR__.'/fixtures/'.$name)->absoluteString();
}

/** The fixture's address on a server started once for the process. */
function servedUrl(string $name): string
{
    static $port = null;
    if (is_null($port)) {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $dir = __DIR__.'/fixtures';
        $server = proc_open([PHP_BINARY, '-S', "127.0.0.1:{$port}", "{$dir}/serve.php"], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, $dir);
        register_shutdown_function(static fn () => proc_terminate($server));
        // Until it answers: a refused connection while it starts is expected, not a warning.
        set_error_handler(static fn (): bool => true);
        $until = microtime(true) + 5.0;
        while (! stream_socket_client("tcp://127.0.0.1:{$port}", $code, $text, 0.1) && microtime(true) < $until) {
            usleep(20_000);
        }
        restore_error_handler();
    }

    return "http://127.0.0.1:{$port}/{$name}";
}
