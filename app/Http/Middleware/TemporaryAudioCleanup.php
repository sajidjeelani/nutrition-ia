<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\File\UploadedFile;
final class TemporaryAudioCleanup
{
    public function handle(Request $r, Closure $next)
    {
        $audio = $r->file('audio');
        $path = $audio instanceof UploadedFile ? $audio->getPathname() : null;
        $cleanup = static function () use ($path): void { if ($path && is_file($path)) @unlink($path); };
        // Best effort for fatal errors; OS temporary-directory lifecycle remains necessary for hard termination.
        if ($path) register_shutdown_function($cleanup);
        try {
            $response = $next($r);
            if ($response instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
                $callback = $response->getCallback();
                $response->setCallback(static function () use ($callback, $cleanup): void { try { $callback(); } finally { $cleanup(); } });
                return $response;
            }
            $cleanup();
            return $response;
        } catch (\Throwable $e) { $cleanup(); throw $e; }
    }
}
