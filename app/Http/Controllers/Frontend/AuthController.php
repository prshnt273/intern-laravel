<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{

    public function showLoginForm()
    {
        return view('auth.login');
    }
    private function googleConfigured(): bool
    {
        $id = (string) config('services.google.client_id');
        $secret = (string) config('services.google.client_secret');
        $redirect = (string) config('services.google.redirect');

        if (blank($id) || blank($secret) || blank($redirect)) {
            return false;
        }

        $placeholders = ['your_google_client_id', 'your_google_client_secret', 'http://127.0.0.1:8000/auth/google/callback'];
        return !in_array($id, $placeholders, true)
            && !in_array($secret, $placeholders, true)
            && !in_array($redirect, $placeholders, true);
    }

    public function redirect(){
        if (! $this->googleConfigured()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in is not configured yet. Please use email/password login.',
            ]);
        }

        return Socialite::driver('google')->redirect();
    }
    /**
 * Handle Google OAuth callback.
 */
public function callback(Request $request)
{
    if (! $this->googleConfigured()) {
        return redirect()->route('login')->withErrors([
            'email' => 'Google sign-in is not configured yet. Please use email/password login.',
        ]);
    }

    $googleUser = Socialite::driver('google')->user();

    $user = User::where(
        'email',
        $googleUser->getEmail()
    )->first();
    //student login
     if ($user->role === 'student') {

        $student = Student::where(
            'user_id',
            $user->id
        )->first();

        if (!$student) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Student profile not found. Please contact administration.',
                ]);
        }
          if ($student->status === 'inactive') {
            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Your account is inactive. Please contact administration.',
                ]);
        }

        Auth::guard('student')->login($user);

        $request->session()->regenerate();

        return redirect()->route('student.dashboard');
    }
    //teacher login

    if ($user->role === 'teacher') {

        Auth::guard('teacher')->login($user);

        $request->session()->regenerate();

        return redirect()->route('teacher.dashboard');
    }
    //unknown login
     return redirect()
        ->route('login')
        ->withErrors([
            'email' => 'Invalid user role. Please contact support.',
        ]);
}


    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');



        Auth::guard('student')->logout();
        Auth::guard('teacher')->logout();



        $user = User::where('email', $request->email)->first();



        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()
                ->withErrors([
                    'email' => 'Invalid email or password.',
                ])
                ->withInput($request->only('email'));
        }



        if (
            $user->role === 'school_admin' ||
            $user->role === 'super_admin'
        ) {
            return back()
                ->withErrors([
                    'email' => 'Admin must login from the Admin Panel.',
                ])
                ->withInput($request->only('email'));
        }



        if ($user->role === 'student') {

            $student = Student::where('user_id', $user->id)->first();



            if (!$student) {
                return back()
                    ->withErrors([
                        'email' => 'Student profile not found. Please contact administration.',
                    ])
                    ->withInput($request->only('email'));
            }



            if ($student->status === 'inactive') {
                return back()
                    ->withErrors([
                        'email' => 'Your account is inactive. Please contact administration.',
                    ])
                    ->withInput($request->only('email'));
            }



            Auth::guard('student')->login($user, $remember);

            $request->session()->regenerate();

            return redirect()->route('student.dashboard');
        }



        if ($user->role === 'teacher') {

            /*
            | Login using Teacher Guard
            */

            Auth::guard('teacher')->login($user, $remember);

            $request->session()->regenerate();

            return redirect()->route('teacher.dashboard');
        }

        /*
        |--------------------------------------------------------------------------
        | Unknown Role
        |--------------------------------------------------------------------------
        */

        return back()
            ->withErrors([
                'email' => 'Invalid user role. Please contact support.',
            ])
            ->withInput($request->only('email'));
    }

    /**
     * Logout Student / Teacher
     */
    public function logout(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Logout Student
        |--------------------------------------------------------------------------
        */

        if (Auth::guard('student')->check()) {
            Auth::guard('student')->logout();
        }

        /*
        |--------------------------------------------------------------------------
        | Logout Teacher
        |--------------------------------------------------------------------------
        */

        if (Auth::guard('teacher')->check()) {
            Auth::guard('teacher')->logout();
        }



        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with(
                'success',
                'You have been logged out successfully.'
            );
    }

    /**
     * Show Forgot Password Form
     */
    public function showForgetPasswordForm()
    {
        return view('auth.forget-password');
    }

    /**
     * Send Password Reset Link
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with(
                'success',
                'Password reset link has been sent to your email address.'
            );
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => __($status),
            ]);
    }

    /**
     * Show Reset Password Form
     */
    public function showResetPasswordForm(
        Request $request,
        string $token
    ) {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    /**
     * Reset Password
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],

            'email' => [
                'required',
                'email',
            ],

            'password' => [
                'required',
                'confirmed',
                'min:8',
            ],
        ]);

        $status = Password::reset(
            $request->only(
                'email',
                'password',
                'password_confirmation',
                'token'
            ),

            function ($user, $password) {

                $user->forceFill([
                    'password' => Hash::make($password),

                    // Invalidate remember token
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with(
                    'success',
                    'Your password has been reset successfully. You can now login.'
                );
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => __($status),
            ]);
    }
}

