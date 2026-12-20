<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();
        if (!$bearer) {
            return response()->json(['message' => 'Yetkilendirme token\'ı eksik.'], 401);
        }

        $hash = hash('sha256', $bearer);
        $record = DB::table('api_tokens')
            ->where('token_hash', $hash)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (!$record) {
            return response()->json(['message' => 'Geçersiz veya süresi dolmuş oturum.'], 401);
        }

        $user = User::with('role')->find($record->user_id);
        if (!$user || !$user->is_active) {
            return response()->json(['message' => 'Hesabınız aktif değil.'], 403);
        }

        DB::table('api_tokens')->where('id', $record->id)->update(['last_used_at' => now()]);
        Auth::setUser($user);

        return $next($request);
    }
}
