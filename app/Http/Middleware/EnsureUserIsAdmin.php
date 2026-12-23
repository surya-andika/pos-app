<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Batasi akses ke halaman yang hanya boleh dibuka oleh role 'admin'.
     * Kasir ditolak: dialihkan ke halaman Kasir dengan pesan, atau 403 untuk permintaan JSON.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || ! Auth::user()->isAdmin()) {
            $pesan = 'Bagian ini khusus pemilik toko.';

            // Permintaan dari jendela di halaman (fetch/JSON) dijawab 403, bukan dialihkan.
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $pesan], 403);
            }

            return redirect()->route('pos.index')->with('error', $pesan);
        }

        return $next($request);
    }
}
