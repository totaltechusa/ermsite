
<template>
    <AppLayout ref="layoutRef">
        <div class="space-y-6">
            <!-- Screen Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center space-x-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight text-[#B31942]">Manage Users</h1>
                    </div>
                    <p class="text-xs text-[#0A3161]/70 mt-0.5">Manage user accounts, roles, active/inactive statuses, and profile assignments</p>
                </div>

                <!-- API Actions: Refresh from DB -->
                <button
                    @click="fetchUsersFromApi"
                    :disabled="isLoading"
                    class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 text-xs font-semibold rounded-xl border border-[#0A3161]/25 bg-white hover:bg-[#EAF1F8] text-[#0A3161] shadow-2xs transition-colors cursor-pointer disabled:opacity-50"
                >
                    <svg :class="['w-3.5 h-3.5 text-[#0A3161]', isLoading ? 'animate-spin' : '']" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    <span>{{ isLoading ? 'Syncing...' : 'Sync with Database' }}</span>
                </button>
            </div>

            <!-- Role & Status Quick Filter Pills -->
            <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-3.5 rounded-2xl border border-gray-200/90 shadow-2xs">

                <!-- Status Filter Pills -->
                <div class="flex items-center space-x-1.5">
                    <span class="text-xs font-bold text-[#0A3161] mr-1 hidden sm:inline">Status:</span>
                    <button
                        v-for="s in statusFilters"
                        :key="s.id"
                        @click="setStatusFilter(s.id)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-bold transition-all cursor-pointer flex items-center space-x-1.5',
                            selectedStatus === s.id
                                ? (s.id === 'inactive' ? 'bg-[#B31942] text-white shadow-xs' : 'bg-[#0A3161] text-white shadow-xs')
                                : 'bg-gray-100 text-[#0A3161]/80 hover:bg-gray-200'
                        ]"
                    >
                        <span>{{ s.label }}</span>
                        <span
                            :class="[
                                'text-[10px] px-1.5 py-0.2 rounded-full font-extrabold',
                                selectedStatus === s.id
                                    ? 'bg-white/20 text-white'
                                    : 'bg-white text-[#0A3161] border border-gray-200/60'
                            ]"
                        >
                            {{ statusCounts[s.id] ?? 0 }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- 2-Column Layout (List on Left, Details/Empty State on Right) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- Left Column (5 of 12 cols): Search, Filter & Users List -->
                <div class="lg:col-span-5 bg-white border border-gray-200/90 rounded-2xl p-4 sm:p-5 shadow-2xs space-y-4">

                    <!-- Search Input with '+' Add User Button -->
                    <div class="flex items-center space-x-2.5">
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-[#0A3161]/40">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                                </svg>
                            </span>
                            <input
                                v-model="searchQuery"
                                @input="onSearchInput"
                                type="text"
                                placeholder="Search User by name, email, city..."
                                class="w-full pl-9 pr-3.5 py-2.5 text-xs sm:text-sm bg-gray-50 border border-gray-200 rounded-full text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161] transition-all"
                            >
                        </div>

                        <!-- Add User (+) Button (Positive Color = BLUE) -->
                        <button
                            @click="openCreateModal"
                            class="w-10 h-10 rounded-full bg-[#0A3161] hover:bg-[#06254A] text-white flex items-center justify-center shrink-0 shadow-xs transition-all active:scale-95 cursor-pointer"
                            title="Create User (POST /api/v1/users)"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Sort By Row -->
                    <div class="flex items-center justify-between text-xs sm:text-sm pt-1">
                        <span class="font-bold text-[#0A3161]">Sort by</span>
                        <div class="relative">
                            <select
                                v-model="sortBy"
                                @change="onSortChange"
                                class="appearance-none bg-gray-50 border border-gray-200 text-[#0A3161] text-xs font-semibold rounded-xl pl-3 pr-8 py-1.5 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161] cursor-pointer"
                            >
                                <option value="date_desc">Created Date</option>
                                <option value="name_asc">Name (A-Z)</option>
                                <option value="email_asc">Email</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-[#0A3161]/60">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Users List Container with Custom Scrollbar -->
                    <div class="space-y-2.5 max-h-[580px] overflow-y-auto pr-1.5 custom-scrollbar">
                        <div
                            v-for="user in paginatedUsers"
                            :key="user.id"
                            @click="selectUser(user)"
                            :class="[
                                'p-3 rounded-xl border transition-all cursor-pointer flex flex-col space-y-2.5 group',
                                String(selectedUser?.id) === String(user.id)
                                    ? 'bg-[#EAF1F8]/80 border-[#0A3161] shadow-xs'
                                    : 'bg-gray-50 hover:bg-gray-100/70 border-gray-200/80'
                            ]"
                        >
                            <div class="flex items-center justify-between">
                                <!-- User Avatar & Info -->
                                <div class="flex items-center space-x-3 min-w-0">
                                    <img
                                        :src="user.profile_photo_url || '/user-placeholder.svg'"
                                        :alt="`${user.name} profile photo`"
                                        class="w-10 h-10 rounded-full object-cover shrink-0 border border-gray-200"
                                    >
                                    <div class="min-w-0">
                                        <div class="flex items-center space-x-1.5">
                                            <span class="text-sm font-bold text-[#0A3161] truncate">{{ user.name }}</span>
                                            <!-- Role Badge -->
                                            <span :class="['px-2 py-0.2 rounded-full text-[10px] font-extrabold uppercase tracking-wider', getRoleBadgeClass(user.role)]">
                                                {{ user.role || 'client' }}
                                            </span>
                                            <!-- Verified Badge -->
                                            <span v-if="user.is_verified" class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20">
                                                ✓ Verified
                                            </span>
                                            <span v-else class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/20">
                                                Unverified
                                            </span>
                                        </div>
                                        <div class="text-xs text-[#0A3161]/70 truncate flex items-center space-x-1.5">
                                            <span>{{ user.email }}</span>
                                            <span v-if="user.phone" class="text-gray-400">• {{ user.country_code ? user.country_code + ' ' : '' }}{{ user.phone }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons: Edit & Delete -->
                                <div class="flex items-center space-x-1 shrink-0 ml-2">
                                    <!-- Edit Icon -->
                                    <button
                                        @click.stop="openEditModal(user)"
                                        class="p-1.5 text-[#0A3161]/60 hover:text-[#0A3161] hover:bg-white rounded-lg transition-colors cursor-pointer"
                                        title="Edit User (PUT /api/v1/users/{id})"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>

                                    <!-- Delete Icon (Negative Color = Red Trash) -->
                                    <button
                                        @click.stop="openDeleteModal(user)"
                                        class="p-1.5 text-[#B31942] hover:text-[#941334] hover:bg-[#FDF0F3] rounded-lg transition-colors cursor-pointer"
                                        title="Delete User (DELETE /api/v1/users/{id})"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Bottom Row: Active/Inactive Toggle Switch -->
                            <div class="flex items-center justify-between pt-2 border-t border-gray-200/50 text-xs">
                                <span class="text-[#0A3161]/70 font-medium text-[11px]">User Status:</span>
                                <div class="flex items-center space-x-2">
                                    <span :class="['text-[11px] font-bold', (user.status || '').toLowerCase() === 'active' ? 'text-[#0A3161]' : 'text-[#B31942]']">
                                        {{ (user.status || '').toLowerCase() === 'active' ? 'Active' : 'Inactive' }}
                                    </span>
                                    <!-- Toggle Switch Button -->
                                    <button
                                        type="button"
                                        @click.stop="toggleUserStatus(user)"
                                        :class="[
                                            'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none',
                                            (user.status || '').toLowerCase() === 'active' ? 'bg-[#0A3161]' : 'bg-gray-300'
                                        ]"
                                        :title="(user.status || '').toLowerCase() === 'active' ? 'Click to deactivate' : 'Click to activate'"
                                    >
                                        <span
                                            :class="[
                                                'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-xs ring-0 transition duration-200 ease-in-out',
                                                (user.status || '').toLowerCase() === 'active' ? 'translate-x-4' : 'translate-x-0'
                                            ]"
                                        />
                                    </button>
                                </div>
                            </div>

                            <!-- Dates: Register & Last Login -->
                            <div class="flex items-center justify-between pt-1.5 text-[10px] text-[#0A3161]/70">
                                <span>Register: <strong class="text-[#0A3161]">{{ user.registerDate || formatDate(user.created_at) }}</strong></span>
                                <span>Last Login: <strong class="text-[#0A3161]">{{ user.lastLogin || formatDate(user.last_login_at) }}</strong></span>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div v-if="filteredUsers.length === 0 && !isLoading" class="text-center py-10 text-[#0A3161]/50 text-xs">
                            No users found matching the selected filter.
                        </div>
                    </div>

                    <!-- Manage Users Pagination Bar -->
                    <div
                        v-if="filteredUsers.length > 0"
                        class="flex flex-col sm:flex-row items-center justify-between gap-2.5 pt-3 border-t border-gray-100 text-xs"
                    >
                        <div class="text-[11px] font-semibold text-[#0A3161]/70">
                            {{ startUserIndex }}-{{ endUserIndex }} of {{ totalUsersCount }}
                        </div>

                        <div class="flex items-center space-x-1">
                            <button
                                type="button"
                                :disabled="usersCurrentPage === 1"
                                @click="fetchUsersFromApi(usersCurrentPage - 1)"
                                class="px-2 py-1 rounded-lg text-xs font-bold transition-all"
                                :class="usersCurrentPage === 1 ? 'text-gray-300 cursor-not-allowed' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200 cursor-pointer'"
                            >
                                ‹ Prev
                            </button>

                            <template v-for="page in visibleUserPages" :key="page">
                                <span v-if="page === '...'" class="px-1 text-xs text-gray-400">...</span>
                                <button
                                    v-else
                                    type="button"
                                    @click="fetchUsersFromApi(page)"
                                    class="w-6 h-6 rounded-lg text-[11px] font-bold transition-all cursor-pointer flex items-center justify-center"
                                    :class="usersCurrentPage === page ? 'bg-[#0A3161] text-white shadow-xs' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200'"
                                >
                                    {{ page }}
                                </button>
                            </template>

                            <button
                                type="button"
                                :disabled="usersCurrentPage === totalUserPages"
                                @click="fetchUsersFromApi(usersCurrentPage + 1)"
                                class="px-2 py-1 rounded-lg text-xs font-bold transition-all"
                                :class="usersCurrentPage === totalUserPages ? 'text-gray-300 cursor-not-allowed' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200 cursor-pointer'"
                            >
                                Next ›
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right Column (7 of 12 cols): Selected User Details OR Empty Placeholder -->
                <div class="lg:col-span-7 bg-white border border-gray-200/90 rounded-2xl p-6 sm:p-7 shadow-2xs min-h-[580px] flex flex-col justify-center">

                    <!-- State 1: When NO User is Selected -->
                    <div v-if="!selectedUser" class="flex flex-col items-center justify-center text-center py-16 px-4">
                        <div class="w-16 h-16 rounded-full bg-[#EAF1F8] text-[#0A3161] flex items-center justify-center mb-4 shadow-2xs">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-[#B31942] mb-1">Select a User</h2>
                        <p class="text-xs sm:text-sm text-[#0A3161]/70 max-w-sm">
                            Choose a user from the list on the left to view, manage their profile, role, status toggle, and folder records.
                        </p>
                    </div>

                    <!-- State 2: When a User IS Selected -->
                    <div v-else class="space-y-6 flex-1 flex flex-col">
                        <!-- User Header Banner -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-5 border-b border-gray-100 gap-4">
                            <div class="flex items-center space-x-3.5">
                                <img
                                    :src="selectedUser.profile_photo_url || '/user-placeholder.svg'"
                                    :alt="`${selectedUser.name} profile photo`"
                                    class="w-13 h-13 rounded-full object-cover shrink-0 border border-gray-200 shadow-xs"
                                >
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <h2 class="text-xl font-extrabold text-[#B31942]">{{ selectedUser.name }}</h2>
                                        <!-- Role Badge -->
                                        <span :class="['px-2.5 py-0.5 rounded-full text-xs font-extrabold uppercase tracking-wider', getRoleBadgeClass(selectedUser.role)]">
                                            {{ selectedUser.role || 'client' }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-[#0A3161]/70 font-medium mt-0.5">
                                        {{ selectedUser.email }} • {{ selectedUser.phone || 'No phone provided' }}
                                    </div>
                                </div>
                            </div>

                            <!-- Header Actions -->
                            <div class="flex items-center space-x-2.5">
                                <!-- Status Toggle Control -->
                                <div class="flex items-center space-x-2 bg-gray-50 px-3 py-1.5 rounded-xl border border-gray-200">
                                    <span :class="['text-xs font-bold', (selectedUser.status || '').toLowerCase() === 'active' ? 'text-[#0A3161]' : 'text-[#B31942]']">
                                        {{ (selectedUser.status || '').toLowerCase() === 'active' ? 'Active' : 'Inactive' }}
                                    </span>
                                    <button
                                        type="button"
                                        @click="toggleUserStatus(selectedUser)"
                                        :class="[
                                            'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none',
                                            (selectedUser.status || '').toLowerCase() === 'active' ? 'bg-[#0A3161]' : 'bg-gray-300'
                                        ]"
                                    >
                                        <span
                                            :class="[
                                                'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-xs ring-0 transition duration-200 ease-in-out',
                                                (selectedUser.status || '').toLowerCase() === 'active' ? 'translate-x-4' : 'translate-x-0'
                                            ]"
                                        />
                                    </button>
                                </div>

                                <Link
                                    :href="`/directories?userId=${selectedUser.id}&file=false`"
                                    class="inline-flex items-center space-x-1.5 px-3 py-1.5 text-xs font-bold bg-[#0A3161] hover:bg-[#06254A] text-white rounded-xl shadow-xs transition-colors cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                    <span>Folders</span>
                                </Link>

                                <button
                                    @click="openEditModal(selectedUser)"
                                    class="inline-flex items-center space-x-1 px-3 py-1.5 text-xs font-bold border border-[#0A3161]/25 text-[#0A3161] hover:bg-[#EAF1F8] rounded-xl transition-colors cursor-pointer"
                                >
                                    <span>Edit</span>
                                </button>
                            </div>
                        </div>

                        <!-- User Details Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Role</span>
                                <span class="font-bold text-[#0A3161] text-sm capitalize">{{ selectedUser.role || 'client' }}</span>
                            </div>
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Status</span>
                                <span :class="['font-bold text-sm capitalize', (selectedUser.status || '').toLowerCase() === 'active' ? 'text-[#0A3161]' : 'text-[#B31942]']">
                                    {{ selectedUser.status || 'active' }}
                                </span>
                            </div>
                            <!-- Phone with Country Code -->
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Phone Number</span>
                                <span class="font-bold text-[#0A3161] text-sm">
                                    {{ selectedUser.country_code ? selectedUser.country_code + ' ' : '' }}{{ selectedUser.phone || 'Not provided' }}
                                </span>
                            </div>
                            <!-- City, Pincode & Country -->
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Location & Pincode</span>
                                <span class="font-bold text-[#0A3161] text-sm">
                                    {{ selectedUser.city || 'Zurich' }}{{ selectedUser.pincode ? ' (' + selectedUser.pincode + ')' : '' }}, {{ selectedUser.country || 'Switzerland' }}
                                </span>
                            </div>
                            <!-- Email Verification with Admin Toggle Action -->
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100 flex items-center justify-between sm:col-span-2">
                                <div>
                                    <span class="text-[#0A3161]/60 block font-medium">Email Verification</span>
                                    <div class="flex items-center space-x-2 mt-0.5">
                                        <span :class="['font-bold text-sm flex items-center space-x-1', selectedUser.is_verified ? 'text-[#0A3161]' : 'text-[#B31942]']">
                                            <span>{{ selectedUser.is_verified ? '✓ Verified Email' : '⚠ Unverified Email' }}</span>
                                        </span>
                                        <span class="text-[11px] text-gray-400">({{ selectedUser.email }})</span>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="toggleUserVerify(selectedUser)"
                                    :disabled="isTogglingVerify"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors cursor-pointer shrink-0 disabled:opacity-50"
                                    :class="selectedUser.is_verified
                                        ? 'border-gray-200 text-gray-600 hover:bg-gray-100'
                                        : 'border-[#0A3161]/30 bg-[#EAF1F8] text-[#0A3161] hover:bg-[#0A3161] hover:text-white shadow-2xs'"
                                >
                                    {{ isTogglingVerify ? 'Updating...' : (selectedUser.is_verified ? 'Revoke Verification' : 'Mark as Verified') }}
                                </button>
                            </div>
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Date of Birth</span>
                                <span class="font-bold text-[#0A3161] text-sm">{{ selectedUser.dob || 'Not provided' }}</span>
                            </div>
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Nationality</span>
                                <span class="font-bold text-[#0A3161] text-sm">{{ selectedUser.nationality || 'Swiss' }}</span>
                            </div>
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Marital Status</span>
                                <span class="font-bold text-[#0A3161] text-sm">{{ selectedUser.marital_status || 'Single' }}</span>
                            </div>
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Desired Job / Occupation</span>
                                <span class="font-bold text-[#0A3161] text-sm">{{ selectedUser.desired_job || 'Not specified' }}</span>
                            </div>
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Insurance Info</span>
                                <span class="font-bold text-[#0A3161] text-sm">{{ selectedUser.insurance || 'Health insurance' }}</span>
                            </div>
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Registered Date</span>
                                <span class="font-bold text-[#0A3161] text-sm">{{ selectedUser.registerDate || formatDate(selectedUser.created_at) }}</span>
                            </div>
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-[#0A3161]/60 block font-medium">Last Login Date</span>
                                <span class="font-bold text-[#0A3161] text-sm">{{ selectedUser.lastLogin || formatDate(selectedUser.last_login_at) }}</span>
                            </div>

                            <!-- Admin-only: Password field -->
                            <div v-if="selectedUser.plain_password" class="p-3 bg-[#FDF0F3] rounded-xl border border-[#B31942]/20 sm:col-span-2">
                                <span class="text-[#B31942]/80 block font-medium text-xs mb-1.5">Login Password</span>
                                <div class="flex items-center justify-between gap-2 bg-white border border-[#B31942]/15 rounded-lg px-3 py-2">
                                    <span class="font-bold text-[#0A3161] text-sm font-mono tracking-widest select-all">
                                        {{ selectedUser.plain_password }}
                                    </span>
                                    <button
                                        type="button"
                                        @click="copyPassword(selectedUser.plain_password)"
                                        class="shrink-0 inline-flex items-center gap-1 text-[10px] font-bold text-[#0A3161] border border-[#0A3161]/20 px-2.5 py-1 rounded-lg hover:bg-[#EAF1F8] transition-colors cursor-pointer"
                                        title="Copy password"
                                    >
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                        </svg>
                                        Copy
                                    </button>
                                </div>
                            </div>
                            <div v-else class="p-3 bg-[#EAF1F8]/60 rounded-xl border border-[#0A3161]/10 sm:col-span-2">
                                <span class="text-[#0A3161]/60 block font-medium text-xs">Login Password</span>
                                <span class="text-[#0A3161]/40 text-xs italic">Not available — user set password via email link</span>
                            </div>
                        </div>

                        <!-- ── User Folders & Subfolders Summary ─────────────────────────── -->
                        <div class="mt-5">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-sm font-extrabold text-[#0A3161]">Folders & Subfolders</h3>
                                <a
                                    :href="`/directories?userId=${selectedUser.id}&file=false`"
                                    class="text-xs font-bold text-[#B31942] hover:underline"
                                >View All →</a>
                            </div>

                            <!-- Loading state -->
                            <div v-if="isFolderSummaryLoading" class="flex items-center space-x-2 py-4 text-xs text-[#0A3161]/60">
                                <svg class="animate-spin h-4 w-4 text-[#0A3161]" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span>Loading folders...</span>
                            </div>

                            <!-- Empty state -->
                            <div v-else-if="!isFolderSummaryLoading && userFolderSummary.length === 0"
                                class="py-5 text-center text-xs text-[#0A3161]/50 bg-gray-50 rounded-xl border border-gray-100">
                                No folders yet for this user.
                            </div>

                            <!-- Folder list with subfolder chips -->
                            <div v-else class="space-y-2">
                                <div
                                    v-for="folder in userFolderSummary"
                                    :key="folder.id"
                                    class="p-3 bg-[#EAF1F8]/50 rounded-xl border border-[#0A3161]/10"
                                >
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center space-x-2">
                                            <svg class="w-4 h-4 text-[#0A3161] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                            </svg>
                                            <span class="text-xs font-bold text-[#0A3161]">{{ folder.name }}</span>
                                        </div>
                                        <span class="text-[11px] font-semibold text-[#0A3161]/60 bg-white border border-[#0A3161]/15 px-2 py-0.5 rounded-full">
                                            {{ folder.fileCount }} file{{ folder.fileCount !== 1 ? 's' : '' }}
                                        </span>
                                    </div>
                                    <!-- Subfolder chips -->
                                    <div v-if="folder.subFolders && folder.subFolders.length > 0" class="flex flex-wrap gap-1.5 mt-1.5">
                                        <span
                                            v-for="sub in folder.subFolders"
                                            :key="sub"
                                            class="inline-flex items-center space-x-1 px-2 py-0.5 text-[10px] font-semibold bg-white border border-[#0A3161]/20 text-[#0A3161] rounded-full"
                                        >
                                            <svg class="w-2.5 h-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                            <span>{{ sub }}</span>
                                        </span>
                                    </div>
                                    <div v-else class="text-[10px] text-[#0A3161]/40 mt-1">No subfolders</div>
                                </div>
                            </div>
                        </div>
                        <!-- ── End Folders & Subfolders Summary ───────────────────────────── -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Create & Edit User Modal -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4 overflow-y-auto animate-in fade-in duration-200"
        >
            <div class="bg-white rounded-3xl max-w-3xl w-full p-6 sm:p-8 shadow-2xl border border-gray-100 my-8 max-h-[90vh] overflow-y-auto">
                <!-- Modal Header -->
                <div class="flex items-start justify-between pb-4 border-b border-gray-100 mb-5">
                    <div>
                        <h3 class="text-xl font-extrabold text-[#B31942]">
                            {{ isEditing ? 'Edit User' : 'Create User' }}
                        </h3>
                    </div>
                    <button
                        @click="showModal = false"
                        class="p-1.5 text-[#0A3161]/50 hover:text-[#B31942] rounded-xl hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Form Fields -->
                <form @submit.prevent="submitUserForm" novalidate class="space-y-4 text-xs sm:text-sm">
                    <div class="flex items-center gap-4 rounded-xl border border-gray-200 bg-gray-50/70 p-3">
                        <img
                            :src="profilePhotoPreview"
                            :alt="`${formData.first_name || 'User'} profile photo preview`"
                            class="h-16 w-16 shrink-0 rounded-full border border-gray-200 object-cover"
                        >
                        <div class="min-w-0 flex-1">
                            <label class="mb-1 block font-semibold text-[#0A3161]">Profile Photo</label>
                            <input
                                ref="profilePhotoInput"
                                type="file"
                                accept="image/*"
                                @change="onProfilePhotoSelected"
                                class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0A3161] file:px-3 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-[#06254A]"
                            >
                            <p class="mt-1 text-[11px] text-gray-500">Optional. JPG, PNG, GIF, or WEBP up to 2 MB.</p>
                            <p v-if="formErrors.profile_photo" class="mt-1 text-[11px] font-semibold text-[#B31942]">
                                {{ formErrors.profile_photo }}
                            </p>
                        </div>
                    </div>

                    <!-- Row 1: First Name & Last Name (Role & Status removed per requirements) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">First Name *</label>
                            <input
                                v-model="formData.first_name"
                                type="text"
                                maxlength="100"
                                placeholder="Enter first name"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] transition-all"
                            >
                        </div>
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">Last Name *</label>
                            <input
                                v-model="formData.last_name"
                                type="text"
                                maxlength="100"
                                placeholder="Enter last name"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] transition-all"
                            >
                        </div>
                    </div>

                    <!-- Row 2: Email & Phone with Country Code -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block font-semibold text-[#0A3161]">Email *</label>
                                <span v-if="isCheckingDomain" class="text-[11px] text-[#0A3161] flex items-center space-x-1">
                                    <svg class="animate-spin h-3 w-3 text-[#0A3161]" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                    <span>Verifying...</span>
                                </span>
                            </div>
                            <input
                                v-model="formData.email"
                                type="email"
                                maxlength="100"
                                placeholder="Enter email address"
                                :class="[
                                    'w-full px-3.5 py-2.5 bg-gray-50 border rounded-xl text-[#0A3161] transition-all',
                                    formErrors.email
                                        ? 'border-[#B31942] focus:ring-2 focus:ring-[#B31942]/20 focus:border-[#B31942]'
                                        : 'border-gray-200 placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161]'
                                ]"
                            >
                            <span v-if="formErrors.email" class="text-xs font-bold text-[#B31942] mt-1.5 flex items-center space-x-1">
                                <svg class="w-3.5 h-3.5 text-[#B31942] shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                                <span>{{ formErrors.email }}</span>
                            </span>
                        </div>
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">Phone Number</label>
                            <div class="flex items-stretch rounded-xl border border-gray-200 bg-gray-50 focus-within:bg-white focus-within:border-[#0A3161] focus-within:ring-2 focus-within:ring-[#0A3161]/25 transition-all overflow-hidden">
                                <!-- Country Code Select attached directly inside left side of input -->
                                <div class="relative flex items-center bg-gray-100/80 border-r border-gray-200 shrink-0">
                                    <select
                                        v-model="formData.country_code"
                                        class="h-full pl-2.5 pr-6 py-2.5 bg-transparent text-[#0A3161] font-bold text-xs outline-none cursor-pointer appearance-none"
                                        aria-label="Country Code"
                                    >
                                        <option v-for="c in countryCodes" :key="c.code + (c.name || '')" :value="c.code">
                                            {{ c.name ? `${c.code} (${c.name})` : c.code }}
                                        </option>
                                    </select>
                                    <div class="absolute inset-y-0 right-1.5 flex items-center pointer-events-none text-gray-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <polyline points="6 9 12 15 18 9"></polyline>
                                        </svg>
                                    </div>
                                </div>
                                <!-- Phone Input attached directly on right side -->
                                <input
                                    v-model="formData.phone"
                                    @input="formData.phone = formData.phone.replace(/\D/g, '').slice(0, 11)"
                                    type="tel"
                                    inputmode="numeric"
                                    maxlength="11"
                                    placeholder="555-0123"
                                    class="w-full px-3 py-2.5 bg-transparent text-[#0A3161] placeholder-[#0A3161]/40 outline-none text-xs sm:text-sm"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Row 3: Date of Birth & Address -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">Date of Birth {{ isEditing ? '' : '*' }}</label>
                            <input
                                v-model="formData.dob"
                                type="date"
                                :max="maxDob"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] transition-all"
                            >
                            <p v-if="formErrors.dob" class="mt-1 text-[11px] font-semibold text-[#B31942]">{{ formErrors.dob }}</p>
                        </div>
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">Address</label>
                            <input
                                v-model="formData.address"
                                type="text"
                                placeholder="Enter street address"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] transition-all"
                            >
                        </div>
                    </div>

                    <!-- Row 4: City, Pincode & Country -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">City</label>
                            <input
                                v-model="formData.city"
                                type="text"
                                placeholder="Enter city"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] transition-all"
                            >
                        </div>
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">Pincode</label>
                            <input
                                v-model="formData.pincode"
                                type="text"
                                maxlength="10"
                                inputmode="text"
                                autocomplete="postal-code"
                                placeholder="e.g. A1B2C"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] transition-all"
                            >
                        </div>
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">Country</label>
                            <input
                                v-model="formData.country"
                                type="text"
                                placeholder="Enter country"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] transition-all"
                            >
                        </div>
                    </div>

                    <!-- Row 5: Family Members & Nationality -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">Family Members</label>
                            <input
                                v-model="formData.family_members"
                                type="number"
                                placeholder="Enter family members count"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] transition-all"
                            >
                        </div>
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">Nationality</label>
                            <input
                                v-model="formData.nationality"
                                type="text"
                                placeholder="Enter nationality"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] transition-all"
                            >
                        </div>
                    </div>

                    <!-- Row 6: Insurance Type & Marital Status -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">Insurance Type</label>
                            <input
                                v-model="formData.insurance"
                                type="text"
                                placeholder="Enter insurance type"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] transition-all"
                            >
                        </div>
                        <div>
                            <label class="block font-semibold text-[#0A3161] mb-1">Marital Status</label>
                            <select
                                v-model="formData.marital_status"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] font-medium focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] cursor-pointer transition-all"
                            >
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Divorced">Divorced</option>
                                <option value="Widowed">Widowed</option>
                            </select>
                        </div>
                    </div>

                    <!-- Modal Actions: Cancel (Negative = Red) & Submit (Positive = Blue) -->
                    <div class="flex items-center justify-end space-x-3 pt-5 border-t border-gray-100">
                        <button
                            type="button"
                            @click="showModal = false"
                            class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border border-[#B31942]/30 text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isSubmitting"
                            class="inline-flex items-center space-x-2 px-6 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50"
                        >
                            <svg v-if="isSubmitting" class="w-4 h-4 animate-spin text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10" stroke-width="4" class="opacity-25"></circle>
                                <path fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                            </svg>
                            <span>{{ isSubmitting ? 'Saving...' : (isEditing ? 'Save Changes' : 'Create User') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Custom Delete User Confirmation Modal (Replaces browser alert) -->
        <div
            v-if="showDeleteModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4 animate-in fade-in duration-200"
        >
            <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl border border-gray-100 text-center">
                <!-- Danger Trash Icon -->
                <div class="w-14 h-14 rounded-full bg-[#FDF0F3] text-[#B31942] flex items-center justify-center mx-auto mb-4 border border-[#B31942]/20 shadow-xs">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                </div>

                <h3 class="text-xl font-extrabold text-[#B31942] mb-2">Delete User Confirmation</h3>
                <p class="text-xs sm:text-sm text-[#0A3161] mb-6">
                    Are you sure you want to delete user <span class="font-bold underline decoration-[#B31942]">"{{ userToDelete?.name }}"</span>? This action cannot be undone.
                </p>

                <!-- Action Buttons: Cancel & Confirm Delete -->
                <div class="flex items-center justify-center space-x-3">
                    <button
                        type="button"
                        @click="showDeleteModal = false"
                        class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border border-[#0A3161]/25 text-[#0A3161] hover:bg-[#EAF1F8] transition-colors cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="confirmDeleteUser"
                        :disabled="isDeleting"
                        class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#B31942] hover:bg-[#941334] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50"
                    >
                        <svg v-if="isDeleting" class="w-4 h-4 animate-spin text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10" stroke-width="4" class="opacity-25"></circle>
                            <path fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ isDeleting ? 'Deleting...' : 'Delete User' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import { COUNTRY_CODES } from '@/constants/countryCodes';

const props = defineProps({
    initialUsers: {
        type: Array,
        default: () => []
    },
    usersPagination: {
        type: Object,
        default: () => ({ current_page: 1, last_page: 1, per_page: 6, total: 0, from: null, to: null })
    },
    userCounts: {
        type: Object,
        default: () => ({ all: 0, active: 0, inactive: 0 })
    }
});

const layoutRef = ref(null);
const users = ref([...props.initialUsers]);
const selectedUser = ref(users.value.length > 0 ? users.value[0] : null);
const usersPagination = ref({ ...props.usersPagination });
const usersCurrentPage = ref(usersPagination.value.current_page || 1);
const usersPerPage = ref(usersPagination.value.per_page || 6);
const apiStatusCounts = ref({ ...props.userCounts });

function copyPassword(pwd) {
    if (!pwd) return;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(pwd).then(() => {
            layoutRef.value?.triggerToast('✓ Password copied to clipboard!');
        }).catch(() => {
            fallbackCopy(pwd);
        });
    } else {
        fallbackCopy(pwd);
    }
}

function fallbackCopy(text) {
    const el = document.createElement('textarea');
    el.value = text;
    el.style.position = 'fixed';
    el.style.opacity = '0';
    document.body.appendChild(el);
    el.focus();
    el.select();
    try {
        document.execCommand('copy');
        layoutRef.value?.triggerToast('✓ Password copied to clipboard!');
    } catch {
        layoutRef.value?.triggerToast('Could not copy — please select and copy manually.');
    }
    document.body.removeChild(el);
}

function formatDate(dateStr) {
    if (!dateStr) return 'Never';
    try {
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        return d.toLocaleDateString('en-GB') + ' ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } catch {
        return dateStr;
    }
}

const searchQuery = ref('');
const sortBy = ref('date_desc');
const selectedRole = ref('all');
const selectedStatus = ref('all');
const isLoading = ref(false);
const isSubmitting = ref(false);

const statusFilters = [
    { id: 'all', label: 'All' },
    { id: 'active', label: 'Active' },
    { id: 'inactive', label: 'Inactive' },
];

const statusCounts = computed(() => apiStatusCounts.value);

const filteredUsers = computed(() => {
    return users.value;
});

// -------------------------------------------------------------
// USERS PAGINATION
// -------------------------------------------------------------
const totalUsersCount = computed(() => usersPagination.value.total || 0);
const totalUserPages = computed(() => usersPagination.value.last_page || 1);
const paginatedUsers = computed(() => filteredUsers.value);

const startUserIndex = computed(() => {
    return usersPagination.value.from || 0;
});

const endUserIndex = computed(() => {
    return usersPagination.value.to || 0;
});

const visibleUserPages = computed(() => {
    const total = totalUserPages.value;
    const current = usersCurrentPage.value;
    if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
    const pages = [];
    if (current <= 4) {
        pages.push(1, 2, 3, 4, 5, '...', total);
    } else if (current >= total - 3) {
        pages.push(1, '...', total - 4, total - 3, total - 2, total - 1, total);
    } else {
        pages.push(1, '...', current - 1, current, current + 1, '...', total);
    }
    return pages;
});

// ── Folder & Subfolder Summary for selected user ─────────────────────────
const userFolderSummary = ref([]);
const isFolderSummaryLoading = ref(false);

async function loadFolderSummary(userId) {
    if (!userId) { userFolderSummary.value = []; return; }
    isFolderSummaryLoading.value = true;
    try {
        const res = await axios.get(`/api/v1/users/${userId}/folders-files`);
        if (res.data?.status === 'success') {
            const folders = res.data.folders || [];
            const filesMap = res.data.filesMap || {};
            // Build per-folder subfolder list
            userFolderSummary.value = folders.map((folder, index) => {
                const folderFiles = Array.isArray(filesMap)
                    ? (filesMap[index] || [])
                    : (filesMap[folder.id] || filesMap[String(folder.id)] || []);
                const subFolders = [...new Set(
                    folderFiles
                        .map(f => f.subFolder || f.sub_folder)
                        .filter(s => s && s.trim())
                )];
                return { ...folder, subFolders };
            });
        } else {
            userFolderSummary.value = [];
        }
    } catch {
        userFolderSummary.value = [];
    } finally {
        isFolderSummaryLoading.value = false;
    }
}

watch(selectedUser, (newUser) => {
    loadFolderSummary(newUser?.id);
}, { immediate: true });

function setStatusFilter(status) {
    selectedStatus.value = status;
    fetchUsersFromApi(1);
}

function getRoleBadgeClass(role) {
    switch (role?.toLowerCase()) {
        case 'admin':
            return 'bg-[#B31942]/15 text-[#B31942] border border-[#B31942]/30';
        case 'consultant':
            return 'bg-blue-50 text-blue-700 border border-blue-200';
        case 'promoter':
            return 'bg-purple-50 text-purple-700 border border-purple-200';
        case 'client':
        default:
            return 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20';
    }
}

// API: Fetch users from GET /api/v1/users
async function fetchUsersFromApi(page = 1) {
    isLoading.value = true;
    try {
        const response = await axios.get('/api/v1/users', {
            params: {
                search: searchQuery.value,
                status: selectedStatus.value,
                sort: sortBy.value,
                page,
                per_page: usersPerPage.value
            }
        });
        if (response.data?.status === 'success') {
            users.value = response.data.data;
            usersPagination.value = response.data.pagination;
            usersCurrentPage.value = response.data.pagination.current_page;
            apiStatusCounts.value = response.data.counts;
            if (selectedUser.value) {
                const refreshed = users.value.find(u => u.id === selectedUser.value.id);
                if (refreshed) {
                    selectedUser.value = refreshed;
                } else if (users.value.length > 0) {
                    selectedUser.value = users.value[0];
                } else {
                    selectedUser.value = null;
                }
            } else if (users.value.length > 0) {
                selectedUser.value = users.value[0];
            }
        }
    } catch (error) {
        console.error('Error fetching users:', error);
        layoutRef.value?.triggerToast('Failed to fetch users from API');
    } finally {
        isLoading.value = false;
    }
}

let searchDebounceTimer = null;
function onSearchInput() {
    clearTimeout(searchDebounceTimer);
    usersCurrentPage.value = 1;
    searchDebounceTimer = setTimeout(() => {
        fetchUsersFromApi(1);
    }, 250);
}

function onSortChange() {
    fetchUsersFromApi(1);
}

async function selectUser(user) {
    selectedUser.value = user;
    // Fetch full user detail including decrypted password for admin
    try {
        const res = await axios.get(`/api/v1/users/${user.id}`);
        if (res.data?.status === 'success' && res.data?.data?.data) {
            selectedUser.value = { ...user, ...res.data.data.data };
        }
    } catch (e) {
        // silently ignore — basic user data already shown from list
    }
}

function getInitials(name) {
    if (!name) return 'U';
    const parts = name.trim().split(' ');
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return name.slice(0, 2).toUpperCase();
}

// API: Toggle User Active / Inactive Status (Synchronized directly with database)
async function toggleUserStatus(targetUser) {
    if (!targetUser || !targetUser.id) return;
    const userId = targetUser.id;
    const current = String(targetUser.status || 'active').toLowerCase();
    const targetStatus = current === 'active' ? 'inactive' : 'active';

    // 1. Immediate UI update across all references
    targetUser.status = targetStatus;
    const foundInList = users.value.find(u => String(u.id) === String(userId));
    if (foundInList) {
        foundInList.status = targetStatus;
    }
    if (selectedUser.value && String(selectedUser.value.id) === String(userId)) {
        selectedUser.value.status = targetStatus;
    }

    try {
        // Send explicit desired status with POST and _method: 'PATCH' to update directly in DB
        const response = await axios.post(`/api/v1/users/${userId}/toggle-status`, {
            status: targetStatus,
            _method: 'PATCH',
        });

        if (response.data?.status === 'success' && response.data?.data) {
            const confirmedStatus = String(response.data.data.status || targetStatus).toLowerCase();
            targetUser.status = confirmedStatus;
            if (foundInList) foundInList.status = confirmedStatus;
            if (selectedUser.value && String(selectedUser.value.id) === String(userId)) {
                selectedUser.value.status = confirmedStatus;
            }
            layoutRef.value?.triggerToast(`User status set to ${confirmedStatus.toUpperCase()}`);
        } else {
            throw new Error(response.data?.message || 'Server error');
        }
    } catch (error) {
        console.warn('POST toggle-status failed, attempting direct update:', error);
        // Fallback: update via PUT /api/v1/users/{id}
        try {
            const fallbackRes = await axios.put(`/api/v1/users/${userId}`, {
                status: targetStatus,
                first_name: targetUser.first_name || (targetUser.name ? targetUser.name.split(' ')[0] : 'User'),
                last_name: targetUser.last_name || (targetUser.name ? targetUser.name.split(' ').slice(1).join(' ') : ''),
                email: targetUser.email,
            });
            if (fallbackRes.data?.status === 'success') {
                const confirmedStatus = String(fallbackRes.data.data.status || targetStatus).toLowerCase();
                targetUser.status = confirmedStatus;
                if (foundInList) foundInList.status = confirmedStatus;
                if (selectedUser.value && String(selectedUser.value.id) === String(userId)) {
                    selectedUser.value.status = confirmedStatus;
                }
                layoutRef.value?.triggerToast(`User status set to ${confirmedStatus.toUpperCase()}`);
                return;
            }
        } catch (fallbackErr) {
            console.error('All status update attempts failed:', fallbackErr);
        }

        // Rollback only if completely failed
        targetUser.status = current;
        if (foundInList) foundInList.status = current;
        if (selectedUser.value && String(selectedUser.value.id) === String(userId)) {
            selectedUser.value.status = current;
        }
        layoutRef.value?.triggerToast('Failed to update user status in database');
    }
}

const countryCodes = COUNTRY_CODES;

const isTogglingVerify = ref(false);
async function toggleUserVerify(user) {
    if (!user || !user.id) return;
    isTogglingVerify.value = true;
    try {
        const res = await axios.post(`/api/v1/users/${user.id}/toggle-verify`, {
            _method: 'PATCH',
        });
        if (res.data?.status === 'success') {
            user.is_verified = res.data.data.is_verified;
            user.email_verified_at = res.data.data.email_verified_at;
            const found = users.value.find(u => u.id === user.id);
            if (found) {
                found.is_verified = res.data.data.is_verified;
                found.email_verified_at = res.data.data.email_verified_at;
            }
            layoutRef.value?.triggerToast(res.data.message);
        }
    } catch (e) {
        layoutRef.value?.triggerToast('Failed to update email verification status');
    } finally {
        isTogglingVerify.value = false;
    }
}

// Modal State & Form Data
const showModal = ref(false);
const isEditing = ref(false);
const editingUserId = ref(null);
const formErrors = ref({});
const profilePhotoInput = ref(null);
const selectedProfilePhoto = ref(null);
const profilePhotoPreview = ref('/user-placeholder.svg');
let profilePhotoPreviewUrl = null;

// Domain verification state
const isCheckingDomain = ref(false);

const now = new Date();
now.setFullYear(now.getFullYear() - 18);
const maxDob = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;

// Custom Delete Confirmation Modal State
const showDeleteModal = ref(false);
const userToDelete = ref(null);
const isDeleting = ref(false);

const formData = ref({
    role: 'user',
    status: 'active',
    first_name: '',
    last_name: '',
    email: '',
    country_code: '+1',
    phone: '',
    pincode: '',
    dob: '',
    address: '',
    city: '',
    country: '',
    family_members: 1,
    nationality: '',
    insurance: '',
    marital_status: 'Single',
});

function openCreateModal() {
    resetProfilePhoto();
    isEditing.value = false;
    editingUserId.value = null;
    formErrors.value = {};
    formData.value = {
        role: selectedRole.value !== 'all' ? selectedRole.value : 'user',
        status: 'active',
        first_name: '',
        last_name: '',
        email: '',
        country_code: '+1',
        phone: '',
        pincode: '',
        dob: '',
        address: '',
        city: '',
        country: '',
        family_members: 1,
        nationality: '',
        insurance: '',
        marital_status: 'Single',
    };
    showModal.value = true;
}

function openEditModal(user) {
    resetProfilePhoto(user.profile_photo_url || '/user-placeholder.svg');
    isEditing.value = true;
    editingUserId.value = user.id;
    formErrors.value = {};
    formData.value = {
        role: user.role || 'user',
        status: user.status || 'active',
        first_name: user.first_name || (user.name ? user.name.split(' ')[0] : ''),
        last_name: user.last_name || (user.name ? user.name.split(' ').slice(1).join(' ') : ''),
        email: user.email || '',
        country_code: user.country_code || '+1',
        phone: user.phone || '',
        pincode: user.pincode || '',
        dob: user.dob || '',
        address: user.address || '',
        city: user.city || '',
        country: user.country || '',
        family_members: user.family_members || 1,
        nationality: user.nationality || '',
        insurance: user.insurance || '',
        marital_status: user.marital_status || 'Single',
        desired_job: user.desired_job || '',
    };
    showModal.value = true;
}

function resetProfilePhoto(preview = '/user-placeholder.svg') {
    if (profilePhotoPreviewUrl) {
        URL.revokeObjectURL(profilePhotoPreviewUrl);
        profilePhotoPreviewUrl = null;
    }
    selectedProfilePhoto.value = null;
    profilePhotoPreview.value = preview;
    if (profilePhotoInput.value) profilePhotoInput.value.value = '';
}

function onProfilePhotoSelected(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    selectedProfilePhoto.value = file;
    if (profilePhotoPreviewUrl) URL.revokeObjectURL(profilePhotoPreviewUrl);
    profilePhotoPreviewUrl = URL.createObjectURL(file);
    profilePhotoPreview.value = profilePhotoPreviewUrl;
    formErrors.value.profile_photo = '';
}

// Open Custom Delete Confirmation Modal
function openDeleteModal(user) {
    userToDelete.value = user;
    showDeleteModal.value = true;
}

// API: Save User (POST /api/v1/users or PUT /api/v1/users/{id})
async function submitUserForm() {
    formErrors.value = {};

    // Quick validation
    const fn = (formData.value.first_name || '').trim();
    if (!fn) {
        layoutRef.value?.triggerToast('First name is required');
        return;
    }
    if (/^[0-9]/.test(fn)) {
        layoutRef.value?.triggerToast('First name cannot start with a number');
        return;
    }
    const ln = (formData.value.last_name || '').trim();
    if (!ln) {
        layoutRef.value?.triggerToast('Last name is required');
        return;
    }
    if (/^[0-9]/.test(ln)) {
        layoutRef.value?.triggerToast('Last name cannot start with a number');
        return;
    }
    if (!isEditing.value && !formData.value.dob) {
        formErrors.value.dob = 'Date of birth is required';
        layoutRef.value?.triggerToast('Date of birth is required');
        return;
    }
    if (formData.value.dob && formData.value.dob > maxDob) {
        formErrors.value.dob = 'Users must be at least 18 years old';
        layoutRef.value?.triggerToast(formErrors.value.dob);
        return;
    }
    if (formData.value.pincode && formData.value.pincode.trim()) {
        const pin = formData.value.pincode.trim();
        if (!/^[0-9a-zA-Z]{5,10}$/.test(pin)) {
            layoutRef.value?.triggerToast('Pincode must be between 5 and 10 alphanumeric characters');
            return;
        }
    }
    const emailToValidate = formData.value.email?.trim().toLowerCase();
    if (!emailToValidate) {
        formErrors.value.email = 'Email address is required';
        layoutRef.value?.triggerToast('Email address is required');
        return;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailToValidate)) {
        formErrors.value.email = 'Please enter a valid email address';
        layoutRef.value?.triggerToast('Please enter a valid email address');
        return;
    }

    // Client-side quick check against existing loaded users for immediate warning
    const duplicate = users.value.find(u => 
        u.email?.trim().toLowerCase() === emailToValidate && (!isEditing.value || u.id !== editingUserId.value)
    );
    if (duplicate) {
        formErrors.value.email = 'This email address is already registered. Please use a different email.';
        layoutRef.value?.triggerToast('This email address is already registered');
        return;
    }

    isSubmitting.value = true;
    try {
        const payload = new FormData();
        Object.entries(formData.value).forEach(([key, value]) => {
            if (value !== null && value !== undefined) payload.append(key, value);
        });
        if (selectedProfilePhoto.value) {
            payload.append('profile_photo', selectedProfilePhoto.value);
        }

        if (isEditing.value) {
            payload.append('_method', 'PUT');
            const response = await axios.post(`/api/v1/users/${editingUserId.value}`, payload);
            if (response.data?.status === 'success') {
                const updatedUser = response.data.data;
                const idx = users.value.findIndex(u => u.id === editingUserId.value);
                if (idx !== -1) {
                    users.value[idx] = updatedUser;
                }
                selectedUser.value = updatedUser;
                showModal.value = false;
                resetProfilePhoto(updatedUser.profile_photo_url || '/user-placeholder.svg');
                layoutRef.value?.triggerToast('User Updated Successfully');
                fetchUsersFromApi();
            }
        } else {
            const response = await axios.post('/api/v1/users', payload);
            if (response.data?.status === 'success') {
                const createdUser = response.data.data;
                users.value.unshift(createdUser);
                selectedUser.value = createdUser;
                showModal.value = false;
                resetProfilePhoto(createdUser.profile_photo_url || '/user-placeholder.svg');
                layoutRef.value?.triggerToast(response.data.message || 'User Created Successfully');
                fetchUsersFromApi();
            }
        }
    } catch (error) {
        console.error('API Error saving user:', error);
        if (error.response?.data?.user_created) {
            showModal.value = false;
            await fetchUsersFromApi();
            layoutRef.value?.triggerToast(error.response.data.message || 'User created, but the password setup email could not be sent');
            return;
        }
        const serverErrors = error.response?.data?.errors;
        if (serverErrors && serverErrors.email) {
            const emailErr = Array.isArray(serverErrors.email) ? serverErrors.email[0] : serverErrors.email;
            formErrors.value.email = emailErr;
            layoutRef.value?.triggerToast(emailErr);
        } else if (serverErrors && serverErrors.profile_photo) {
            const photoError = Array.isArray(serverErrors.profile_photo) ? serverErrors.profile_photo[0] : serverErrors.profile_photo;
            formErrors.value.profile_photo = photoError;
            layoutRef.value?.triggerToast(photoError);
        } else {
            const errorMsg = error.response?.data?.message || 'Failed to save user';
            layoutRef.value?.triggerToast(errorMsg);
        }
    } finally {
        isSubmitting.value = false;
    }
}

// API: Delete User (DELETE /api/v1/users/{id}) via Custom Confirmation Modal
async function confirmDeleteUser() {
    if (!userToDelete.value) return;
    const user = userToDelete.value;
    isDeleting.value = true;

    try {
        const response = await axios.delete(`/api/v1/users/${user.id}`);
        if (response.data?.status === 'success') {
            users.value = users.value.filter(u => u.id !== user.id);
            if (selectedUser.value?.id === user.id) {
                selectedUser.value = users.value.length > 0 ? users.value[0] : null;
            }
            layoutRef.value?.triggerToast(`User "${user.name}" deleted successfully`);
            showDeleteModal.value = false;
            userToDelete.value = null;
        }
    } catch (error) {
        console.error('API Error deleting user:', error);
        layoutRef.value?.triggerToast('Failed to delete user');
    } finally {
        isDeleting.value = false;
    }
}

onMounted(() => {
    if (users.value.length === 0) {
        fetchUsersFromApi();
    }
    // Load full detail (incl. password) for the initially selected user
    if (selectedUser.value?.id) {
        selectUser(selectedUser.value);
    }
});
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: rgba(10, 49, 97, 0.05);
    border-radius: 9999px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(10, 49, 97, 0.25);
    border-radius: 9999px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: rgba(10, 49, 97, 0.5);
}
</style>
