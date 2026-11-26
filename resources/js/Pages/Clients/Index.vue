<template>
    <AppLayout ref="layoutRef">
        <div class="space-y-6">
            <!-- Page Title & Status -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center space-x-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-[#B31942]">Users</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20">
                        {{ filteredUsers.length }} Users
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <!-- Left 2 Columns: Users Directory List -->
                <div class="xl:col-span-2 space-y-4">
                    <!-- Filters Bar -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-gray-200/90 shadow-2xs">
                        <div class="flex items-center space-x-3">
                            <span class="text-base font-bold text-[#0A3161]">All users</span>

                            <!-- Show All / Filter Dropdown -->
                            <div class="relative">
                                <select
                                    v-model="userFilter"
                                    class="appearance-none bg-gray-50 border border-gray-200 text-[#0A3161] text-xs sm:text-sm font-semibold rounded-xl pl-3 pr-8 py-2 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161] cursor-pointer"
                                >
                                    <option value="all">Show All</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-[#0A3161]/60">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- Global Search Input: User Details, Folder Name, Subfolder Name, File Name -->
                        <div class="relative flex-1 sm:max-w-md">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-[#0A3161]/40">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                                </svg>
                            </span>
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Search users, folders, subfolders, files..."
                                class="w-full pl-9 pr-8 py-2 text-xs sm:text-sm bg-gray-50 border border-gray-200 rounded-full text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161] transition-all"
                            >
                            <button
                                v-if="searchQuery"
                                @click="searchQuery = ''"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-[#0A3161]/50 hover:text-[#B31942] text-xs cursor-pointer"
                                title="Clear search"
                            >
                                ✕
                            </button>
                        </div>
                    </div>

                    <!-- User Cards List -->
                    <div class="space-y-4">
                        <div
                            v-for="user in paginatedUsers"
                            :key="user.id"
                            @click="selectUser(user)"
                            :class="[
                                'border rounded-2xl p-4 sm:p-5 shadow-2xs transition-all space-y-4 cursor-pointer select-none',
                                selectedUser?.id === user.id
                                    ? 'bg-[#EAF1F8]/60 border-[#0A3161] ring-2 ring-[#0A3161]/50 shadow-sm'
                                    : 'bg-white border-gray-200/90 hover:border-[#0A3161]/40 hover:shadow-xs'
                            ]"
                        >
                            <!-- Top: Avatar, Name, Email, Role badge, Status Toggle, Registration / Login dates -->
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="flex items-center space-x-3.5 min-w-0">
                                    <img
                                        :src="user.profile_photo_url || '/user-placeholder.svg'"
                                        :alt="`${user.name} profile photo`"
                                        class="w-10 h-10 rounded-full object-cover shrink-0 border border-gray-200"
                                    >
                                    <div class="min-w-0">
                                        <div class="flex items-center space-x-2">
                                            <h2 class="text-base font-bold text-[#B31942] truncate">{{ user.name }}</h2>
                                            <span :class="['px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider', getRoleBadgeClass(user.role)]">
                                                {{ user.role || 'user' }}
                                            </span>
                                            <!-- Verification Status Badge (Clickable to toggle for admin) -->
                                            <button
                                                type="button"
                                                @click.stop="toggleUserVerify(user)"
                                                :title="user.is_verified ? 'Email verified. Click to revoke verification.' : 'Email unverified. Click to mark as verified.'"
                                                :class="[
                                                    'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold transition-all cursor-pointer shadow-2xs',
                                                    user.is_verified
                                                        ? 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/30 hover:bg-[#0A3161] hover:text-white'
                                                        : 'bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/30 hover:bg-[#B31942] hover:text-white'
                                                ]"
                                            >
                                                {{ user.is_verified ? '✓ Verified' : '⚠ Unverified' }}
                                            </button>
                                            <span v-if="selectedUser?.id === user.id" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#0A3161] text-white shadow-2xs">
                                                Active Selection
                                            </span>
                                        </div>
                                        <p class="text-xs text-[#0A3161]/70 font-medium truncate flex items-center space-x-1.5 mt-0.5">
                                            <span>{{ user.email }}</span>
                                            <span v-if="user.phone" class="text-gray-400">• {{ user.country_code ? user.country_code + ' ' : '' }}{{ user.phone }}</span>
                                            <span v-if="user.pincode || user.city" class="text-gray-400">• {{ [user.city, user.pincode].filter(Boolean).join(' - ') }}</span>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-col sm:items-end gap-1.5">
                                    <!-- Active/Inactive Status Switch & Label (Blue = Positive, Red = Negative) -->
                                    <div class="flex items-center space-x-2">
                                        <span :class="['text-xs font-bold', (user.status || '').toLowerCase() === 'active' ? 'text-[#0A3161]' : 'text-[#B31942]']">
                                            {{ (user.status || '').toLowerCase() === 'active' ? 'Active' : 'Inactive' }}
                                        </span>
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

                                    <!-- Register date & Last Login date -->
                                    <div class="text-right text-[11px] sm:text-xs text-[#0A3161]/70 font-medium whitespace-nowrap space-y-0.5">
                                        <div>Register: <span class="font-semibold text-[#0A3161]">{{ user.registerDate || formatDate(user.created_at) }}</span></div>
                                        <div>Last Login: <span class="font-semibold text-[#0A3161]">{{ user.lastLogin || formatDate(user.last_login_at) }}</span></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Dedicated Status Count Boxes for this User's Assigned Tasks (Pending, In-Progress, Completed) -->
                            <div class="pt-2.5 mt-2 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2" @click.stop="selectUser(user)">
                                <div class="flex items-center space-x-1.5 flex-wrap gap-y-1">
                                    <span class="text-[11px] font-bold text-[#0A3161]/70 mr-0.5">Tasks:</span>

                                    <!-- Pending Box -->
                                    <span
                                        class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/25 shadow-2xs transition-all hover:border-[#B31942]"
                                        title="Pending tasks assigned to this user"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#B31942]"></span>
                                        <span>Pending:</span>
                                        <span class="font-extrabold">{{ getUserTodoCounts(user.id).pending }}</span>
                                    </span>

                                    <!-- In-Progress Box -->
                                    <span
                                        class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/25 shadow-2xs transition-all hover:border-[#0A3161]"
                                        title="In-Progress tasks assigned to this user"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0A3161]"></span>
                                        <span>In-Progress:</span>
                                        <span class="font-extrabold">{{ getUserTodoCounts(user.id).in_progress }}</span>
                                    </span>

                                    <!-- Completed Box -->
                                    <span
                                        class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-gray-50 text-[#0A3161] border border-gray-200 shadow-2xs transition-all hover:border-[#0A3161]/40"
                                        title="Completed tasks assigned to this user"
                                    >
                                        <svg class="w-3 h-3 text-[#0A3161]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Completed:</span>
                                        <span class="font-extrabold">{{ getUserTodoCounts(user.id).completed }}</span>
                                    </span>
                                </div>

                                <!-- Total Assigned Counter Pill -->
                                <span class="text-[11px] font-extrabold text-[#0A3161] bg-[#EAF1F8]/80 px-2.5 py-0.5 rounded-md border border-[#0A3161]/20 shrink-0">
                                    {{ getUserTodoCounts(user.id).all }} Assigned
                                </span>
                            </div>

                            <!-- Bottom Action Pills Row (Total Files & Complete Process) -->
                            <div class="flex flex-wrap items-center gap-2.5 pt-2" @click.stop>
                                <!-- Total Files (Navigates to user folders page) -->
                                <Link
                                    :href="`/directories?userId=${user.id}&file=false`"
                                    class="py-1.5 px-3 text-xs font-semibold text-[#0A3161] bg-[#EAF1F8]/60 hover:bg-[#EAF1F8] border border-[#0A3161]/20 rounded-full transition-all cursor-pointer shadow-2xs flex items-center justify-center space-x-1"
                                    title="View Folders"
                                >
                                    <span>Total Files: {{ user.totalFiles || user.total_files || 0 }}</span>
                                </Link>

                                <!-- Quick View Folders Popup Button -->
                                <button
                                    type="button"
                                    @click.stop="openFolderPreview(user)"
                                    class="py-1.5 px-3 text-xs font-semibold text-[#0A3161] bg-white hover:bg-[#EAF1F8] border border-[#0A3161]/20 rounded-full transition-all cursor-pointer shadow-2xs flex items-center justify-center space-x-1"
                                    title="Quick view folders, subfolders & files"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                                    </svg>
                                    <span>View Folders</span>
                                </button>

                                <!-- Complete Process Button -->
                                <button
                                    type="button"
                                    @click.stop="completeUserProcess(user)"
                                    :disabled="isCompletingProcess && selectedUser?.id === user.id"
                                    class="py-1.5 px-3 text-xs font-bold rounded-full transition-all cursor-pointer shadow-2xs flex items-center justify-center space-x-1"
                                    :class="isUserProcessComplete(user)
                                        ? 'bg-[#0A3161] text-white border border-[#0A3161]'
                                        : 'bg-[#EAF1F8] text-[#0A3161] hover:bg-[#0A3161] hover:text-white border border-[#0A3161]/30'"
                                    title="Complete process for this user"
                                >
                                    <svg v-if="isCompletingProcess && selectedUser?.id === user.id" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    <svg v-else class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>{{ isCompletingProcess && selectedUser?.id === user.id ? 'Updating...' : (isUserProcessComplete(user) ? '✓ Process Completed' : 'Complete Process') }}</span>
                                </button>
                            </div>

                            <!-- Global Search Matching Details Section (Folders, Subfolders, Files) -->
                            <div
                                v-if="searchQuery && (getMatchingFilesForUser(user).length > 0 || getMatchingFoldersForUser(user).length > 0 || getMatchingSubfoldersForUser(user).length > 0)"
                                class="mt-3 pt-3 border-t border-gray-100/90 space-y-2.5 animate-in fade-in duration-150"
                                @click.stop
                            >
                                <!-- Matched Folders Badges -->
                                <div v-if="getMatchingFoldersForUser(user).length > 0" class="flex items-center space-x-1.5 flex-wrap gap-1 text-xs">
                                    <span class="font-bold text-[#0A3161]">Matched Folders:</span>
                                    <Link
                                        v-for="folder in getMatchingFoldersForUser(user)"
                                        :key="folder.id"
                                        :href="`/directories?userId=${user.id}&file=false`"
                                        class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#EAF1F8] text-[#0A3161] hover:bg-[#0A3161] hover:text-white transition-colors cursor-pointer"
                                        title="Jump to this folder"
                                    >
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"></path>
                                        </svg>
                                        <span>{{ folder.name }}</span>
                                    </Link>
                                </div>

                                <div v-if="getMatchingSubfoldersForUser(user).length > 0" class="flex items-center space-x-1.5 flex-wrap gap-1 text-xs">
                                    <span class="font-bold text-[#0A3161]">Matched Subfolders:</span>
                                    <span
                                        v-for="subfolder in getMatchingSubfoldersForUser(user)"
                                        :key="subfolder.id"
                                        class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/20"
                                        :title="`In ${subfolder.folder_name || 'folder'}`"
                                    >
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"></path>
                                        </svg>
                                        <span>{{ subfolder.name }}</span>
                                        <span class="font-medium text-[10px]">· {{ subfolder.folder_name }}</span>
                                    </span>
                                </div>

                                <!-- Matched Files List with Direct View Option -->
                                <div v-if="getMatchingFilesForUser(user).length > 0" class="space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-[#0A3161] flex items-center space-x-1.5">
                                            <svg class="w-3.5 h-3.5 text-[#0A3161]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                            <span>Matching Files ({{ getMatchingFilesForUser(user).length }}):</span>
                                        </span>
                                        <span class="text-[11px] text-gray-500 font-medium">View, download, print, or share</span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <div
                                            v-for="file in getMatchingFilesForUser(user)"
                                            :key="file.id"
                                            class="flex items-center justify-between bg-white border border-gray-200/90 rounded-xl px-3 py-2 text-xs shadow-2xs hover:border-[#0A3161]/40 transition-colors"
                                        >
                                            <div class="flex items-center space-x-2.5 min-w-0">
                                                <div
                                                    @click.stop="viewFileInNewTab(file)"
                                                    :class="['w-8 h-8 rounded-lg flex items-center justify-center shrink-0 font-extrabold text-[10px] shadow-2xs cursor-pointer hover:opacity-85 transition-opacity', getFileBadgeClass(file.type)]"
                                                    title="View file in new tab"
                                                >
                                                    {{ file.type ? file.type.slice(0, 3).toUpperCase() : 'DOC' }}
                                                </div>
                                                <div class="min-w-0">
                                                    <span
                                                        @click.stop="viewFileInNewTab(file)"
                                                        class="font-bold text-[#B31942] hover:underline cursor-pointer truncate block"
                                                        title="Click to view file in new tab"
                                                    >
                                                        {{ file.name }}
                                                    </span>
                                                    <div class="text-[11px] text-[#0A3161] font-medium flex items-center space-x-1 truncate">
                                                        <span>{{ file.folder_name || getFolderName(user, file.folder_id) }}</span>
                                                        <template v-if="file.subFolder">
                                                            <span class="text-gray-400">></span>
                                                            <span class="font-bold">{{ file.subFolder }}</span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Direct View button in new tab -->
                                            <div class="flex items-center gap-1 shrink-0 ml-2">
                                                <button type="button" @click.stop="viewFileInNewTab(file)" class="rounded-lg border border-[#0A3161]/30 bg-[#EAF1F8] px-2 py-1 text-[11px] font-bold text-[#0A3161] hover:bg-[#0A3161] hover:text-white" title="View file">View</button>
                                                <button type="button" @click.stop="downloadAdminFile(file)" class="rounded-lg border border-[#0A3161]/30 bg-[#EAF1F8] px-2 py-1 text-[11px] font-bold text-[#0A3161] hover:bg-[#0A3161] hover:text-white" title="Download file">Download</button>
                                                <button type="button" @click.stop="printAdminFile(file)" class="rounded-lg border border-gray-200 bg-white px-2 py-1 text-[11px] font-bold text-[#0A3161] hover:bg-gray-100" title="Print file">Print</button>
                                                <button type="button" @click.stop="shareAdminFile(file)" class="rounded-lg border border-gray-200 bg-white px-2 py-1 text-[11px] font-bold text-[#0A3161] hover:bg-gray-100" title="Share file">Share</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Empty state when no users / folders / files match -->
                        <div
                            v-if="filteredUsers.length === 0"
                            class="bg-white rounded-2xl border border-dashed border-[#0A3161]/25 p-10 text-center space-y-3"
                        >
                            <div class="w-12 h-12 mx-auto rounded-full bg-[#EAF1F8] text-[#0A3161] flex items-center justify-center">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"></path>
                                </svg>
                            </div>
                            <div class="text-sm font-bold text-[#0A3161]">
                                {{ searchQuery ? `No users, folders, subfolders, or files matching "${searchQuery}"` : 'No users found' }}
                            </div>
                            <p class="text-xs text-[#0A3161]/70 max-w-sm mx-auto">
                                {{ searchQuery ? 'Try searching for a user name, email, folder name, subfolder, or file name.' : 'No users currently registered in the system.' }}
                            </p>
                            <button
                                v-if="searchQuery"
                                @click="searchQuery = ''"
                                class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-all active:scale-95 cursor-pointer"
                            >
                                <span>Clear search</span>
                            </button>
                        </div>
                    </div>

                    <!-- Users Pagination Bar (When users exist) -->
                    <div
                        v-if="filteredUsers.length > 0"
                        class="flex flex-col sm:flex-row items-center justify-between gap-3 bg-white p-3.5 sm:p-4 rounded-2xl border border-gray-200/90 shadow-2xs"
                    >
                        <!-- Showing X to Y of Z users -->
                        <div class="text-xs font-semibold text-[#0A3161]/80">
                            Showing <span class="font-bold text-[#0A3161]">{{ startUserIndex }}</span> to <span class="font-bold text-[#0A3161]">{{ endUserIndex }}</span> of <span class="font-bold text-[#B31942]">{{ totalUsersCount }}</span> users
                        </div>

                        <!-- Page Navigation Buttons -->
                        <div class="flex items-center space-x-1.5 flex-wrap justify-center">
                            <!-- Previous Page -->
                            <button
                                type="button"
                                :disabled="usersCurrentPage === 1"
                                @click="fetchUsersFromDb(usersCurrentPage - 1)"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center space-x-1"
                                :class="usersCurrentPage === 1 ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200 cursor-pointer shadow-2xs'"
                            >
                                <span>‹ Previous</span>
                            </button>

                            <!-- Page Numbers with Ellipsis -->
                            <template v-for="page in visibleUserPages" :key="page">
                                <span v-if="page === '...'" class="px-2 text-xs text-gray-400 font-bold select-none">...</span>
                                <button
                                    v-else
                                    type="button"
                                    @click="fetchUsersFromDb(page)"
                                    class="w-8 h-8 rounded-xl text-xs font-bold transition-all cursor-pointer flex items-center justify-center shadow-2xs"
                                    :class="usersCurrentPage === page ? 'bg-[#0A3161] text-white shadow-xs' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200'"
                                >
                                    {{ page }}
                                </button>
                            </template>

                            <!-- Next Page -->
                            <button
                                type="button"
                                :disabled="usersCurrentPage === totalUserPages"
                                @click="fetchUsersFromDb(usersCurrentPage + 1)"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center space-x-1"
                                :class="usersCurrentPage === totalUserPages ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200 cursor-pointer shadow-2xs'"
                            >
                                <span>Next ›</span>
                            </button>
                        </div>

                        <!-- Users Per Page Dropdown -->
                        <div class="flex items-center space-x-2 text-xs font-semibold text-[#0A3161]/80">
                            <span>Per page:</span>
                            <select
                                v-model="usersPerPage"
                                @change="fetchUsersFromDb(1)"
                                class="bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1 text-xs font-bold text-[#0A3161] focus:ring-1 focus:ring-[#0A3161] outline-none cursor-pointer"
                            >
                                <option :value="10">10</option>
                                <option :value="20">20</option>
                                <option :value="50">50</option>
                                <option :value="100">100</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Right Column: To-Do List & Reminder Panels (Sticky & Scroll-Managed) -->
                <div class="xl:col-span-1 space-y-6 xl:sticky xl:top-6 self-start">
                    <!-- To-Do List Card with Controlled Max Height -->
                    <div class="bg-[#EAF1F8] border border-[#0A3161]/20 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col max-h-[calc(100vh-6rem)]">
                        <!-- Top Header: Title, Prioritizing badge, Bulk Assign, Add Task -->
                        <div class="flex items-center justify-between mb-2 gap-2">
                            <div class="flex items-center space-x-2 min-w-0">
                                <h3 class="text-xl font-bold tracking-tight text-[#B31942]">To-Do List</h3>
                            </div>
                            <div class="flex items-center space-x-2 shrink-0">
                                <button
                                    @click="openBulkAssignModal"
                                    class="inline-flex items-center space-x-1.5 justify-center bg-white hover:bg-[#0A3161]/5 text-[#0A3161] border border-[#0A3161]/30 font-bold text-xs px-3 py-2 rounded-xl shadow-2xs transition-all active:scale-95 cursor-pointer"
                                    title="Assign multiple tasks to multiple users"
                                >
                                    <svg class="w-3.5 h-3.5 text-[#0A3161]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span>Bulk Assign</span>
                                </button>
                                <button
                                    @click="openAddTaskModal"
                                    class="inline-flex items-center space-x-1 justify-center bg-[#0A3161] hover:bg-[#06254A] text-white font-bold text-xs px-3.5 py-2 rounded-xl shadow-xs transition-all active:scale-95 cursor-pointer shrink-0"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    <span>Add Task</span>
                                </button>
                            </div>
                        </div>

                        <!-- Subtitle Row: Left Side (Assigned to: ...) and Right Side (Complete Process & (Show All)) -->
                        <div class="flex items-center justify-between w-full mb-3 text-xs text-[#0A3161]/80 font-medium">
                            <!-- Left Side: Assigned to [User Name] + Badge -->
                            <div class="flex items-center space-x-1.5 min-w-0">
                                <template v-if="selectedUser">
                                    <span>Assigned to: <strong class="text-[#0A3161]">{{ selectedUser?.name }}</strong></span>
                                    <span class="ml-1 text-[11px] font-extrabold text-[#0A3161] bg-[#EAF1F8] px-2.5 py-0.5 rounded-full border border-[#0A3161]/30 shrink-0">
                                        {{ selectedUserTaskCount }} assigned
                                    </span>
                                </template>
                                <template v-else>
                                    <span class="text-xs text-[#0A3161]/80 font-medium">Showing all tasks.</span>
                                    <span class="text-[11px] font-bold text-[#B31942] bg-[#FDF0F3] px-2 py-0.5 rounded-full border border-[#B31942]/20">
                                        Select user on left to update status
                                    </span>
                                </template>
                            </div>

                            <!-- Right Side: Complete Process Button & (Show All) Button -->
                            <div class="flex items-center space-x-2 shrink-0 ml-2">
                                <template v-if="selectedUser">
                                    <button
                                        type="button"
                                        @click.stop="completeProcessForSelectedUser"
                                        :disabled="isCompletingProcess"
                                        class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer shadow-2xs"
                                        :class="isProcessCompletedForSelectedUser
                                            ? 'bg-[#0A3161] text-white border border-[#0A3161]'
                                            : 'bg-[#EAF1F8] text-[#0A3161] hover:bg-[#0A3161] hover:text-white border border-[#0A3161]/30'"
                                        title="Mark all tasks for this user as completed"
                                    >
                                        <svg v-if="isCompletingProcess" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                        </svg>
                                        <svg v-else class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>{{ isCompletingProcess ? 'Updating...' : (isProcessCompletedForSelectedUser ? 'pending all' : 'Complete all') }}</span>
                                    </button>

                                    <button
                                        @click.stop="selectedUser = null"
                                        class="text-[11px] text-[#B31942] hover:underline cursor-pointer font-bold"
                                    >
                                        (Show All)
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Status Filter Tabs: All, Pending, In-Progress, Completed (Grid layout, NO wrapping) -->
                        <div class="grid grid-cols-4 gap-1.5 mb-4 bg-white p-1 rounded-xl border border-[#0A3161]/15 shadow-2xs">
                            <button
                                v-for="tab in taskFilterTabs"
                                :key="tab.id"
                                @click="setTaskFilter(tab.id)"
                                :class="[
                                    'py-1.5 px-1 rounded-lg text-xs font-extrabold transition-all flex items-center justify-center space-x-1 cursor-pointer whitespace-nowrap min-w-0',
                                    taskTabFilter === tab.id
                                        ? 'bg-[#0A3161] text-white shadow-xs'
                                        : 'text-[#0A3161] hover:text-[#B31942] hover:bg-[#EAF1F8]/60'
                                ]"
                                :title="`Filter by ${tab.label}`"
                            >
                                <span class="whitespace-nowrap">{{ tab.label }}</span>
                                <span
                                    :class="[
                                        'text-[10px] sm:text-[11px] px-1.5 py-0.2 rounded-full font-extrabold shrink-0',
                                        taskTabFilter === tab.id
                                            ? 'bg-white/20 text-white'
                                            : 'bg-gray-100 text-[#0A3161]'
                                    ]"
                                >
                                    {{ taskCounts[tab.id] ?? 0 }}
                                </span>
                            </button>
                        </div>

                        <!-- Task List with Managed Scroll -->
                        <div class="space-y-3 flex-1 overflow-y-auto pr-1.5 custom-scrollbar min-h-[220px] max-h-[calc(100vh-280px)]">
                            <div
                                v-for="task in filteredTasks"
                                :key="task.id"
                                :class="[
                                    'bg-white rounded-xl p-3.5 flex flex-col space-y-2.5 text-sm font-medium text-[#0A3161] shadow-2xs transition-all border group',
                                    selectedUser && isTaskAssignedToUser(task, selectedUser?.id)
                                        ? 'border-[#0A3161] ring-2 ring-[#0A3161]/25 bg-white'
                                        : 'border-gray-200/80 hover:border-[#0A3161]/40'
                                ]"
                            >
                                <!-- Top Row: Selected-user completion, title, status dropdown, delete -->
                                <div class="flex items-start justify-between gap-3" :class="updatingTaskIds.has(task.id) ? 'opacity-80' : ''">
                                    <div class="flex items-start space-x-3 min-w-0 flex-1">
                                        <input
                                            type="checkbox"
                                            :disabled="!selectedUser || !isTaskAssignedToUser(task, selectedUser?.id) || updatingTaskIds.has(task.id)"
                                            :checked="getTaskStatus(task, selectedUser?.id) === 'completed'"
                                            @change="onTaskStatusChange(task, $event.target.checked ? 'completed' : 'pending', selectedUser?.id)"
                                            class="mt-0.5 h-5 w-5 shrink-0 rounded-md text-[#0A3161] focus:ring-[#0A3161] disabled:cursor-not-allowed disabled:opacity-40"
                                            :title="!selectedUser ? 'Select a user first' : (!isTaskAssignedToUser(task, selectedUser?.id) ? 'Assign to the selected user first' : (getTaskStatus(task, selectedUser?.id) === 'completed' ? 'Mark as Pending' : 'Mark as Completed'))"
                                        >
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center space-x-2 flex-wrap">
                                                <span :class="[getTaskStatus(task, selectedUser?.id) === 'completed' ? 'line-through text-[#0A3161]/40' : 'text-[#0A3161]', 'text-sm sm:text-base font-bold break-words']">
                                                    {{ task.title }}
                                                </span>
                                                <!-- Mini updating pill -->
                                                <span
                                                    v-if="updatingTaskIds.has(task.id)"
                                                    class="inline-flex items-center space-x-1 px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/25 animate-pulse shrink-0"
                                                >
                                                    <svg class="w-2.5 h-2.5 animate-spin text-[#0A3161]" fill="none" viewBox="0 0 24 24">
                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                                    </svg>
                                                    <span>Updating...</span>
                                                </span>
                                            </div>
                                            <p v-if="task.due_date" class="mt-1 text-[11px] font-semibold text-[#B31942]">
                                                Due {{ task.due_date }}
                                            </p>
                                            <div v-if="getTaskAssignedUsers(task).length" class="mt-1.5 flex flex-wrap items-center gap-1">
                                                <span class="text-[10px] font-semibold text-[#0A3161]/60">Assigned:</span>
                                                <span
                                                    v-for="assignee in getTaskAssignedUsers(task)"
                                                    :key="assignee.id"
                                                    :class="[
                                                        'rounded-full border px-2 py-0.5 text-[10px] font-bold',
                                                        Number(selectedUser?.id) === Number(assignee.id)
                                                            ? 'border-[#0A3161]/30 bg-[#EAF1F8] text-[#0A3161]'
                                                            : 'border-gray-200 bg-gray-50 text-[#0A3161]/70'
                                                    ]"
                                                >
                                                    {{ assignee.name }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center space-x-2 shrink-0">
                                    
                                        <!-- Compact Space-Saving Status Dropdown with Loader -->
                                        <div class="relative shrink-0" @click="!selectedUser && !updatingTaskIds.has(task.id) && promptSelectUser()">
                                            <select
                                                :disabled="!selectedUser || !isTaskAssignedToUser(task, selectedUser?.id) || updatingTaskIds.has(task.id)"
                                                :value="getTaskStatus(task, selectedUser?.id)"
                                                @change="onTaskStatusChange(task, $event.target.value, selectedUser?.id)"
                                                class="appearance-none text-xs font-extrabold py-1 pl-2.5 pr-6 rounded-lg border transition-all shadow-2xs focus:outline-none focus:ring-1 focus:ring-[#0A3161]"
                                                :class="[
                                                    !selectedUser || !isTaskAssignedToUser(task, selectedUser?.id)
                                                        ? 'opacity-50 cursor-not-allowed bg-gray-100 text-gray-500 border-gray-300'
                                                        : (updatingTaskIds.has(task.id)
                                                            ? 'opacity-75 cursor-wait bg-[#EAF1F8] text-[#0A3161] border-[#0A3161]/40'
                                                            : (getTaskStatusSelectClass(task, selectedUser?.id) + ' cursor-pointer'))
                                                ]"
                                                :title="!selectedUser ? 'Please select a user on the left first' : (!isTaskAssignedToUser(task, selectedUser?.id) ? 'Assign this task to the selected user first' : (updatingTaskIds.has(task.id) ? 'Updating status...' : `Change status for ${selectedUser?.name}`))"
                                            >
                                                <option value="pending" class="bg-white text-[#B31942] font-bold">Pending</option>
                                                <option value="in_progress" class="bg-white text-[#0A3161] font-bold">In-Progress</option>
                                                <option value="completed" class="bg-white text-[#0A3161] font-bold">Completed</option>
                                            </select>
                                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-1.5">
                                                <svg v-if="updatingTaskIds.has(task.id)" class="w-3.5 h-3.5 animate-spin text-[#0A3161]" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                                </svg>
                                                <svg v-else class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                        </div>

                                        <!-- Delete Task Button -->
                                        <button
                                            :disabled="updatingTaskIds.has(task.id)"
                                            @click="deleteTask(task)"
                                            class="text-[#B31942] hover:bg-[#FDF0F3] p-1.5 rounded-lg transition-all cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                                            :title="selectedUser ? `Remove task for ${selectedUser?.name}` : 'Delete task'"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Bottom Row: Assigned Users Chips, Quick Assign/Unassign for Selected User, & Manage Assignees Button -->
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-100 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                        <span v-if="getTaskAssignedUsers(task).length == 0" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-500 border border-gray-200">
                                            Unassigned
                                        </span>
                                    </div>

                                    <div class="flex items-center space-x-2 shrink-0 ml-auto">
                                        <!-- Quick-Assignment Button for Selected User (Only shown when a user is selected on left) -->
                                        <button
                                            v-if="selectedUser && (!isTaskAssignedToUser(task, selectedUser.id) || getTaskStatus(task, selectedUser.id) !== 'completed')"
                                            type="button"
                                            @click.stop="toggleUserAssignmentForTask(task, selectedUser)"
                                            :class="[
                                                'text-[11px] font-bold px-2.5 py-1 rounded-md transition-all cursor-pointer shrink-0',
                                                isTaskAssignedToUser(task, selectedUser?.id)
                                                    ? 'text-[#B31942] hover:bg-[#FDF0F3] border border-[#B31942]/30'
                                                    : 'text-white bg-[#0A3161] hover:bg-[#06254A] shadow-2xs'
                                            ]"
                                        >
                                            {{ isTaskAssignedToUser(task, selectedUser?.id) ? 'Unassign' : 'Assign to User' }}
                                        </button>

                                        <!-- Assign / Edit Users Action -->
                                        <button
                                            @click="openAssignModal(task)"
                                            class="inline-flex items-center space-x-1.5 text-xs font-bold text-[#B31942] hover:text-[#941334] hover:underline cursor-pointer shrink-0"
                                        >
                                            <svg class="w-3.5 h-3.5 text-[#B31942]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                                            </svg>
                                            <span>{{ getTaskAssignedUsers(task).length > 0 ? 'Edit Assignees' : '+ Assign Users' }}</span>
                                        </button>
                                        <button
                                            v-if="selectedUser && isTaskAssignedToUser(task, selectedUser.id)"
                                            type="button"
                                            @click="openTaskHistory(task)"
                                            class="inline-flex items-center space-x-1 text-xs font-bold text-[#0A3161] hover:underline cursor-pointer shrink-0"
                                        >
                                            <span>History</span>
                                        </button>
                                        <TodoAttachmentsManager :todo="task" @updated="updateTodoAttachments" />
                                    </div>
                                </div>
                            </div>

                            <!-- Empty State for Filtered Tasks -->
                            <div v-if="filteredTasks.length === 0" class="text-center py-10 bg-white/90 rounded-2xl border-2 border-dashed border-[#B31942]/25 p-6 flex flex-col items-center justify-center space-y-3">
                                <div class="w-14 h-14 rounded-2xl bg-[#FDF0F3] border border-[#B31942]/30 text-[#B31942] flex items-center justify-center shadow-xs">
                                    <svg class="w-7 h-7 text-[#B31942]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm sm:text-base font-extrabold text-[#0A3161]">
                                        {{ taskTabFilter === 'all' ? 'No tasks found' : `No ${taskTabFilter.replace('_', '-')} tasks found` }}
                                    </p>
                                    <p class="text-xs font-semibold text-gray-500 mt-1">
                                        Click <span class="font-bold text-[#B31942]">"+ Add Task"</span> to create one.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Scroll & Count Footer for To-Do Panel -->
                        <div v-if="tasksPagination.total > 0" class="mt-3 pt-2 text-[11px] text-[#0A3161]/70 font-semibold border-t border-[#0A3161]/15 flex items-center justify-between shrink-0">
                            <span>Showing {{ tasksPagination.from }}-{{ tasksPagination.to }} of {{ tasksPagination.total }} tasks</span>
                            <div class="flex items-center gap-2">
                                <button type="button" :disabled="tasksPagination.current_page <= 1" @click="refreshTodos(tasksPagination.current_page - 1)" class="px-2 py-1 rounded border disabled:opacity-40">Previous</button>
                                <span>{{ tasksPagination.current_page }} / {{ tasksPagination.last_page }}</span>
                                <button type="button" :disabled="tasksPagination.current_page >= tasksPagination.last_page" @click="refreshTodos(tasksPagination.current_page + 1)" class="px-2 py-1 rounded border disabled:opacity-40">Next</button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 1: ADD TASK MODAL (Create Separately / Multi-User Assignment) -->
        <!-- ========================================== -->
        <div
            v-if="showAddTaskModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
        >
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-gray-100 max-h-[90vh] flex flex-col">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                    <div>
                        <h3 class="text-lg font-bold text-[#B31942]">Add New Task</h3>
                        <p class="text-xs text-[#0A3161]/70">Create task separately or assign to multiple users</p>
                    </div>
                    <button @click="showAddTaskModal = false" class="text-[#0A3161]/50 hover:text-[#B31942] cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="addTaskSubmit" novalidate class="space-y-4 pt-4 flex-1 overflow-y-auto">
                    <div>
                        <label class="block text-xs font-semibold text-[#0A3161] mb-1.5">Task Description *</label>
                        <input
                            v-model="newTaskTitle"
                            type="text"
                            placeholder="Enter task description."
                            @input="addTaskErrors.title = ''"
                            :class="[
                                'w-full px-3.5 py-2.5 text-sm rounded-xl text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none transition-all',
                                addTaskErrors.title
                                    ? 'bg-[#FDF0F3]/30 border-2 border-[#B31942] focus:ring-2 focus:ring-[#B31942]/20'
                                    : 'bg-gray-50 border border-gray-200 focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161]'
                            ]"
                            autofocus
                        >
                        <p v-if="addTaskErrors.title" class="text-xs font-bold text-[#B31942] mt-1.5 flex items-center space-x-1">
                            <svg class="w-3.5 h-3.5 text-[#B31942] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>{{ addTaskErrors.title }}</span>
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#0A3161] mb-1.5">Status</label>
                        <select
                            v-model="newTaskStatus"
                            class="w-full px-3.5 py-2.5 text-sm bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161] font-bold cursor-pointer"
                        >
                            <option value="pending">Pending</option>
                            <option value="in_progress">In-Progress</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#0A3161] mb-1.5">Due Date</label>
                        <input
                            v-model="newTaskDueDate"
                            type="date"
                            class="w-full px-3.5 py-2.5 text-sm bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25 focus:border-[#0A3161]"
                        >
                        <p class="mt-1 text-[11px] text-gray-500">The task will be marked complete after this date.</p>
                    </div>

                    <TodoAttachmentPicker v-model="newTaskFiles" :disabled="isSubmittingTask" />

                    <!-- Multiple Users Assignment Section -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-xs font-semibold text-[#0A3161]">
                                Assign to Users * <span class="text-[11px] font-normal text-[#0A3161]/70">(Select 1 or Multiple)</span>
                            </label>
                            <div class="space-x-2 text-[11px]">
                                <button type="button" @click="selectAllNewTaskUsers" class="text-[#0A3161] font-bold hover:underline cursor-pointer">
                                    Select All
                                </button>
                                <span class="text-gray-300">|</span>
                                <button type="button" @click="clearNewTaskUsers" class="text-[#B31942] font-bold hover:underline cursor-pointer">
                                    Clear All
                                </button>
                            </div>
                        </div>

                        <!-- User Selection Checkbox List -->
                        <div
                            :class="[
                                'border rounded-xl max-h-48 overflow-y-auto divide-y divide-gray-100 p-1 transition-all',
                                addTaskErrors.users
                                    ? 'border-2 border-[#B31942] bg-[#FDF0F3]/30'
                                    : 'border-gray-200 bg-gray-50/50'
                            ]"
                        >
                            <label
                                v-for="u in users"
                                :key="u.id"
                                class="flex items-center justify-between p-2 rounded-lg hover:bg-white transition-colors cursor-pointer text-xs"
                            >
                                <div class="flex items-center space-x-2.5 min-w-0">
                                    <input
                                        type="checkbox"
                                        :value="u.id"
                                        v-model="newTaskUserIds"
                                        @change="addTaskErrors.users = ''"
                                        class="w-4 h-4 text-[#0A3161] rounded-sm focus:ring-[#0A3161] cursor-pointer"
                                    >
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#0A3161] truncate">{{ u.name }}</div>
                                        <div class="text-[10px] text-[#0A3161]/60 truncate">{{ u.email }}</div>
                                    </div>
                                </div>
                            </label>
                            <div v-if="users.length === 0" class="p-3 text-center text-xs text-[#0A3161]/60">
                                No users available to assign.
                            </div>
                        </div>
                        <p v-if="addTaskErrors.users" class="text-xs font-bold text-[#B31942] mt-1.5 flex items-center space-x-1">
                            <svg class="w-3.5 h-3.5 text-[#B31942] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>{{ addTaskErrors.users }}</span>
                        </p>
                    </div>

                    <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                        <button
                            type="button"
                            @click="showAddTaskModal = false"
                            class="px-4 py-2 rounded-xl text-sm font-semibold border border-[#B31942]/30 text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isSubmittingTask"
                            class="px-4 py-2 rounded-xl text-sm font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50"
                        >
                            {{ isSubmittingTask ? 'Creating...' : 'Create Task' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 2: ASSIGN MULTIPLE USERS TO TASK MODAL -->
        <!-- ========================================== -->
        <div
            v-if="showAssignModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
        >
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-gray-100 max-h-[90vh] flex flex-col">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                    <div class="min-w-0 pr-2">
                        <h3 class="text-lg font-bold text-[#B31942]">Assign Users to Task</h3>
                        <p class="text-xs text-[#0A3161]/80 font-bold truncate">"{{ editingTask?.title }}"</p>
                    </div>
                    <button @click="showAssignModal = false" class="text-[#0A3161]/50 hover:text-[#B31942] cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="space-y-4 pt-4 flex-1 overflow-y-auto">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#0A3161]">Select Users to Assign:</span>
                        <div class="space-x-2 text-[11px]">
                            <button type="button" @click="selectAllAssignUsers" class="text-[#0A3161] font-bold hover:underline cursor-pointer">
                                Select All
                            </button>
                            <span class="text-gray-300">|</span>
                            <button type="button" @click="clearAssignUsers" class="text-[#B31942] font-bold hover:underline cursor-pointer">
                                Clear All
                            </button>
                        </div>
                    </div>

                    <!-- User Selection Checkbox List -->
                    <div class="border border-gray-200 rounded-xl max-h-56 overflow-y-auto divide-y divide-gray-100 bg-gray-50/50 p-1">
                        <label
                            v-for="u in users"
                            :key="u.id"
                            class="flex items-center justify-between p-2 rounded-lg hover:bg-white transition-colors cursor-pointer text-xs"
                        >
                            <div class="flex items-center space-x-2.5 min-w-0">
                                <input
                                    type="checkbox"
                                    :value="u.id"
                                    v-model="assigneeUserIds"
                                    class="w-4 h-4 text-[#0A3161] rounded-sm focus:ring-[#0A3161] cursor-pointer"
                                >
                                <div class="min-w-0">
                                    <div class="font-bold text-[#0A3161] truncate">{{ u.name }}</div>
                                    <div class="text-[10px] text-[#0A3161]/60 truncate">{{ u.email }}</div>
                                </div>
                            </div>
                            <span :class="['px-2 py-0.2 rounded-full text-[9px] font-extrabold uppercase shrink-0', getRoleBadgeClass(u.role)]">
                                {{ u.role || 'user' }}
                            </span>
                        </label>
                    </div>

                    <p class="text-[11px] text-[#0A3161]/70">
                        {{ assigneeUserIds.length > 0 ? `Assigned to ${assigneeUserIds.length} user(s)` : 'No users selected. Task will be unassigned.' }}
                    </p>

                    <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                        <button
                            type="button"
                            @click="showAssignModal = false"
                            class="px-4 py-2 rounded-xl text-sm font-semibold border border-[#B31942]/30 text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="saveAssigneesSubmit"
                            :disabled="isSubmittingAssign"
                            class="px-4 py-2 rounded-xl text-sm font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50"
                        >
                            {{ isSubmittingAssign ? 'Saving...' : 'Save Assignees' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 3: BULK ASSIGN MULTIPLE TODOS TO MULTIPLE USERS -->
        <!-- ========================================== -->
        <div
            v-if="showBulkAssignModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
        >
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl border border-gray-100 max-h-[90vh] flex flex-col">
                <!-- Modal Header -->
                <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                    <div>
                        <h3 class="text-lg font-bold text-[#B31942]">Bulk Assign Tasks</h3>
                        <p class="text-xs text-[#0A3161]/70">Assign multiple To-Dos to multiple users at once</p>
                    </div>
                    <button @click="showBulkAssignModal = false" class="text-[#0A3161]/50 hover:text-[#B31942] cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Modal Body: 2 Columns for Tasks and Users -->
                <div class="space-y-4 pt-4 flex-1 overflow-y-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Column 1: Select Tasks -->
                        <div class="flex flex-col border border-gray-200 rounded-xl p-3 bg-gray-50/50">
                            <!-- Top Header of Column 1 -->
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold text-[#0A3161]">
                                    1. Select Tasks ({{ bulkSelectedTodoIds.length }}/{{ filteredBulkTasks.length }})
                                </span>
                                <div class="space-x-2 text-[11px]">
                                    <button type="button" @click="selectAllBulkTodos" class="text-[#0A3161] font-bold hover:underline cursor-pointer">
                                        All
                                    </button>
                                    <span class="text-gray-300">|</span>
                                    <button type="button" @click="clearAllBulkTodos" class="text-[#B31942] font-bold hover:underline cursor-pointer">
                                        Clear
                                    </button>
                                </div>
                            </div>

                            <!-- Filter Tasks by Person / Assignee -->
                            <div class="space-y-1.5 mb-2.5">
                                <div class="flex items-center justify-between">
                                    <label class="text-[11px] font-bold text-[#0A3161]">
                                        Filter Tasks by Person:
                                    </label>
                                    <button
                                        v-if="bulkTaskUserFilter !== 'all'"
                                        type="button"
                                        @click="bulkTaskUserFilter = 'all'"
                                        class="text-[10px] text-[#B31942] font-bold hover:underline cursor-pointer"
                                    >
                                        (Show All)
                                    </button>
                                </div>
                                <select
                                    v-model="bulkTaskUserFilter"
                                    class="w-full text-xs font-semibold py-1.5 px-2.5 rounded-lg border border-[#0A3161]/25 bg-white text-[#0A3161] focus:ring-1 focus:ring-[#0A3161] focus:outline-none cursor-pointer"
                                >
                                    <option value="all">All Tasks ({{ tasks.length }})</option>
                                    <option
                                        v-for="u in users"
                                        :key="u.id"
                                        :value="String(u.id)"
                                    >
                                        Assigned to: {{ u.name }} ({{ getTaskCountAssignedToUser(u.id) }})
                                    </option>
                                    <option value="unassigned">Unassigned Tasks ({{ getUnassignedTaskCount() }})</option>
                                </select>

                                <!-- Search Input for Tasks -->
                                <div class="relative">
                                    <input
                                        v-model="bulkTaskSearch"
                                        type="text"
                                        placeholder="Search task title..."
                                        class="w-full pl-7 pr-2.5 py-1 text-xs bg-white border border-gray-200 rounded-lg text-[#0A3161] placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-[#0A3161]"
                                    >
                                    <svg class="w-3.5 h-3.5 text-gray-400 absolute left-2 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                                    </svg>
                                </div>
                            </div>

                            <!-- Tasks Checkbox List -->
                            <div class="space-y-1.5 overflow-y-auto max-h-56 pr-1 divide-y divide-gray-100">
                                <label
                                    v-for="t in filteredBulkTasks"
                                    :key="t.id"
                                    class="flex items-start space-x-2.5 p-2 rounded-lg hover:bg-white transition-colors cursor-pointer text-xs"
                                >
                                    <input
                                        type="checkbox"
                                        :value="t.id"
                                        v-model="bulkSelectedTodoIds"
                                        class="w-4 h-4 mt-0.5 text-[#0A3161] rounded-sm focus:ring-[#0A3161] cursor-pointer shrink-0"
                                    >
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-[#0A3161] truncate" :title="t.title">{{ t.title }}</div>
                                        <div class="flex items-center space-x-1.5 text-[10px] text-gray-500 mt-0.5">
                                            <span :class="t.completed ? 'text-[#0A3161] font-bold' : 'text-[#B31942] font-bold'">
                                                {{ t.completed ? 'Completed' : 'Pending' }}
                                            </span>
                                            <span>&bull;</span>
                                            <span class="truncate" :title="t.userName">{{ t.userName || 'Unassigned' }}</span>
                                        </div>
                                    </div>
                                </label>
                                <div v-if="filteredBulkTasks.length === 0" class="p-4 text-center text-xs text-gray-500">
                                    No tasks match the selected filter.
                                </div>
                            </div>
                        </div>

                        <!-- Column 2: Select Users -->
                        <div class="flex flex-col border border-gray-200 rounded-xl p-3 bg-gray-50/50">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold text-[#0A3161]">
                                    2. Select Users ({{ bulkSelectedUserIds.length }}/{{ users.length }})
                                </span>
                                <div class="space-x-2 text-[11px]">
                                    <button type="button" @click="selectAllBulkUsers" class="text-[#0A3161] font-bold hover:underline cursor-pointer">
                                        All
                                    </button>
                                    <span class="text-gray-300">|</span>
                                    <button type="button" @click="clearAllBulkUsers" class="text-[#B31942] font-bold hover:underline cursor-pointer">
                                        Clear
                                    </button>
                                </div>
                            </div>
                            <div class="space-y-1.5 overflow-y-auto max-h-56 pr-1 divide-y divide-gray-100">
                                <label
                                    v-for="u in users"
                                    :key="u.id"
                                    class="flex items-center justify-between p-2 rounded-lg hover:bg-white transition-colors cursor-pointer text-xs"
                                >
                                    <div class="flex items-center space-x-2.5 min-w-0">
                                        <input
                                            type="checkbox"
                                            :value="u.id"
                                            v-model="bulkSelectedUserIds"
                                            class="w-4 h-4 text-[#0A3161] rounded-sm focus:ring-[#0A3161] cursor-pointer shrink-0"
                                        >
                                        <div class="min-w-0">
                                            <div class="font-bold text-[#0A3161] truncate">{{ u.name }}</div>
                                            <div class="text-[10px] text-[#0A3161]/60 truncate">{{ u.email }}</div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-1.5 shrink-0 ml-2">
                                        <button
                                            type="button"
                                            @click.stop="bulkTaskUserFilter = String(u.id)"
                                            class="text-[10px] font-bold text-[#0A3161] hover:text-white hover:bg-[#0A3161] px-1.5 py-0.5 rounded border border-[#0A3161]/30 transition-colors cursor-pointer"
                                            :title="'Filter tasks assigned to ' + u.name"
                                        >
                                            Filter tasks
                                        </button>
                                        <span :class="['px-2 py-0.2 rounded-full text-[9px] font-extrabold uppercase shrink-0', getRoleBadgeClass(u.role)]">
                                            {{ u.role || 'client' }}
                                        </span>
                                    </div>
                                </label>
                                <div v-if="users.length === 0" class="p-4 text-center text-xs text-gray-500">
                                    No users available.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Assignment Mode Selection (Matches Image 1) -->
                    <div class="border border-gray-200 rounded-xl p-3 bg-gray-50/50">
                        <span class="block text-xs font-bold text-[#0A3161] mb-2">Assignment Mode:</span>
                        <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-[#0A3161]">
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input
                                    type="radio"
                                    value="attach"
                                    v-model="bulkAction"
                                    class="w-4 h-4 text-[#0A3161] focus:ring-[#0A3161] cursor-pointer"
                                >
                                <span>Add to existing assignees (keep current users)</span>
                            </label>
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input
                                    type="radio"
                                    value="sync"
                                    v-model="bulkAction"
                                    class="w-4 h-4 text-[#0A3161] focus:ring-[#0A3161] cursor-pointer"
                                >
                                <span>Replace current assignees (set only selected)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                    <span class="text-xs text-gray-500 font-medium">
                        {{ bulkSelectedTodoIds.length }} task(s) selected &bull; {{ bulkSelectedUserIds.length }} user(s) selected
                    </span>
                    <div class="flex items-center space-x-2.5">
                        <button
                            type="button"
                            @click="showBulkAssignModal = false"
                            class="px-4 py-2 rounded-xl text-sm font-semibold border border-[#B31942]/30 text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="submitBulkAssign"
                            :disabled="bulkSelectedTodoIds.length === 0 || bulkSelectedUserIds.length === 0 || isSubmittingBulk"
                            class="px-5 py-2 rounded-xl text-sm font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            {{ isSubmittingBulk ? 'Assigning...' : `Assign ${bulkSelectedTodoIds.length} Task(s) to ${bulkSelectedUserIds.length} User(s)` }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showTaskHistory" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/55 p-3 sm:p-5 backdrop-blur-[2px]" @click.self="showTaskHistory = false">
            <section class="flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-white/70 bg-white shadow-[0_24px_80px_-20px_rgba(15,23,42,0.5)]">
                <header class="flex items-start justify-between gap-4 border-b border-slate-100 bg-gradient-to-r from-[#EAF1F8] to-white px-5 py-4 sm:px-6">
                    <div class="flex min-w-0 items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#0A3161] text-white shadow-sm">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l2.5 2.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="min-w-0 pt-0.5">
                            <h3 class="text-base font-extrabold text-[#0A3161] sm:text-lg">Task activity</h3>
                            <p class="mt-0.5 truncate text-sm text-slate-500">
                                {{ taskHistoryTitle }}
                                <span v-if="selectedUser" class="ml-1 font-semibold text-[#0A3161]">· {{ selectedUser.name }}</span>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="showTaskHistory = false" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-[#B31942]" aria-label="Close task history">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6L6 18"></path>
                        </svg>
                    </button>
                </header>
                <div class="min-h-0 flex-1 overflow-y-auto bg-slate-50/70 p-4 sm:p-6">
                    <p v-if="taskHistoryLoading" class="rounded-xl border border-slate-200 bg-white py-10 text-center text-sm text-slate-500">Loading task activity...</p>
                    <p v-else-if="taskHistoryError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-8 text-center text-sm font-semibold text-[#B31942]">{{ taskHistoryError }}</p>
                    <div v-else-if="taskHistoryItems.length === 0" class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-600">No activity yet</p>
                        <p class="mt-1 text-xs text-slate-400">Assignment and progress updates will appear here.</p>
                    </div>
                    <div v-else class="space-y-4">
                        <section v-for="(cycle, index) in taskHistoryCycles" :key="cycle.id" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-white px-4 py-3">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#EAF1F8] text-xs font-extrabold text-[#0A3161]">{{ index + 1 }}</span>
                                    <div class="min-w-0">
                                        <h4 class="truncate text-sm font-bold text-[#0A3161]">{{ cycle.userName }}</h4>
                                        <p class="text-[11px] text-slate-500">Assignment cycle</p>
                                    </div>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-500">
                                    {{ cycle.events.length }} {{ cycle.events.length === 1 ? 'update' : 'updates' }}
                                </span>
                            </header>
                            <ol class="divide-y divide-slate-100 px-4">
                                <li v-for="entry in cycle.events" :key="entry.id" class="relative flex gap-3 py-3">
                                    <span :class="[
                                        'relative z-10 mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full',
                                        entry.event_type === 'assigned' ? 'bg-blue-50 text-[#0A3161]' : (entry.event_type === 'unassigned' ? 'bg-rose-50 text-[#B31942]' : 'bg-emerald-50 text-emerald-700')
                                    ]">
                                        <svg v-if="entry.event_type === 'assigned'" class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"></path>
                                        </svg>
                                        <svg v-else-if="entry.event_type === 'unassigned'" class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14"></path>
                                        </svg>
                                        <svg v-else class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold leading-5 text-slate-800">{{ formatHistoryEntry(entry) }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            <span class="font-medium text-slate-600">{{ entry.actor_name }}</span>
                                            <span class="px-1 text-slate-300">·</span>
                                            <time>{{ formatHistoryDate(entry.created_at) }}</time>
                                        </p>
                                    </div>
                                </li>
                            </ol>
                        </section>
                    </div>
                </div>
            </section>
        </div>
        <!-- ══════════ FOLDER PREVIEW POPUP ══════════ -->
        <div v-if="showFolderPreview" class="fixed inset-0 z-[70] flex items-center justify-center bg-[#0A3161]/50 backdrop-blur-sm p-3 sm:p-5" @click.self="showFolderPreview = false">
            <section class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-white/70 bg-white shadow-[0_24px_80px_-20px_rgba(15,23,42,0.5)]">
                <!-- Header -->
                <header class="flex items-center justify-between gap-4 border-b border-[#0A3161]/10 bg-gradient-to-r from-[#EAF1F8] to-white px-5 py-4 sm:px-6 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#0A3161] text-white shadow-sm">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-extrabold text-[#0A3161] sm:text-lg truncate">Documents & Files</h3>
                            <p class="text-xs text-[#0A3161]/60 truncate font-medium">{{ folderPreviewUser?.name }} · {{ folderPreviewUser?.email }}</p>
                        </div>
                    </div>
                    <button type="button" @click="showFolderPreview = false" class="rounded-lg p-2 text-[#0A3161]/40 transition hover:bg-[#EAF1F8] hover:text-[#B31942] cursor-pointer shrink-0" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>
                </header>

                <!-- Body -->
                <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6 space-y-3">
                    <!-- Loading -->
                    <div v-if="folderPreviewLoading" class="flex items-center justify-center py-16 text-sm text-[#0A3161]/60" role="status">
                        <svg class="animate-spin h-5 w-5 mr-2 text-[#0A3161]" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                        </svg>
                        Loading folders...
                    </div>

                    <div v-else-if="folderPreviewError" class="rounded-xl border border-[#B31942]/20 bg-[#FDF0F3] px-4 py-8 text-center">
                        <p class="text-sm font-semibold text-[#941334]">{{ folderPreviewError }}</p>
                        <button
                            type="button"
                            @click="openFolderPreview(folderPreviewUser)"
                            class="mt-3 rounded-lg bg-[#0A3161] px-3 py-2 text-xs font-bold text-white hover:bg-[#06254A]"
                        >
                            Try again
                        </button>
                    </div>

                    <!-- Empty -->
                    <div v-else-if="folderPreviewData.length === 0" class="rounded-xl border border-dashed border-[#0A3161]/20 bg-[#EAF1F8]/30 px-4 py-14 text-center">
                        <svg class="mx-auto h-10 w-10 text-[#0A3161]/25 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                        </svg>
                        <p class="text-sm font-semibold text-[#0A3161]/50">No folders created yet</p>
                    </div>

                    <!-- Folder List -->
                    <div v-else class="space-y-3">
                        <div v-for="folder in folderPreviewData" :key="folder.id" class="rounded-xl border border-[#0A3161]/12 overflow-hidden">
                            <!-- Folder Header (clickable to expand/collapse) -->
                            <button
                                type="button"
                                @click="togglePreviewFolder(folder.id)"
                                class="w-full flex items-center justify-between px-4 py-3 bg-[#EAF1F8]/50 hover:bg-[#EAF1F8] transition-colors cursor-pointer"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <svg class="w-5 h-5 text-[#0A3161] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                                    </svg>
                                    <span class="text-sm font-bold text-[#0A3161] truncate">{{ folder.name }}</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="text-[10px] font-semibold text-[#0A3161]/60 bg-white border border-[#0A3161]/15 px-2 py-0.5 rounded-full">
                                        {{ folder.fileCount }} file{{ folder.fileCount !== 1 ? 's' : '' }}
                                    </span>
                                    <span v-if="folder.subfolders && folder.subfolders.length" class="text-[10px] font-semibold text-[#B31942]/70 bg-[#FDF0F3] border border-[#B31942]/15 px-2 py-0.5 rounded-full">
                                        {{ folder.subfolders.length }} subfolder{{ folder.subfolders.length !== 1 ? 's' : '' }}
                                    </span>
                                    <svg :class="['w-4 h-4 text-[#0A3161]/50 transition-transform', expandedPreviewFolders.has(folder.id) ? 'rotate-180' : '']" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                            </button>

                            <!-- Expanded Content: Subfolders & Files -->
                            <div v-if="expandedPreviewFolders.has(folder.id)" class="border-t border-[#0A3161]/8 bg-white">
                                <div class="px-4 py-3 space-y-3">
                                    <!-- Subfolders -->
                                    <div v-if="folder.subfolders && folder.subfolders.length" class="space-y-1.5">
                                        <span class="text-[10px] font-bold text-[#0A3161]/50 uppercase tracking-wider">Subfolders</span>
                                        <div class="flex flex-wrap gap-1.5">
                                            <span v-for="sub in folder.subfolders" :key="sub.id || sub.name" class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/12 rounded-lg">
                                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                                {{ sub.name }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Files -->
                                    <div v-if="folder.files && folder.files.length">
                                        <span class="text-[10px] font-bold text-[#0A3161]/50 uppercase tracking-wider block mb-1.5">Files</span>
                                        <div class="space-y-1.5">
                                            <div v-for="file in folder.files" :key="file.id" class="flex items-center justify-between px-3 py-2 bg-[#EAF1F8]/30 border border-[#0A3161]/8 rounded-lg text-xs">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <svg class="w-4 h-4 text-[#B31942] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                    </svg>
                                                    <div class="min-w-0">
                                                        <span class="font-semibold text-[#0A3161] truncate block">{{ file.name }}</span>
                                                        <span v-if="file.sub_folder || file.subFolder" class="text-[10px] text-[#0A3161]/50">in {{ file.sub_folder || file.subFolder }}</span>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-2 shrink-0 text-[10px] text-[#0A3161]/50">
                                                    <span>{{ file.type || 'doc' }}</span>
                                                    <span v-if="file.size">· {{ file.size }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- No files -->
                                    <p v-if="(!folder.files || folder.files.length === 0) && (!folder.subfolders || folder.subfolders.length === 0)" class="text-xs text-[#0A3161]/40 italic py-2 text-center">
                                        Empty folder — no subfolders or files
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <footer class="border-t border-[#0A3161]/10 bg-[#EAF1F8]/30 px-5 py-3 flex items-center justify-between shrink-0">
                    <span class="text-xs text-[#0A3161]/50 font-medium">{{ folderPreviewData.length }} folder{{ folderPreviewData.length !== 1 ? 's' : '' }}</span>
                    <Link
                        :href="`/directories?userId=${folderPreviewUser?.id}&file=false`"
                        class="text-xs font-bold text-[#B31942] hover:underline"
                    >
                        Open Full View →
                    </Link>
                </footer>
            </section>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import TodoAttachmentPicker from '@/Components/TodoAttachmentPicker.vue';
import TodoAttachmentsManager from '@/Components/TodoAttachmentsManager.vue';

const props = defineProps({
    initialUsers: {
        type: Array,
        default: () => []
    },
    usersPagination: {
        type: Object,
        default: () => ({ current_page: 1, last_page: 1, per_page: 20, total: 0, from: null, to: null })
    },
    initialClients: {
        type: Array,
        default: () => []
    },
    totalCount: {
        type: Number,
        default: 0
    },
    initialTodos: {
        type: Array,
        default: () => []
    },
    todosPagination: {
        type: Object,
        default: () => ({ current_page: 1, last_page: 1, per_page: 20, total: 0, from: null, to: null })
    }
});

const layoutRef = ref(null);
const showTaskHistory = ref(false);
const taskHistoryLoading = ref(false);
const taskHistoryError = ref('');
const taskHistoryTitle = ref('');
const taskHistoryItems = ref([]);
const taskHistoryCycles = computed(() => {
    const cycles = new Map();
    taskHistoryItems.value.forEach((entry) => {
        const key = entry.cycle_id ?? `legacy-${entry.id}`;
        if (!cycles.has(key)) {
            cycles.set(key, {
                id: key,
                userName: entry.affected_user_name || 'Task assignee',
                events: [],
            });
        }
        cycles.get(key).events.push(entry);
    });
    return Array.from(cycles.values());
});

async function openTaskHistory(task) {
    showTaskHistory.value = true;
    taskHistoryTitle.value = task.title;
    taskHistoryItems.value = [];
    taskHistoryError.value = '';
    taskHistoryLoading.value = true;
    try {
        const response = await axios.get(`/api/v1/todos/${task.id}/history`, {
            params: { selected_user_id: selectedUser.value?.id },
        });
        taskHistoryItems.value = response.data?.data?.history || [];
    } catch (error) {
        console.error('Failed to load task history:', error);
        taskHistoryError.value = error.response?.data?.message || 'Unable to load task history.';
    } finally {
        taskHistoryLoading.value = false;
    }
}

function formatHistoryEntry(entry) {
    const user = entry.affected_user_name || 'a user';
    const status = (value) => (value || '').replace('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
    if (entry.event_type === 'assigned' && entry.from_user_name && entry.to_user_name) {
        return `Task reassigned from ${entry.from_user_name} to ${entry.to_user_name}`;
    }
    if (entry.event_type === 'assigned') return `${user} was assigned to this task`;
    if (entry.event_type === 'unassigned') return `${user} was unassigned from this task`;
    return `${user}'s status changed from ${status(entry.from_value)} to ${status(entry.to_value)}`;
}

function formatHistoryDate(value) {
    return value ? new Date(value).toLocaleString() : '';
}
const searchQuery = ref('');
const userFilter = ref('all');
const isLoading = ref(false);

// ═══════ FOLDER PREVIEW POPUP STATE ═══════
const showFolderPreview = ref(false);
const folderPreviewUser = ref(null);
const folderPreviewData = ref([]);
const folderPreviewLoading = ref(false);
const folderPreviewError = ref('');
const expandedPreviewFolders = ref(new Set());
let folderPreviewRequest = 0;

async function openFolderPreview(user) {
    const requestId = ++folderPreviewRequest;
    folderPreviewUser.value = user;
    folderPreviewData.value = [];
    folderPreviewError.value = '';
    expandedPreviewFolders.value = new Set();
    folderPreviewLoading.value = true;
    showFolderPreview.value = true;

    try {
        const res = await axios.get(`/api/v1/admin/users/${user.id}/folder-tree`);
        if (!Array.isArray(res.data?.data)) {
            throw new Error('The folder list response was invalid.');
        }
        if (requestId === folderPreviewRequest) {
            folderPreviewData.value = res.data.data.map(folder => ({
                ...folder,
                subfolders: Array.isArray(folder.subfolders) ? folder.subfolders : [],
                files: Array.isArray(folder.files) ? folder.files : [],
            }));
        }
    } catch (err) {
        console.error('Failed to load folders:', err);
        if (requestId === folderPreviewRequest) {
            folderPreviewError.value = 'Unable to load this user’s folders. Please try again.';
        }
    } finally {
        if (requestId === folderPreviewRequest) {
            folderPreviewLoading.value = false;
        }
    }
}

function togglePreviewFolder(folderId) {
    if (expandedPreviewFolders.value.has(folderId)) {
        expandedPreviewFolders.value.delete(folderId);
        expandedPreviewFolders.value = new Set(expandedPreviewFolders.value);
        return;
    }

    expandedPreviewFolders.value.add(folderId);
    expandedPreviewFolders.value = new Set(expandedPreviewFolders.value);
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        return d.toLocaleDateString('en-GB') + ' ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } catch {
        return dateStr;
    }
}

function mapUserRecord(u) {
    const regDate = u.registerDate || (u.created_at ? formatDate(u.created_at) : '-');
    const lastLoginDate = u.lastLogin || (u.last_login_at ? formatDate(u.last_login_at) : 'Never');

    return {
        id: u.id,
        name: u.name || `${u.first_name || ''} ${u.last_name || ''}`.trim() || 'User',
        first_name: u.first_name || '',
        last_name: u.last_name || '',
        email: u.email || '',
        role: u.role || 'client',
        status: u.status || 'active',
        is_verified: u.is_verified ?? (!u.email_verified_at ? u.status === 'active' : true),
        phone: u.phone || '',
        city: u.city || '',
        totalFiles: u.totalFiles ?? u.total_files ?? 0,
        filesModified: u.filesModified ?? u.files_modified ?? 0,
        registerDate: regDate,
        lastLogin: lastLoginDate,
        last_login_at: u.last_login_at,
        created_at: u.created_at,
        updated_at: u.updated_at,
        folders: Array.isArray(u.folders) ? u.folders : [],
        subfolders: Array.isArray(u.subfolders) ? u.subfolders : [],
        files: Array.isArray(u.files) ? u.files.map(f => ({
            id: f.id,
            folder_id: f.folder_id,
            folder_name: f.folder_name || '',
            name: f.name,
            subFolder: f.subFolder ?? f.sub_folder ?? '',
            folder_name: f.folder_name || '',
            type: f.type || 'doc',
            size: f.size || '512 KB',
            uploadedAt: f.uploadedAt || '',
            adminNote: f.admin_note || '',
            url: f.url || '',
        })) : [],
    };
}

// Compute incoming dynamic users from props passed by UserController
const incomingUsers = computed(() => {
    if (Array.isArray(props.initialUsers) && props.initialUsers.length > 0) {
        return props.initialUsers;
    }
    if (Array.isArray(props.initialClients) && props.initialClients.length > 0) {
        return props.initialClients;
    }
    return [];
});

const users = ref(incomingUsers.value.map(mapUserRecord));
const usersPagination = ref({ ...props.usersPagination });

// Keep reactive with any Inertia updates
watch(incomingUsers, (newUsers) => {
    if (newUsers && newUsers.length > 0) {
        users.value = newUsers.map(mapUserRecord);
    }
}, { deep: true, immediate: true });

// Live DB query function: Fetch users directly from database with filters
async function fetchUsersFromDb(page = 1) {
    isLoading.value = true;
    try {
        const params = {};
        if (searchQuery.value.trim()) {
            params.search = searchQuery.value.trim();
        }
        if (userFilter.value && userFilter.value !== 'all') {
            if (userFilter.value.startsWith('role_')) {
                params.role = userFilter.value.replace('role_', '');
            } else if (['active', 'inactive'].includes(userFilter.value)) {
                params.status = userFilter.value;
            }
        }
        params.page = page;
        params.per_page = usersPerPage.value;
        const res = await axios.get('/api/v1/users', { params });
        if (res.data?.status === 'success' && Array.isArray(res.data.data)) {
            users.value = res.data.data.map(mapUserRecord);
            usersPagination.value = res.data.pagination;
            usersCurrentPage.value = res.data.pagination.current_page;
        }
    } catch (err) {
        console.error('Failed to query users from database:', err);
        layoutRef.value?.triggerToast('Failed to query users from database');
    } finally {
        isLoading.value = false;
    }
}

let searchDebounceTimer = null;
watch(searchQuery, () => {
    clearTimeout(searchDebounceTimer);
    usersCurrentPage.value = 1;
    searchDebounceTimer = setTimeout(() => {
        fetchUsersFromDb(1);
    }, 250);
});

watch(userFilter, () => {
    usersCurrentPage.value = 1;
    fetchUsersFromDb(1);
});

// Also fetch dynamically from DB if empty on initial hydration
onMounted(async () => {
    if (users.value.length === 0) {
        fetchUsersFromDb();
    }
});

function getRoleBadgeClass(role) {
    switch (role?.toLowerCase()) {
        case 'admin':
            return 'bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/30';
        case 'consultant':
        case 'promoter':
            return 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/30';
        case 'user':
        default:
            return 'bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/30';
    }
}

// API: Toggle User Status (Synchronized directly with database)
async function toggleUserStatus(user) {
    if (!user || !user.id) return;
    const oldStatus = String(user.status || 'active').toLowerCase();
    const newStatus = oldStatus === 'active' ? 'inactive' : 'active';
    
    // Immediate UI update
    user.status = newStatus;
    const target = users.value.find(u => String(u.id) === String(user.id));
    if (target) target.status = newStatus;

    try {
        const response = await axios.post(`/api/v1/users/${user.id}/toggle-status`, {
            status: newStatus,
            _method: 'PATCH'
        });
        if (response.data?.status === 'success' && response.data?.data) {
            const confirmedStatus = String(response.data.data.status || newStatus).toLowerCase();
            user.status = confirmedStatus;
            if (target) target.status = confirmedStatus;
            layoutRef.value?.triggerToast(`User status set to ${confirmedStatus.toUpperCase()}`);
        } else {
            throw new Error(response.data?.message || 'Server error');
        }
    } catch (error) {
        console.warn('POST toggle-status failed in Clients/Index, trying PUT update:', error);
        try {
            const retryRes = await axios.put(`/api/v1/users/${user.id}`, {
                status: newStatus,
                first_name: user.first_name || (user.name ? user.name.split(' ')[0] : 'User'),
                last_name: user.last_name || (user.name ? user.name.split(' ').slice(1).join(' ') : ''),
                email: user.email,
            });
            if (retryRes.data?.status === 'success') {
                const confirmedStatus = String(retryRes.data.data.status || newStatus).toLowerCase();
                user.status = confirmedStatus;
                if (target) target.status = confirmedStatus;
                layoutRef.value?.triggerToast(`User status set to ${confirmedStatus.toUpperCase()}`);
                return;
            }
        } catch (retryError) {
            console.error('All status update attempts failed:', retryError);
        }

        user.status = oldStatus;
        if (target) target.status = oldStatus;
        layoutRef.value?.triggerToast('Failed to update user status in database');
    }
}

// Toggle Email Verification Status for User (Admin)
async function toggleUserVerify(user) {
    if (!user || !user.id) return;
    const oldVerified = user.is_verified;
    user.is_verified = !oldVerified;

    try {
        const res = await axios.post(`/api/v1/users/${user.id}/toggle-verify`, {
            _method: 'PATCH',
        });
        if (res.data?.status === 'success') {
            user.is_verified = res.data.data.is_verified;
            user.email_verified_at = res.data.data.email_verified_at;
            const target = users.value.find(u => u.id === user.id);
            if (target) {
                target.is_verified = res.data.data.is_verified;
                target.email_verified_at = res.data.data.email_verified_at;
            }
            layoutRef.value?.triggerToast(res.data.message);
        }
    } catch (err) {
        user.is_verified = oldVerified;
        layoutRef.value?.triggerToast('Failed to toggle verification status');
    }
}

function openChat(user) {
    layoutRef.value?.triggerToast(`Opening chat conversation with ${user.name}...`);
}

function getFileBadgeClass(type) {
    const t = (type || '').toLowerCase();
    if (t === 'pdf') {
        return 'bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/30';
    }
    if (['excel', 'csv', 'xlsx', 'xls'].includes(t)) {
        return 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/30';
    }
    if (['photo', 'image', 'jpg', 'png', 'jpeg'].includes(t)) {
        return 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/30';
    }
    if (t === 'video') {
        return 'bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/30';
    }
    return 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/30';
}

// Global search matching: matches user details, folders, subfolders, files
function userMatchesQuery(u, q) {
    if (!u || !q) return true;
    const lowerQ = q.toLowerCase().trim();
    if (!lowerQ) return true;

    // 1. User detail match
    if (
        (u.name && u.name.toLowerCase().includes(lowerQ)) ||
        (u.first_name && u.first_name.toLowerCase().includes(lowerQ)) ||
        (u.last_name && u.last_name.toLowerCase().includes(lowerQ)) ||
        (u.email && u.email.toLowerCase().includes(lowerQ)) ||
        (u.role && u.role.toLowerCase().includes(lowerQ)) ||
        (u.phone && u.phone.toLowerCase().includes(lowerQ)) ||
        (u.city && u.city.toLowerCase().includes(lowerQ))
    ) {
        return true;
    }

    // 2. Folder name match
    if (Array.isArray(u.folders) && u.folders.some(f => f.name && f.name.toLowerCase().includes(lowerQ))) {
        return true;
    }

    // 3. Subfolder name or File name or type match
    if (Array.isArray(u.files) && u.files.some(f =>
        (f.name && f.name.toLowerCase().includes(lowerQ)) ||
        (f.subFolder && f.subFolder.toLowerCase().includes(lowerQ)) ||
        (f.type && f.type.toLowerCase().includes(lowerQ)) ||
        (f.adminNote && f.adminNote.toLowerCase().includes(lowerQ))
    )) {
        return true;
    }

    return false;
}

function getMatchingFoldersForUser(user, q = searchQuery.value) {
    if (!user || !user.folders || !q || !q.trim()) return [];
    const lowerQ = q.toLowerCase().trim();
    return user.folders.filter(f => f.name && f.name.toLowerCase().includes(lowerQ));
}

function getMatchingFilesForUser(user, q = searchQuery.value) {
    if (!user || !user.files || !q || !q.trim()) return [];
    const lowerQ = q.toLowerCase().trim();
    return user.files.filter(f =>
        (f.name && f.name.toLowerCase().includes(lowerQ)) ||
        (f.subFolder && f.subFolder.toLowerCase().includes(lowerQ)) ||
        (f.type && f.type.toLowerCase().includes(lowerQ))
    );
}

function getMatchingSubfoldersForUser(user, q = searchQuery.value) {
    if (!user || !Array.isArray(user.subfolders) || !q || !q.trim()) return [];
    const lowerQ = q.toLowerCase().trim();
    return user.subfolders.filter(subfolder => subfolder.name?.toLowerCase().includes(lowerQ));
}

function getFolderName(user, folderId) {
    if (!user || !user.folders || !folderId) return 'Folder';
    const f = user.folders.find(folder => String(folder.id) === String(folderId));
    return f ? f.name : 'Folder';
}

function viewFileInNewTab(file) {
    if (!file) return;
    if (file.id) {
        window.open(`/files/${file.id}/view`, '_blank');
        return;
    }
    if (file.url) {
        window.open(file.url, '_blank');
        return;
    }
}

function getAdminFileUrl(file) {
    if (file.id) return `${window.location.origin}/files/${file.id}/view`;
    return file.url || '';
}

function downloadAdminFile(file) {
    if (!file) return;
    const url = file.id ? `/files/${file.id}/download` : file.url;
    if (!url) {
        layoutRef.value?.triggerToast('Download is not available for this file.');
        return;
    }

    const link = document.createElement('a');
    link.href = url;
    link.download = file.name || 'file';
    link.target = '_blank';
    document.body.appendChild(link);
    link.click();
    link.remove();
}

function printAdminFile(file) {
    const url = getAdminFileUrl(file);
    if (!url) {
        layoutRef.value?.triggerToast('This file cannot be opened for printing.');
        return;
    }

    const printWindow = window.open(url, '_blank');
    if (!printWindow) {
        layoutRef.value?.triggerToast('Allow pop-ups to open this file for printing.');
        return;
    }
    printWindow.addEventListener('load', () => {
        printWindow.focus();
        printWindow.print();
    });
}

async function shareAdminFile(file) {
    const url = getAdminFileUrl(file);
    if (!url) {
        layoutRef.value?.triggerToast('This file cannot be shared.');
        return;
    }

    try {
        if (navigator.share) {
            await navigator.share({ title: file.name || 'Shared file', url });
        } else {
            await navigator.clipboard.writeText(url);
            layoutRef.value?.triggerToast('File link copied to clipboard.');
        }
    } catch (error) {
        if (error.name !== 'AbortError') {
            console.error('Unable to share file:', error);
            layoutRef.value?.triggerToast('Unable to share this file.');
        }
    }
}

const filteredUsers = computed(() => {
    return users.value;
});

// -------------------------------------------------------------
// USERS PAGINATION
// -------------------------------------------------------------
const usersCurrentPage = ref(usersPagination.value.current_page || 1);
const usersPerPage = ref(usersPagination.value.per_page || 20);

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
    if (total <= 7) {
        return Array.from({ length: total }, (_, i) => i + 1);
    }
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

// Selected user to filter To-Do list
const selectedUser = ref(null);

function selectUser(user) {
    if (String(selectedUser.value?.id) === String(user.id)) {
        selectedUser.value = null;
    } else {
        selectedUser.value = user;
    }
}

function getUserNameById(userId) {
    if (!userId) return 'Unassigned';
    const found = users.value.find(u => String(u.id) === String(userId));
    return found ? found.name : 'User';
}

// -------------------------------------------------------------
// DYNAMIC TO-DO TASKS (Database backed via /api/v1/todos)
// -------------------------------------------------------------
const tasks = ref(Array.isArray(props.initialTodos) ? [...props.initialTodos] : []);
const tasksPagination = ref({ ...props.todosPagination });
const apiTaskCounts = ref({ total: tasksPagination.value.total || tasks.value.length, pending: 0, in_progress: 0, completed: 0 });
const updatingTaskIds = ref(new Set());

watch(() => props.initialTodos, (newTodos) => {
    if (Array.isArray(newTodos)) {
        tasks.value = [...newTodos];
    }
}, { deep: true });

// Helper to get normalized task status: 'pending' | 'in_progress' | 'completed'
// If a userId is passed (or selectedUser is active), it retrieves THAT user's personal task status!
function getTaskStatus(task, userId = null) {
    if (!task) return 'pending';
    const uid = userId ? Number(userId) : (selectedUser.value?.id ? Number(selectedUser.value.id) : null);

    if (uid) {
        if (task.user_statuses && task.user_statuses[uid]) {
            const uStat = task.user_statuses[uid];
            if (uStat.completed || uStat.status === 'completed') return 'completed';
            const s = String(uStat.status || '').toLowerCase();
            if (s === 'in_progress' || s === 'inprogress') return 'in_progress';
            return 'pending';
        }

        if (Array.isArray(task.assigned_users)) {
            const found = task.assigned_users.find(u => u && Number(u.id) === uid);
            if (found && (found.status || found.completed !== undefined)) {
                if (found.completed || found.status === 'completed') return 'completed';
                const s = String(found.status || '').toLowerCase();
                if (s === 'in_progress' || s === 'inprogress') return 'in_progress';
                return 'pending';
            }
        }

        if (!isTaskAssignedToUser(task, uid)) return 'pending';

        if (Number(task.user_id) === uid) {
            if (task.completed || task.status === 'completed') return 'completed';
            const taskStatus = String(task.status || '').toLowerCase();
            if (taskStatus === 'in_progress' || taskStatus === 'inprogress') return 'in_progress';
        }

        return 'pending';
    }

    if (task.completed || task.status === 'completed') return 'completed';
    const s = String(task.status || '').toLowerCase();
    if (s === 'in_progress' || s === 'inprogress') return 'in_progress';
    return 'pending';
}

function getTaskStatusSelectClass(task, userId = null) {
    const s = getTaskStatus(task, userId);
    if (s === 'completed') {
        return 'bg-[#0A3161] text-white border-[#0A3161] hover:bg-[#06254A]';
    }
    if (s === 'in_progress') {
        return 'bg-[#EAF1F8] text-[#0A3161] border-[#0A3161]/35 hover:border-[#0A3161]';
    }
    return 'bg-[#FDF0F3] text-[#B31942] border-[#B31942]/35 hover:border-[#B31942]';
}

// Compute task counts for a specific user: all, pending, in_progress, completed
function getUserTodoCounts(userId) {
    if (!userId) return { all: 0, pending: 0, in_progress: 0, completed: 0 };
    const uid = Number(userId);
    if (isNaN(uid) || uid <= 0) return { all: 0, pending: 0, in_progress: 0, completed: 0 };
    const userTasks = tasks.value.filter(t => isTaskAssignedToUser(t, uid));
    return {
        all: userTasks.length,
        pending: userTasks.filter(t => getTaskStatus(t, uid) === 'pending').length,
        in_progress: userTasks.filter(t => getTaskStatus(t, uid) === 'in_progress').length,
        completed: userTasks.filter(t => getTaskStatus(t, uid) === 'completed').length,
    };
}

// Status filter tabs for To-Do: All, Pending, In-Progress, Completed
const taskTabFilter = ref('all');
const taskFilterTabs = [
    { id: 'all', label: 'All' },
    { id: 'pending', label: 'Pending' },
    { id: 'in_progress', label: 'In-Progress' },
    { id: 'completed', label: 'Completed' },
];

function isTaskAssignedToUser(task, userId) {
    if (!task || !userId) return false;
    const uid = Number(userId);
    if (isNaN(uid) || uid <= 0) return false;
    if (Array.isArray(task.user_ids) && task.user_ids.length > 0) {
        return task.user_ids.map(Number).includes(uid);
    }
    if (Array.isArray(task.assigned_users) && task.assigned_users.length > 0) {
        return task.assigned_users.some(u => u && typeof u === 'object' && Number(u.id) === uid);
    }
    return task.user_id ? Number(task.user_id) === uid : false;
}

const selectedUserTaskCount = computed(() => {
    if (!selectedUser.value || !selectedUser.value.id) return 0;
    const uid = Number(selectedUser.value.id);
    return tasks.value.filter(t => isTaskAssignedToUser(t, uid)).length;
});

const taskCounts = computed(() => {
    if (!selectedUser.value?.id) {
        return {
            all: apiTaskCounts.value.total,
            pending: apiTaskCounts.value.pending,
            in_progress: apiTaskCounts.value.in_progress,
            completed: apiTaskCounts.value.completed,
        };
    }
    const uid = selectedUser.value?.id ? Number(selectedUser.value.id) : null;
    const list = uid
        ? tasks.value.filter(t => isTaskAssignedToUser(t, uid))
        : tasks.value;
    return {
        all: list.length,
        pending: list.filter(t => getTaskStatus(t, uid) === 'pending').length,
        in_progress: list.filter(t => getTaskStatus(t, uid) === 'in_progress').length,
        completed: list.filter(t => getTaskStatus(t, uid) === 'completed').length,
    };
});

const filteredTasks = computed(() => {
    const uid = selectedUser.value?.id ? Number(selectedUser.value.id) : null;
    let list = [...tasks.value];

    // 1. Filter by status tab (all / pending / in_progress / completed)
    if (taskTabFilter.value === 'pending') {
        list = list.filter(t => getTaskStatus(t, uid) === 'pending');
    } else if (taskTabFilter.value === 'in_progress') {
        list = list.filter(t => getTaskStatus(t, uid) === 'in_progress');
    } else if (taskTabFilter.value === 'completed') {
        list = list.filter(t => getTaskStatus(t, uid) === 'completed');
    }

    // 2. When a user is selected on the left:
    // List ALL tasks, and sort/pin tasks assigned to this user to the TOP!
    if (uid) {
        list.sort((a, b) => {
            const aAssigned = isTaskAssignedToUser(a, uid);
            const bAssigned = isTaskAssignedToUser(b, uid);
            if (aAssigned && !bAssigned) return -1;
            if (!aAssigned && bAssigned) return 1;
            return 0; // maintain relative order
        });
    }

    return list;
});

function setTaskFilter(status) {
    taskTabFilter.value = status;
    refreshTodos(1);
}

async function refreshTodos(page = 1) {
    try {
        const res = await axios.get('/api/v1/todos', {
            params: {
                page,
                per_page: tasksPagination.value.per_page || 20,
                status: taskTabFilter.value,
            },
        });
        if (res.data?.status === 'success' && Array.isArray(res.data.data)) {
            tasks.value = res.data.data;
            tasksPagination.value = res.data.pagination;
            apiTaskCounts.value = res.data.counts;
        }
    } catch (err) {
        console.error('Failed to reload todos:', err);
    }
}

async function toggleUserAssignmentForTask(task, user) {
    if (!task || !user || updatingTaskIds.value.has(task.id)) return;
    const uid = Number(user.id);
    const isCurrentlyAssigned = isTaskAssignedToUser(task, uid);

    updatingTaskIds.value.add(task.id);
    try {
        const res = await axios.post(`/api/v1/todos/${task.id}/users/${uid}/assignment`, {
            assigned: !isCurrentlyAssigned,
        });
        if (res.data?.status === 'success' && res.data.data) {
            const updated = res.data.data;
            const idx = tasks.value.findIndex(t => t.id === task.id);
            if (idx !== -1) {
                tasks.value[idx].completed = updated.completed;
                tasks.value[idx].status = updated.status;
                tasks.value[idx].user_id = updated.user_id;
                tasks.value[idx].user_ids = updated.user_ids;
                tasks.value[idx].assigned_users = updated.assigned_users;
                tasks.value[idx].userName = updated.userName;
                if (updated.user_statuses) tasks.value[idx].user_statuses = updated.user_statuses;
            }
            const msg = isCurrentlyAssigned
                ? `Removed ${user.name} from "${task.title}"`
                : `Assigned "${task.title}" to ${user.name}`;
            layoutRef.value?.triggerToast(msg);
        }
    } catch (err) {
        console.error('Failed to update task assignees:', err);
        layoutRef.value?.triggerToast('Failed to update task assignment');
    } finally {
        updatingTaskIds.value.delete(task.id);
    }
}

function getTaskAssignedUsers(task) {
    if (!task) return [];
    if (Array.isArray(task.assigned_users) && task.assigned_users.length > 0) {
        return task.assigned_users.filter(u => u && typeof u === 'object' && u.id);
    }
    if (Array.isArray(task.user_ids) && task.user_ids.length > 0) {
        return task.user_ids
            .map(id => users.value.find(u => u && Number(u.id) === Number(id)))
            .filter(Boolean);
    }
    if (task.user_id) {
        const found = users.value.find(u => u && Number(u.id) === Number(task.user_id));
        if (found) return [found];
    }
    return [];
}

// Modal State: Add Task (Multi-user assignment with strict validation)
const showAddTaskModal = ref(false);
const newTaskTitle = ref('');
const newTaskStatus = ref('pending');
const newTaskDueDate = ref('');
const newTaskUserIds = ref([]);
const newTaskFiles = ref([]);
const isSubmittingTask = ref(false);
const addTaskErrors = ref({ title: '', users: '' });

function validateAddTask() {
    let valid = true;
    addTaskErrors.value = { title: '', users: '' };

    if (!newTaskTitle.value || !newTaskTitle.value.trim()) {
        addTaskErrors.value.title = 'Task description is required.';
        valid = false;
    }

    if (!newTaskUserIds.value || newTaskUserIds.value.length === 0) {
        addTaskErrors.value.users = 'Please select at least one user to assign this task.';
        valid = false;
    }

    return valid;
}

function openAddTaskModal() {
    newTaskTitle.value = '';
    newTaskStatus.value = 'pending';
    newTaskDueDate.value = '';
    newTaskFiles.value = [];
    addTaskErrors.value = { title: '', users: '' };
    // If a user was clicked on the left, pre-select that user; otherwise start empty
    newTaskUserIds.value = selectedUser.value ? [selectedUser.value.id] : [];
    showAddTaskModal.value = true;
}

function selectAllNewTaskUsers() {
    newTaskUserIds.value = users.value.map(u => u.id);
    addTaskErrors.value.users = '';
}

function clearNewTaskUsers() {
    newTaskUserIds.value = [];
}

async function addTaskSubmit() {
    if (!validateAddTask()) {
        layoutRef.value?.triggerToast('Please complete all required fields');
        return;
    }
    isSubmittingTask.value = true;
    try {
        const payload = new FormData();
        payload.append('title', newTaskTitle.value.trim());
        payload.append('status', newTaskStatus.value || 'pending');
        payload.append('completed', newTaskStatus.value === 'completed' ? '1' : '0');
        if (newTaskDueDate.value) payload.append('due_date', newTaskDueDate.value);
        newTaskUserIds.value.forEach((userId) => payload.append('user_ids[]', userId));
        newTaskFiles.value.forEach((file) => payload.append('attachments[]', file));
        const res = await axios.post('/api/v1/todos', payload);
        if (res.data?.status === 'success' && res.data.data) {
            tasks.value.unshift(res.data.data);
            showAddTaskModal.value = false;
            newTaskTitle.value = '';
            newTaskDueDate.value = '';
            newTaskUserIds.value = [];
            newTaskFiles.value = [];
            addTaskErrors.value = { title: '', users: '' };
            const count = Array.isArray(res.data.data.user_ids) ? res.data.data.user_ids.length : 0;
            if (count === 1) {
                const assignedTo = getUserNameById(res.data.data.user_ids[0]);
                layoutRef.value?.triggerToast(`Task created and assigned to ${assignedTo}`);
            } else {
                layoutRef.value?.triggerToast(`Task created and assigned to ${count} users`);
            }
        }
    } catch (err) {
        console.error('Failed to create task:', err);
        const serverMsg = err.response?.data?.message || 'Failed to create task';
        layoutRef.value?.triggerToast(serverMsg);
    } finally {
        isSubmittingTask.value = false;
    }
}

function updateTodoAttachments(updatedTodo) {
    const task = tasks.value.find((item) => Number(item.id) === Number(updatedTodo.id));
    if (task) task.attachments = updatedTodo.attachments || [];
}

// Modal State: Bulk Assign (Assign multiple todos to multiple users with assignee filtering)
const showBulkAssignModal = ref(false);
const bulkSelectedTodoIds = ref([]);
const bulkSelectedUserIds = ref([]);
const bulkAction = ref('attach');
const isSubmittingBulk = ref(false);
const bulkTaskUserFilter = ref('all');
const bulkTaskSearch = ref('');

function getTaskCountAssignedToUser(userId) {
    if (!userId) return 0;
    const uid = Number(userId);
    return tasks.value.filter(t => isTaskAssignedToUser(t, uid)).length;
}

function getUnassignedTaskCount() {
    return tasks.value.filter(t => getTaskAssignedUsers(t).length === 0).length;
}

const filteredBulkTasks = computed(() => {
    let list = tasks.value;
    if (bulkTaskUserFilter.value === 'unassigned') {
        list = list.filter(t => getTaskAssignedUsers(t).length === 0);
    } else if (bulkTaskUserFilter.value !== 'all') {
        const uid = Number(bulkTaskUserFilter.value);
        list = list.filter(t => isTaskAssignedToUser(t, uid));
    }

    if (bulkTaskSearch.value?.trim()) {
        const q = bulkTaskSearch.value.trim().toLowerCase();
        list = list.filter(t => (t.title || '').toLowerCase().includes(q));
    }

    return list;
});

function openBulkAssignModal() {
    if (selectedUser.value && selectedUser.value.id) {
        bulkSelectedUserIds.value = [selectedUser.value.id];
        // Automatically filter tasks filled with this selected person!
        bulkTaskUserFilter.value = String(selectedUser.value.id);
    } else {
        bulkSelectedUserIds.value = [];
        bulkTaskUserFilter.value = 'all';
    }
    bulkSelectedTodoIds.value = [];
    bulkTaskSearch.value = '';
    bulkAction.value = 'attach';
    showBulkAssignModal.value = true;
}

function selectAllBulkTodos() {
    const idsToAdd = filteredBulkTasks.value.map(t => t.id);
    bulkSelectedTodoIds.value = Array.from(new Set([...bulkSelectedTodoIds.value, ...idsToAdd]));
}

function clearAllBulkTodos() {
    const idsToRemove = new Set(filteredBulkTasks.value.map(t => t.id));
    bulkSelectedTodoIds.value = bulkSelectedTodoIds.value.filter(id => !idsToRemove.has(id));
}

function selectAllBulkUsers() {
    bulkSelectedUserIds.value = users.value.map(u => u.id);
}

function clearAllBulkUsers() {
    bulkSelectedUserIds.value = [];
}

async function submitBulkAssign() {
    if (bulkSelectedTodoIds.value.length === 0) {
        layoutRef.value?.triggerToast('Please select at least 1 task to assign');
        return;
    }
    if (bulkSelectedUserIds.value.length === 0) {
        layoutRef.value?.triggerToast('Please select at least 1 user to assign');
        return;
    }

    isSubmittingBulk.value = true;
    try {
        const res = await axios.post('/api/v1/todos/bulk-assign', {
            todo_ids: bulkSelectedTodoIds.value,
            user_ids: bulkSelectedUserIds.value,
            action: bulkAction.value,
        });
        if (res.data?.status === 'success') {
            await refreshTodos();
            showBulkAssignModal.value = false;
            layoutRef.value?.triggerToast(res.data.message || 'Tasks assigned successfully');
        }
    } catch (err) {
        console.error('Failed to bulk assign tasks:', err);
        layoutRef.value?.triggerToast(err.response?.data?.message || 'Failed to bulk assign tasks');
    } finally {
        isSubmittingBulk.value = false;
    }
}

// Modal State: Assign multiple users to an existing task
const showAssignModal = ref(false);
const editingTask = ref(null);
const assigneeUserIds = ref([]);
const isSubmittingAssign = ref(false);

function openAssignModal(task) {
    editingTask.value = task;
    const currentAssigned = getTaskAssignedUsers(task);
    assigneeUserIds.value = currentAssigned.map(u => u.id);
    showAssignModal.value = true;
}

function selectAllAssignUsers() {
    assigneeUserIds.value = users.value.map(u => u.id);
}

function clearAssignUsers() {
    assigneeUserIds.value = [];
}

async function saveAssigneesSubmit() {
    if (!editingTask.value) return;
    isSubmittingAssign.value = true;
    try {
        const res = await axios.post(`/api/v1/todos/${editingTask.value.id}/assign`, {
            user_ids: assigneeUserIds.value,
            _method: 'PATCH',
        });
        if (res.data?.status === 'success' && res.data.data) {
            const updated = res.data.data;
            const idx = tasks.value.findIndex(t => t.id === editingTask.value.id);
            if (idx !== -1) {
                tasks.value[idx].user_ids = updated.user_ids;
                tasks.value[idx].assigned_users = updated.assigned_users;
                tasks.value[idx].userName = updated.userName;
                if (updated.user_statuses) tasks.value[idx].user_statuses = updated.user_statuses;
            }
            showAssignModal.value = false;
            layoutRef.value?.triggerToast('Task assignees updated successfully');
        }
    } catch (err) {
        console.error('Failed to update task assignees:', err);
        layoutRef.value?.triggerToast(err.response?.data?.message || 'Failed to update task assignees');
    } finally {
        isSubmittingAssign.value = false;
    }
}

function promptSelectUser() {
    layoutRef.value?.triggerToast('Please select a user on the left first to update task status');
}

// Set Task Status directly (Pending, In-Progress, or Completed)
// If a user is selected (or targetUserId provided), only THAT user's status is updated!
async function onTaskStatusChange(task, newStatus, targetUserId = null) {
    if (!task) return;
    const uid = targetUserId ? Number(targetUserId) : (selectedUser.value?.id ? Number(selectedUser.value.id) : null);
    
    // In admin side, a user MUST be selected to update task status
    if (!uid) {
        promptSelectUser();
        return;
    }
    if (!isTaskAssignedToUser(task, uid)) {
        layoutRef.value?.triggerToast('Assign this task to the selected user before changing its status.');
        return;
    }

    updatingTaskIds.value.add(task.id);
    const isComp = (newStatus === 'completed');

    // Optimistic UI update for this specific user
    if (!task.user_statuses) task.user_statuses = {};
    task.user_statuses[uid] = { status: newStatus, completed: isComp };
    if (Array.isArray(task.assigned_users)) {
        const found = task.assigned_users.find(u => u && Number(u.id) === uid);
        if (found) {
            found.status = newStatus;
            found.completed = isComp;
        }
    }

    try {
        const payload = {
            user_id: uid,
            status: newStatus,
            completed: isComp,
            _method: 'PATCH',
        };

        const res = await axios.post(`/api/v1/todos/${task.id}/toggle`, payload);
        if (res.data?.status === 'success') {
            const data = res.data.data;
            if (data?.user_statuses) {
                task.user_statuses = data.user_statuses;
            }
            if (data?.assigned_users) {
                task.assigned_users = data.assigned_users;
            }
            if (data?.status) {
                task.status = data.status;
                task.completed = data.completed;
            }
            const labelMap = {
                'pending': 'Pending',
                'in_progress': 'In-Progress',
                'completed': 'Completed',
            };
            const label = labelMap[newStatus] || newStatus;
            const targetName = getUserNameById(uid);
            layoutRef.value?.triggerToast(`Updated to ${label} for ${targetName}`);
        }
    } catch (err) {
        console.error('Failed to update task status:', err);
        layoutRef.value?.triggerToast(err.response?.data?.message || 'Failed to update task status');
        await refreshTodos();
    } finally {
        updatingTaskIds.value.delete(task.id);
    }
}

// Backward-compatible alias
const setTaskStatus = onTaskStatusChange;

// Delete Task (if a user is selected, delete/detach ONLY for that person without affecting others!)
async function deleteTask(task) {
    if (!task || updatingTaskIds.value.has(task.id)) return;
    const uid = selectedUser.value?.id ? Number(selectedUser.value.id) : null;
    const userName = uid ? getUserNameById(uid) : null;

    updatingTaskIds.value.add(task.id);
    try {
        const url = uid ? `/api/v1/todos/${task.id}?user_id=${uid}` : `/api/v1/todos/${task.id}`;
        const res = await axios.delete(url);

        if (res.data?.action === 'detached' && res.data.data) {
            // Task is still assigned to other users!
            // Update this task's assigned_users & user_statuses locally
            const updated = res.data.data;
            const idx = tasks.value.findIndex(t => t.id === task.id);
            if (idx !== -1) {
                tasks.value[idx].user_ids = updated.user_ids;
                tasks.value[idx].assigned_users = updated.assigned_users;
                tasks.value[idx].user_statuses = updated.user_statuses;
                tasks.value[idx].userName = updated.userName;
                tasks.value[idx].status = updated.status;
                tasks.value[idx].completed = updated.completed;
            }
            layoutRef.value?.triggerToast(`Task removed for ${userName} (retained for other assignees)`);
        } else {
            // Task deleted completely
            tasks.value = tasks.value.filter(t => t.id !== task.id);
            const msg = userName ? `Task deleted for ${userName}` : 'Task deleted successfully';
            layoutRef.value?.triggerToast(msg);
        }
    } catch (err) {
        console.error('Failed to delete task:', err);
        layoutRef.value?.triggerToast(err.response?.data?.message || 'Failed to delete task');
    } finally {
        updatingTaskIds.value.delete(task.id);
    }
}

// -------------------------------------------------------------
// COMPLETE PROCESS (Admin: Mark user process & tasks as complete)
// -------------------------------------------------------------
const isCompletingProcess = ref(false);
const completedProcessUserIds = ref([]);

function isUserProcessComplete(user) {
    if (!user || !user.id) return false;
    const uid = Number(user.id);
    if (isNaN(uid) || uid <= 0) return false;
    const userTasks = tasks.value.filter(t => isTaskAssignedToUser(t, uid));
    if (userTasks.length > 0) {
        return userTasks.every(t => getTaskStatus(t, uid) === 'completed');
    }
    return completedProcessUserIds.value.includes(uid);
}

const isProcessCompletedForSelectedUser = computed(() => {
    if (!selectedUser.value || !selectedUser.value.id) return false;
    return isUserProcessComplete(selectedUser.value);
});

async function completeUserProcess(user) {
    if (!user || !user.id) {
        promptSelectUser();
        return;
    }
    // Select this user in UI so the To-Do list focuses on them
    selectedUser.value = user;

    const uid = Number(user.id);
    const userTasks = tasks.value.filter(t => isTaskAssignedToUser(t, uid));
    const isAlreadyComplete = isUserProcessComplete(user);
    const targetStatus = !isAlreadyComplete;
    const targetStatusStr = targetStatus ? 'completed' : 'pending';

    isCompletingProcess.value = true;
    try {
        if (userTasks.length > 0) {
            await Promise.all(userTasks.map(t =>
                axios.post(`/api/v1/todos/${t.id}/toggle`, {
                    user_id: uid,
                    completed: targetStatus,
                    status: targetStatusStr,
                    _method: 'PATCH',
                }).then(() => {
                    if (!t.user_statuses) t.user_statuses = {};
                    t.user_statuses[uid] = { status: targetStatusStr, completed: targetStatus };
                    if (Array.isArray(t.assigned_users)) {
                        const found = t.assigned_users.find(u => u && Number(u.id) === uid);
                        if (found) {
                            found.status = targetStatusStr;
                            found.completed = targetStatus;
                        }
                    }
                })
            ));
        }

        if (targetStatus) {
            if (!completedProcessUserIds.value.includes(uid)) {
                completedProcessUserIds.value.push(uid);
            }
            layoutRef.value?.triggerToast(`Process completed for ${user.name}!`);
        } else {
            completedProcessUserIds.value = completedProcessUserIds.value.filter(id => id !== uid);
            layoutRef.value?.triggerToast(`Process reopened for ${user.name}`);
        }
    } catch (err) {
        console.error('Failed to update process status:', err);
        layoutRef.value?.triggerToast('Failed to update process status');
    } finally {
        isCompletingProcess.value = false;
    }
}

function completeProcessForSelectedUser() {
    if (!selectedUser.value || !selectedUser.value.id) {
        promptSelectUser();
        return;
    }
    completeUserProcess(selectedUser.value);
}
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
