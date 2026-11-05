<?php

namespace App\Http\Controllers;

use App\Http\Requests\Api\MobileLoginRequest;
use App\Http\Requests\Api\MobileRegistrationRequest;
use App\Http\Requests\Api\ResendMobileRegistrationOtpRequest;
use App\Http\Requests\Api\VerifyMobileRegistrationRequest;
use App\Mail\RegistrationOtpMail;
use App\Models\User;
use App\Repositories\ApiRegistrationRepositoryInterface;
use App\Services\SecurityValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

class ApiAuthController extends Controller
{
    private const REGISTRATION_TTL_MINUTES = 10;

    public function __construct(private ApiRegistrationRepositoryInterface $registrations) {}

    public function register(MobileRegistrationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $passwordCheck = SecurityValidator::validatePassword(
            $validated['password'],
            $validated['first_name'],
            $validated['last_name']
        );
        if (! $passwordCheck['valid']) {
            return $this->failureResponse($passwordCheck['message'], 422, [
                'errors' => ['password' => [$passwordCheck['message']]],
            ]);
        }

        $rateLimitKey = $this->otpRateLimitKey($validated['email']);
        if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            return $this->failureResponse(
                'Please wait before requesting another verification code for this email address.',
                429
            );
        }

        $otp = (string) random_int(100000, 999999);
        Mail::to($validated['email'])->send(new RegistrationOtpMail($otp));
        RateLimiter::hit($rateLimitKey, 60);

        $this->registrations->storePending(
            $validated['email'],
            $validated,
            $otp,
            self::REGISTRATION_TTL_MINUTES
        );

        return $this->successResponse(
            'A verification code has been sent to ' . $validated['email'] . '.',
            [
            'email' => $validated['email'],
            'expires_in' => self::REGISTRATION_TTL_MINUTES * 60,
            ],
            202
        );
    }

    public function verifyRegistration(VerifyMobileRegistrationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $email = $validated['email'];
        $pending = $this->registrations->findPending($email);

        if (! is_array($pending) || empty($pending['otp_hash'])) {
            return $this->failureResponse(
                'Your signup session has expired. Please submit your details again.',
                410
            );
        }

        if (! Hash::check($validated['otp'], $pending['otp_hash'])) {
            $pending['otp_attempts']++;
            if ($pending['otp_attempts'] >= 5) {
                $pending['otp_hash'] = null;
            }
            $this->registrations->updatePending($email, $pending, self::REGISTRATION_TTL_MINUTES);

            return $this->failureResponse(
                $pending['otp_hash']
                    ? 'The verification code is incorrect. Please try again.'
                    : 'Too many incorrect attempts. Request a new code to continue.',
                422
            );
        }

        $registration = $this->registrations->decryptRegistration($pending);
        $emailCheck = Validator::make($registration, [
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
        ]);
        if ($emailCheck->fails()) {
            $this->registrations->forgetPending($email);

            return $this->failureResponse(
                'This email address is already registered. Please log in.',
                422,
                [
                'errors' => $emailCheck->errors(),
                ]
            );
        }

        $user = $this->registrations->createVerifiedUser($registration);

        $this->registrations->forgetPending($email);

        return $this->tokenResponse($user, $validated['device_name'] ?? 'mobile-app', 201);
    }

    public function resendRegistrationOtp(ResendMobileRegistrationOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $email = $validated['email'];
        $pending = $this->registrations->findPending($email);

        if (! is_array($pending)) {
            return $this->failureResponse(
                'Your signup session has expired. Please submit your details again.',
                410
            );
        }

        $rateLimitKey = $this->otpRateLimitKey($email);
        if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            return $this->failureResponse(
                'Please wait before requesting another verification code.',
                429
            );
        }

        $otp = (string) random_int(100000, 999999);
        Mail::to($email)->send(new RegistrationOtpMail($otp));
        $pending['otp_hash'] = Hash::make($otp);
        $pending['otp_attempts'] = 0;
        $this->registrations->updatePending($email, $pending, self::REGISTRATION_TTL_MINUTES);
        RateLimiter::hit($rateLimitKey, 60);

        return $this->successResponse('A new verification code has been sent to ' . $email . '.');
    }

    public function login(MobileLoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return $this->failureResponse('The provided credentials do not match our records.', 401);
        }

        if ($user->dob && \Illuminate\Support\Carbon::parse($user->dob)->gt(now()->subYears(18)->endOfDay())) {
            return $this->failureResponse('You must be at least 18 years old to log in.', 403);
        }

        if ($user->status !== 'active') {
            return $this->failureResponse('Your account is deactivated. Please contact an administrator.', 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return $this->tokenResponse($user, $credentials['device_name'] ?? 'mobile-app');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->successResponse('User retrieved successfully.', [
            'data' => $request->user(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse('Logged out successfully.');
    }

    private function tokenResponse(User $user, string $deviceName, int $status = 200): JsonResponse
    {
        return $this->successResponse('Authenticated successfully.', [
            'token_type' => 'Bearer',
            'token' => $user->createToken($deviceName)->plainTextToken,
            'data' => $user,
        ], $status);
    }

    private function otpRateLimitKey(string $email): string
    {
        return 'registration-otp:' . hash('sha256', strtolower(trim($email)));
    }
}
