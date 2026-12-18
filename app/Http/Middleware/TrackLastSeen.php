<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat kapan pengguna yang login terakhir kali aktif (maks. sekali per 30 detik).
 */
class TrackLastSeen
{
    private const THROTTLE_SECONDS = 30;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_active && $this->shouldRecord($user)) {
            // Query langsung supaya updated_at tidak ikut berubah.
            User::whereKey($user->getKey())->update(['last_seen_at' => now()]);
        }

        return $next($request);
    }

    private function shouldRecord(User $user): bool
    {
        if (! $user->last_seen_at || $user->last_seen_at->lt(now()->subSeconds(self::THROTTLE_SECONDS))) {
            return true;
        }

        // Tertandai logout (mis. dari perangkat lain) padahal sesi ini masih aktif.
        return $user->logged_out_at !== null && $user->logged_out_at->gte($user->last_seen_at);
    }
}
