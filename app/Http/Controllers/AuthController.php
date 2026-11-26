<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Mail\RegistrationOtpMail;
use App\Services\SecurityValidator;
use Illuminate\Http\Request;
use App\Http\Requests\RegisterRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    private const PENDING_REGISTRATION_SESSION = 'registration.pending';
    private const REGISTRATION_PREFILL_SESSION = 'registration.prefill';

    /**
     * Display the login view.
     */
    public function showLoginForm(): Response|\Illuminate\Http\RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended('/dashboard');
        }

        return Inertia::render('Auth/Login', [
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember', false);

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            // Check if user status is active
            if ($user->status !== 'active') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Your account is deactivated. Please contact an administrator.',
                ]);
            }

            // Update last login timestamp
            $user->last_login_at = now();
            $user->save();

            $request->session()->regenerate();

            return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Display the user registration view.
     */
    public function showRegisterForm(Request $request): Response|\Illuminate\Http\RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended('/dashboard');
        }

        $pending = $this->pendingRegistration($request);
        $prefill = $request->session()->get(self::REGISTRATION_PREFILL_SESSION);
        $registrationDetails = is_string($prefill)
            ? json_decode(Crypt::decryptString($prefill), true, 512, JSON_THROW_ON_ERROR)
            : [];

        return Inertia::render('Auth/Register', [
            'status' => session('status'),
            'pendingVerification' => is_array($pending) && isset($pending['email']),
            'pendingEmail' => $pending['email'] ?? null,
            'registrationDetails' => $registrationDetails,
        ]);
    }

    /**
     * Handle an incoming user registration request.
     */
    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();

        // Validate password complexity and name-in-password fraud prevention
        $passwordCheck = SecurityValidator::validatePassword(
            $validated['password'],
            $validated['first_name'],
            $validated['last_name']
        );
        if (!$passwordCheck['valid']) {
            return back()->withErrors([
                'password' => $passwordCheck['message'],
            ])->withInput();
        }

        $validated['email'] = strtolower(trim($validated['email']));
        unset($validated['password_confirmation']);
        $rateLimitKey = $this->otpRateLimitKey($validated['email']);
        if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            return back()->withErrors([
                'email' => 'Please wait before requesting another verification code for this email address.',
            ])->withInput();
        }

        $otp = (string) random_int(100000, 999999);

        Mail::to($validated['email'])->send(new RegistrationOtpMail($otp));
        RateLimiter::hit($rateLimitKey, 60);
        $request->session()->forget(self::REGISTRATION_PREFILL_SESSION);

        $request->session()->put(self::PENDING_REGISTRATION_SESSION, [
            'registration' => Crypt::encryptString(json_encode($validated, JSON_THROW_ON_ERROR)),
            'email' => $validated['email'],
            'otp_hash' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10)->timestamp,
            'otp_attempts' => 0,
        ]);

        return redirect()->route('register')
            ->with('status', 'A verification code has been sent to ' . $validated['email'] . '.');
    }

    /**
     * Verify the signup code before creating the user account.
     */
    public function verifyRegistrationOtp(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $pending = $this->pendingRegistration($request);
        if (! $pending) {
            return redirect()->route('register')->withErrors([
                'otp' => 'Your signup session has expired. Please submit your details again.',
            ]);
        }

        if (empty($pending['otp_hash']) || $pending['otp_expires_at'] <= now()->timestamp) {
            $pending['otp_hash'] = null;
            $request->session()->put(self::PENDING_REGISTRATION_SESSION, $pending);

            return back()->withErrors([
                'otp' => 'This code has expired. Request a new code to continue.',
            ]);
        }

        if (! Hash::check($request->input('otp'), $pending['otp_hash'])) {
            $pending['otp_attempts']++;
            if ($pending['otp_attempts'] >= 5) {
                $pending['otp_hash'] = null;
            }
            $request->session()->put(self::PENDING_REGISTRATION_SESSION, $pending);

            return back()->withErrors([
                'otp' => $pending['otp_hash']
                    ? 'The verification code is incorrect. Please try again.'
                    : 'Too many incorrect attempts. Request a new code to continue.',
            ]);
        }

        $registration = json_decode(
            Crypt::decryptString($pending['registration']),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        Validator::make($registration, [
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
        ], [
            'email.unique' => 'This email address is already registered. Please log in.',
        ])->validate();

        DB::transaction(function () use ($registration) {
            return User::create([
                'name'              => trim("{$registration['first_name']} {$registration['last_name']}"),
                'first_name'        => $registration['first_name'],
                'last_name'         => $registration['last_name'],
                'email'             => $registration['email'],
                'phone'             => $registration['phone'] ?? null,
                'country_code'      => $registration['country_code'] ?? '+1',
                'pincode'           => $registration['pincode'] ?? null,
                'address'           => $registration['address'] ?? null,
                'city'              => $registration['city'] ?? null,
                'state'             => $registration['state'] ?? null,
                'country'           => $registration['country'] ?? null,
                'dob'               => $registration['dob'] ?? null,
                'nationality'       => $registration['nationality'] ?? null,
                'password'          => Hash::make($registration['password']),
                'plain_password'    => Crypt::encryptString($registration['password']),
                'role'              => 'user',
                'status'            => 'active',
                'service'           => 'Job Search',
                'total_files'       => 0,
                'files_modified'    => 0,
                'last_login_at'     => null,
                'email_verified_at' => now(),
            ]);
        });

        $request->session()->forget(self::PENDING_REGISTRATION_SESSION);
        $request->session()->flash(
            'status',
            'Your email has been verified and your account is ready. Please sign in.'
        );

        return Inertia::location('/login');
    }

    /**
     * Send a fresh code for the pending signup.
     */
    public function resendRegistrationOtp(Request $request)
    {
        $pending = $this->pendingRegistration($request);
        if (! $pending) {
            return redirect()->route('register')->withErrors([
                'otp' => 'Your signup session has expired. Please submit your details again.',
            ]);
        }

        $key = $this->otpRateLimitKey($pending['email']);
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return back()->withErrors([
                'otp' => 'Please wait before requesting another verification code.',
            ]);
        }

        $otp = (string) random_int(100000, 999999);
        Mail::to($pending['email'])->send(new RegistrationOtpMail($otp));

        $pending['otp_hash'] = Hash::make($otp);
        $pending['otp_expires_at'] = now()->addMinutes(10)->timestamp;
        $pending['otp_attempts'] = 0;
        $request->session()->put(self::PENDING_REGISTRATION_SESSION, $pending);
        RateLimiter::hit($key, 60);

        return back()->with('status', 'A new verification code has been sent to ' . $pending['email'] . '.');
    }

    /**
     * Return to the signup form with the submitted details restored.
     */
    public function cancelRegistration(Request $request)
    {
        $pending = $this->pendingRegistration($request);
        if ($pending && isset($pending['registration'])) {
            $registration = json_decode(
                Crypt::decryptString($pending['registration']),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            unset($registration['password'], $registration['password_confirmation']);
            $request->session()->put(
                self::REGISTRATION_PREFILL_SESSION,
                Crypt::encryptString(json_encode($registration, JSON_THROW_ON_ERROR))
            );
        }

        $request->session()->forget(self::PENDING_REGISTRATION_SESSION);

        return redirect()->route('register')
            ->with('status', 'Your signup details have been restored. Please re-enter your password for security.');
    }

    private function pendingRegistration(Request $request): ?array
    {
        $pending = $request->session()->get(self::PENDING_REGISTRATION_SESSION);

        return is_array($pending) ? $pending : null;
    }

    private function otpRateLimitKey(string $email): string
    {
        return 'registration-otp:' . hash('sha256', strtolower(trim($email)));
    }

    /**
     * Handle email verification link click.
     */
    public function verifyEmail(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);

        if (! $request->hasValidSignature() || ! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return redirect()->route('login')->withErrors(['email' => 'The email verification link is invalid or has expired.']);
        }

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route('login')->with('status', 'Your email address has been verified successfully! You can now log in.');
    }

    /**
     * Resend verification email to user.
     */
    public function resendVerificationEmail(Request $request)
    {
        $email = strtolower(trim($request->input('email', '')));
        $user = $email ? User::where('email', $email)->first() : Auth::user();

        if (!$user) {
            return back()->withErrors(['email' => 'We could not find an account with that email address.']);
        }

        if ($user->hasVerifiedEmail()) {
            return back()->with('status', 'Your email address is already verified.');
        }

        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(120),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );

        try {
            Mail::send('emails.verify-email', ['user' => $user, 'verifyUrl' => $verifyUrl], function ($message) use ($user) {
                $message->to($user->email)
                        ->subject('Verify Your Email Address — Employee Relationship Management');
            });
            $status = 'A new verification link has been sent to ' . $user->email;
        } catch (\Throwable $e) {
            $status = 'Verification link generated for ' . $user->email;
        }

        return back()
            ->with('status', $status)
            ->with('verifyUrl', $verifyUrl);
    }

    /**
     * API: Live email domain validation to prevent fraud.
     */
    public function verifyEmailDomain(Request $request)
    {
        $email = $request->input('email', '');
        $result = SecurityValidator::validateEmailDomain($email);

        if (!$result['valid']) {
            return $this->failureResponse($result['message'], 422, [
                'valid' => false,
                'domain'  => $result['domain'],
            ]);
        }

        return $this->successResponse($result['message'], [
            'valid' => true,
            'domain'  => $result['domain'],
        ]);
    }

    /**
     * Display the forgot password view.
     */
    public function showForgotPasswordForm(): Response|\Illuminate\Http\RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended('/dashboard');
        }

        return Inertia::render('Auth/ForgotPassword', [
            'status'   => session('status'),
            'resetUrl' => session('resetUrl'),
        ]);
    }

    /**
     * Handle sending password reset email link.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email'    => 'Please enter a valid email address.',
        ]);

        $email = strtolower(trim($request->email));
        $user = User::where('email', $email)->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'We could not find an account with that email address.',
            ]);
        }

        $token = Str::random(60);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token'      => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $resetUrl = url("/reset-password/{$token}?email=" . urlencode($user->email));

        // Attempt sending email if mailer is configured
        try {
            Mail::send('emails.reset-password', ['user' => $user, 'resetUrl' => $resetUrl], function ($message) use ($user) {
                $message->to($user->email)
                        ->subject('Reset Your Password — Employee Relationship Management');
            });
            $status = 'A password reset link has been emailed to you.';
        } catch (\Throwable $e) {
            $status = 'Password reset instructions have been generated.';
        }

        return back()
            ->with('status', $status)
            ->with('resetUrl', $resetUrl);
    }

    /**
     * Display the password reset view.
     */
    public function showResetPasswordForm(Request $request, string $token): Response|\Illuminate\Http\RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended('/dashboard');
        }

        $email = strtolower(trim($request->query('email', '')));
        $resetRecord = DB::table('password_reset_tokens')->where('email', $email)->first();
        $isValidResetToken = $resetRecord
            && (Hash::check($token, $resetRecord->token) || hash_equals((string) $resetRecord->token, $token));
        $user = $isValidResetToken ? User::where('email', $email)->first() : null;

        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $email,
            'firstName' => $user?->first_name ?? '',
            'lastName' => $user?->last_name ?? '',
        ]);
    }

    /**
     * Handle an incoming new password request.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'                 => ['required'],
            'email'                 => ['required', 'email'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ], [
            'password.required'  => 'Password is required.',
            'password.min'       => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Passwords do not match.',
        ]);

        $email = strtolower(trim($request->email));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record) {
            return back()->withErrors(['email' => 'Invalid password reset request.']);
        }

        if (!Hash::check($request->token, $record->token) && $request->token !== $record->token) {
            return back()->withErrors(['email' => 'This password reset token is invalid.']);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return back()->withErrors(['email' => 'User not found.']);
        }

        $passwordCheck = SecurityValidator::validatePassword(
            $request->password,
            $user->first_name,
            $user->last_name
        );
        if (!$passwordCheck['valid']) {
            return back()->withErrors([
                'password' => $passwordCheck['message'],
            ])->withInput();
        }

        $user->password = Hash::make($request->password);
        $user->plain_password = Crypt::encryptString($request->password);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        return redirect('/login')->with('status', 'Your password has been reset successfully! Please sign in with your new password.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
    
    public function verifyAuthEmail(Request $request)
    {
        return true;
    }
}
