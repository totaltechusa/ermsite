<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserRepository implements UserInterface
{
    /**
     * Get all users with optional filtering and sorting.
     */
    public function all(array $filters = []): Collection
    {
        return $this->query($filters)->get();
    }

    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->query($filters)
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (User $user) {
                $plain = null;
                $raw = $user->getAttributes()['plain_password'] ?? null;
                if ($raw) {
                    try {
                        $plain = Crypt::decryptString($raw);
                    } catch (\Exception $e) {
                        $plain = null;
                    }
                }
                $user->setAttribute('plain_password', $plain);
                return $user;
            });
    }

    public function statusCounts(array $filters = []): array
    {
        unset($filters['status']);
        $counts = $this->query($filters)
            ->reorder()
            ->selectRaw("COALESCE(status, 'active') as status, COUNT(*) as aggregate")
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'all' => (int) $counts->sum(),
            'active' => (int) $counts->get('active', 0),
            'inactive' => (int) $counts->get('inactive', 0),
        ];
    }

    private function query(array $filters = []): Builder
    {
        $query = User::where('role', '!=', 'admin');

        // Search query (Global Search across user details, folders, subfolders, and files)
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('pincode', 'like', "%{$search}%")
                  ->orWhere('country_code', 'like', "%{$search}%")
                  ->orWhere('role', 'like', "%{$search}%")
                  ->orWhereHas('folders', function ($fq) use ($search) {
                      $fq->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('folders.subfolders', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('files', function ($ffq) use ($search) {
                      $ffq->where('name', 'like', "%{$search}%")
                          ->orWhere('sub_folder', 'like', "%{$search}%")
                          ->orWhere('type', 'like', "%{$search}%")
                          ->orWhere('admin_note', 'like', "%{$search}%");
                  });
            });
        }

        // Role filter
        if (!empty($filters['role']) && $filters['role'] !== 'all') {
            $query->where('role', $filters['role']);
        }

        // Status filter (active, inactive)
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $targetStatus = strtolower(trim($filters['status']));
            $query->whereRaw('LOWER(status) = ?', [$targetStatus]);
        }

        // Verified filter
        if (isset($filters['verified'])) {
            if ($filters['verified'] === true || $filters['verified'] === 'true' || $filters['verified'] === '1') {
                $query->where(function ($q) {
                    $q->whereNotNull('email_verified_at')
                      ->orWhere('status', 'active');
                });
            } elseif ($filters['verified'] === false || $filters['verified'] === 'false' || $filters['verified'] === '0') {
                $query->whereNull('email_verified_at')
                      ->where('status', '!=', 'active');
            }
        }

        // With files filter
        if (!empty($filters['with_files'])) {
            $query->where('total_files', '>', 0);
        }

        // Sorting
        $sort = $filters['sort'] ?? 'date_desc';
        switch ($sort) {
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'email_asc':
                $query->orderBy('email', 'asc');
                break;
            case 'date_desc':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        return $query;
    }

    /**
     * Find a user by ID.
     */
    public function findById($id): ?User
    {
        return User::find($id);
    }

    /**
     * Create a new user.
     */
    public function create(array $data): User
    {
        if (empty($data['name']) && (!empty($data['first_name']) || !empty($data['last_name']))) {
            $data['name'] = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        }

        if (empty($data['role'])) {
            $data['role'] = 'user';
        }

        if (empty($data['status'])) {
            $data['status'] = 'active';
        }

        $plainPwd = Str::random(12); // random readable password sent via email setup link
        $data['password']       = Hash::make($plainPwd);
        $data['plain_password'] = Crypt::encryptString($plainPwd);

        return User::create($data);
    }

    /**
     * Update an existing user.
     */
    public function update($id, array $data): User
    {
        $user = User::findOrFail($id);

        if (isset($data['first_name']) || isset($data['last_name'])) {
            $first = $data['first_name'] ?? $user->first_name;
            $last = $data['last_name'] ?? $user->last_name;
            $data['name'] = trim("{$first} {$last}");
        }

        $user->update($data);

        return $user->fresh();
    }

    /**
     * Delete a user.
     */
    public function delete($id): bool
    {
        $user = User::findOrFail($id);
        return (bool) $user->delete();
    }

    /**
     * Toggle active/inactive status for a user.
     */
    public function toggleStatus($id, ?string $explicitStatus = null): User
    {
        $user = User::findOrFail($id);

        if ($explicitStatus !== null && in_array(strtolower(trim($explicitStatus)), ['active', 'inactive'])) {
            $newStatus = strtolower(trim($explicitStatus));
        } else {
            $current = strtolower(trim((string)$user->status));
            $newStatus = ($current === 'active') ? 'inactive' : 'active';
        }

        // Direct DB update using query builder to guarantee persistence in database
        User::where('id', $id)->update(['status' => $newStatus]);

        $user->status = $newStatus;
        return $user->fresh();
    }

    public function toggleEmailVerification($id): User
    {
        $user = User::findOrFail($id);
        $user->email_verified_at = $user->email_verified_at ? null : now();
        $user->save();

        return $user->fresh();
    }
}
