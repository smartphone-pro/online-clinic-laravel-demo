<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 画面単位の入口制御（患者用・医師用のルートを分ける）。
 * 個々のデータに触れてよいかは Policy で判断する。
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->role === Role::from($role), 403);

        return $next($request);
    }
}
