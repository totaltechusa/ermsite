<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id'              => $user->id,
                    'name'            => $user->name,
                    'profile_photo_url' => $user->profile_photo_url,
                    'first_name'      => $user->first_name ?: ($user->name ? explode(' ', $user->name)[0] : ''),
                    'last_name'       => $user->last_name ?: ($user->name && count(explode(' ', $user->name)) > 1 ? implode(' ', array_slice(explode(' ', $user->name), 1)) : ''),
                    'email'           => $user->email,
                    'role'            => strtolower($user->role ?? 'user'),
                    'status'          => $user->status,
                    'phone'           => $user->phone,
                    'dob'             => $user->dob,
                    'address'         => $user->address,
                    'city'            => $user->city,
                    'country'         => $user->country,
                    'nationality'     => $user->nationality,
                    'marital_status'  => $user->marital_status,
                    'family_members'  => $user->family_members,
                    'insurance'       => $user->insurance,
                    'desired_job'     => $user->desired_job,
                    'notes'           => $user->notes,
                    'total_files'     => (int) ($user->total_files ?? 0),
                    'last_login_at'   => $user->last_login_at ? $user->last_login_at->format('d/m/Y h:i A') : 'Never',
                ] : null,
            ],
            'flash' => [
                'message' => fn () => $request->session()->get('message'),
                'error' => fn () => $request->session()->get('error'),
                'success' => fn () => $request->session()->get('success'),
            ],
        ];
    }
}
