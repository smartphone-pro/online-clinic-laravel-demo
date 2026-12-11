<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ログイン後の入口。役割ごとのトップ画面へ振り分ける。
 */
class DashboardController extends Controller
{
    public function __invoke(#[CurrentUser] User $user): RedirectResponse|Response
    {
        if ($user->isPatient()) {
            return to_route('reservations.index');
        }

        return Inertia::render('dashboard');
    }
}
