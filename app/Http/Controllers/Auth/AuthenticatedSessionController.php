<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AuthenticatedSessionController extends Controller
{
   public function store(LoginRequest $request)
{
    $username = strtolower($request->username);
    $ip       = $request->ip();

    $baseKey  = "adminlogin:$username|$ip";
    $triesKey = "$baseKey:tries";
    $lockKey  = "$baseKey:lockout-until";

    if ($until = Cache::get($lockKey)) {
        if (Carbon::now()->gte($until)) {
            Cache::forget($lockKey);
        }
    }

    if ($lockedUntil = Cache::get($lockKey)) {
        $secs = Carbon::now()->diffInSeconds($lockedUntil);

        if ($request->expectsJson()) {
            return response()->json([
                'message'     => "Too many login attempts. Try again in $secs seconds.",
                'retry_after' => $secs,
                'attempts'    => Cache::get($triesKey),
            ], 429);
        }

        return back()
            ->withInput()
            ->with([
                'error'       => "Too many login attempts. Try again in $secs s.",
                'retry_after' => $secs,
                'attempts'    => Cache::get($triesKey),
            ]);
    }

    $credentials = $request->only('username', 'password');
    $remember    = $request->has('remember');

    if (Auth::attempt($credentials, $remember)) {
        Cache::forget($triesKey);
        Cache::forget($lockKey);

        $request->session()->regenerate();

        $role = Auth::user()->role;
        $redirect = match ($role) {
            'Super Admin' => route('superadmin.dashboard'),
            'Admin'       => route('admin.dashboard'),
            default       => url('/login'),
        };

        if ($request->expectsJson()) {
            return response()->json([
                'message'  => 'Login successful',
                'redirect' => $redirect,
            ]);
        }

        return redirect()->to($redirect);
    }

    $attempts = Cache::increment($triesKey);
    if (!$attempts) {
        $attempts = 1;
        Cache::put($triesKey, 1, 3600);
    } else {
        Cache::put($triesKey, $attempts, 3600);
    }

    if ($attempts % 3 === 0) {
        $minutes = max(1, intdiv($attempts, 3));
        $secs    = $minutes * 60;
        Cache::put($lockKey, Carbon::now()->addSeconds($secs), $secs);

        if ($request->expectsJson()) {
            return response()->json([
                'message'     => "Too many login attempts. Locked for $minutes minute(s).",
                'retry_after' => $secs,
                'attempts'    => $attempts,
            ], 429);
        }

        return back()
            ->withInput()
            ->with([
                'error'       => "Too many login attempts. Locked for $minutes minute(s).",
                'retry_after' => $secs,
                'attempts'    => $attempts,
            ]);
    }

    $left = 3 - ($attempts % 3);

    if ($request->expectsJson()) {
        return response()->json([
            'message'  => "Invalid credentials. $left attempt(s) left before lock-out.",
            'attempts' => $attempts,
        ], 401);
    }

    return back()
        ->withInput()
        ->withErrors(['username' => "Invalid credentials. $left attempt(s) left before lock-out."])
        ->with([
            'attempts' => $attempts,
        ]);
}


    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
