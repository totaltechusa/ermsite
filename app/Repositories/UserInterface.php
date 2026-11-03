<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserInterface
{
    /**
     * Get all users with optional filtering and sorting.
     *
     * @param array $filters
     * @return Collection
     */
    public function all(array $filters = []): Collection;

    /**
     * Get a page of users with optional filtering and sorting.
     */
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * Count matching users by status, ignoring any status filter.
     */
    public function statusCounts(array $filters = []): array;

    /**
     * Find a user by ID.
     *
     * @param int|string $id
     * @return User|null
     */
    public function findById($id): ?User;

    /**
     * Create a new user.
     *
     * @param array $data
     * @return User
     */
    public function create(array $data): User;

    /**
     * Update an existing user.
     *
     * @param int|string $id
     * @param array $data
     * @return User
     */
    public function update($id, array $data): User;

    /**
     * Delete a user.
     *
     * @param int|string $id
     * @return bool
     */
    public function delete($id): bool;

    /**
     * Toggle active/inactive status for a user.
     *
     * @param int|string $id
     * @param string|null $explicitStatus
     * @return User
     */
    public function toggleStatus($id, ?string $explicitStatus = null): User;

    /**
     * Toggle email verification for a user.
     */
    public function toggleEmailVerification($id): User;
}
