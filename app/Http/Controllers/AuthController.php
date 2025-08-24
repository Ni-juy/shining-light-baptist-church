<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Validation\Rule;




class AuthController extends Controller
{
    public function login(Request $request)
    {

        /* Keys for this user + IP */
        $baseKey = 'login:' . strtolower($request->username) . '|' . $request->ip();
        $triesKey = $baseKey . ':tries';
        $lockKey = $baseKey . ':lockout-until';

        /* ───── 0️⃣  Clear expired lock instantly ───── */
        if ($until = Cache::get($lockKey)) {
            if (Carbon::now()->gte($until)) {
                Cache::forget($lockKey);          // lock already over ➜ forget it
            } else {
                // still locked
                $secs = Carbon::now()->diffInSeconds($until);
                return response()->json([
                    'message' => 'Too many login attempts',
                    'retry_after' => $secs,
                    'recommend_reset' => true,
                ], 429);
            }
        }

        /* ───── 1️⃣  Check credentials ───── */
        $user = User::where('username', $request->username)
            ->where('role', 'Member')
            ->first();

        // inside login()
        if (!$user || !Hash::check($request->password, $user->password)) {
            $attempts = Cache::increment($triesKey);
            if (!$attempts) {
                $attempts = 1;
                Cache::put($triesKey, 1, 3600);
            } else {
                Cache::put($triesKey, $attempts, 3600);
            }

            // Lock on every 3rd attempt
            if ($attempts % 3 === 0) {
                $minutes = max(1, intdiv($attempts, 3));
                $until = Carbon::now()->addMinutes($minutes);
                Cache::put($lockKey, $until, $minutes * 60);

                return response()->json([
                    'message' => "Too many attempts. Try again in $minutes minute(s).",
                    'retry_after' => $minutes * 60,
                    'recommend_reset' => $attempts >= 10, // Show forgot only after 10 attempts
                ], 429);
            }

            return response()->json([
                'message' => "Invalid credentials. " . (3 - ($attempts % 3)) . " attempt(s) left before timeout.",
                'attempts' => $attempts,
                'next_lock_in' => 3 - ($attempts % 3),
            ], 401);
        }


        /* ───── 2️⃣  Success ───── */
        Cache::forget($triesKey);
        Cache::forget($lockKey);

        $token = $user->createToken('authToken', ['*'], now()->addDays(30))->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'contact_number' => $user->contact_number,
                'address' => $user->address,
                'role' => $user->role,
                'branch_id' => $user->branch_id,
            ],
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }

    // add to the top of the controller if not already imported

    public function update(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Not authenticated.'], 401);
        }

        $request->validate([
            'username' => ['required', 'string', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'contact_number' => 'nullable|digits:11',
            'address' => 'nullable|string|max:255',
            'birthdate' => 'nullable|date',
            'gender' => 'nullable|in:Male,Female,Other',
            //  status left out on purpose
            'profile_image' => 'nullable|image|max:2048',
        ]);

        $data = $request->only([
            'username',
            'email',
            'first_name',
            'middle_name',
            'last_name',
            'contact_number',
            'address',
            'birthdate',
            'gender'
        ]);

        if ($request->hasFile('profile_image')) {
            $data['profile_image'] = $request->file('profile_image')->store('profile_images', 'public');
        }

        $user->update($data);

        Log::info('Profile updated', [
            'user_id' => $user->id,
            'by_ip' => $request->ip(),
            'fields' => array_keys($data),
        ]);

        return response()->json(['message' => 'Profile updated successfully!']);
    }



    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed', 
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'User  not authenticated.'], 401);
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Current password is incorrect.'], 403);
        }

        // Update the password using the query builder
        User::where('id', $user->id)->update(['password' => Hash::make($request->new_password)]);

        $user = Auth::user();
        $userName = $user ? ($user->name ?? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''))) : 'Guest';
        $userRole = $user->role ?? 'Guest';

        file_put_contents(
            storage_path('logs/system.log'),
            '[' . now() . '] User: ' . $userName .
            ' | Role: ' . $userRole .
            ' | Action: Change Password | Details: Changed password' . PHP_EOL,
            FILE_APPEND
        );
        return response()->json(['message' => 'Password changed successfully!']);
    }
}