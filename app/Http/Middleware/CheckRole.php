<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active || !$user->role) {
            abort(403, 'Hesabınız aktif değil veya rol tanımlanmamış.');
        }

        // Kullanıcının rolü izin verilen roller arasında mı?
        if (!in_array($user->role->name, $roles, true)) {
            abort(403, 'Bu sayfaya veya işleme erişim yetkiniz bulunmamaktadır.');
        }

        return $next($request);
    }
}