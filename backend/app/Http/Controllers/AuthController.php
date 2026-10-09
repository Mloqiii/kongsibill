<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    // Step 1: send the browser to Microsoft's login page
    public function redirect()
    {
        return Socialite::driver('azure')->redirect();
    }

    // Step 2: Microsoft sends the browser back here with a one-time code
    public function callback(Request $request)
    {
        $azureUser = Socialite::driver('azure')->user();
        $email = $azureUser->getEmail();
        abort_if(empty($email), 403, 'Your Microsoft account has no email address.');

        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $azureUser->getName() ?: $email, 'password' => Str::random(40)]
        );

        Auth::login($user);
        $request->session()->regenerate();
        Log::info('auth.login', ['method' => 'azure', 'user_id' => $user->id]);

        return redirect('/');
    }

    // LOCAL LEARNING ONLY: lets you use the app before Azure is configured
    public function demo(Request $request)
    {
        abort_unless(config('services.demo_login'), 404);

        $user = User::firstOrCreate(
            ['email' => 'demo@kongsibill.test'],
            ['name' => 'Demo User', 'password' => Str::random(40)]
        );

        Auth::login($user);
        $request->session()->regenerate();
        Log::info('auth.login', ['method' => 'demo', 'user_id' => $user->id]);

        return redirect('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
