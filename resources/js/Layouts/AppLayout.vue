<template>
    <div class="min-h-screen flex flex-col bg-[#EAF1F8] text-[#0A3161]">
        <!-- Top Navigation Bar -->
        <header class="bg-white border-b border-[#0A3161]/15 sticky top-0 z-40 px-4 sm:px-8 py-3.5 flex items-center justify-between shadow-xs">
            <div class="flex items-center space-x-3">
                <!-- Mobile Menu Toggle -->
                <button
                    @click="mobileSidebarOpen = !mobileSidebarOpen"
                    class="lg:hidden p-2 rounded-lg text-[#0A3161] hover:bg-[#EAF1F8] focus:outline-none cursor-pointer"
                    aria-label="Toggle menu"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>

                <!-- Employee Relationship Management Logo -->
                <Link href="/dashboard" class="flex items-center space-x-3 group cursor-pointer">
                    <img
                        src="/logo.png"
                        alt="Employee Relationship Management"
                        class="h-9 sm:h-11 w-auto max-w-[240px] sm:max-w-[280px] object-contain transition-transform duration-200 group-hover:scale-[1.02]"
                    />
                </Link>
            </div>

            <!-- Top Right Logout -->
            <div class="flex items-center space-x-4">
                <button
                    @click="handleLogout"
                    class="flex items-center space-x-1.5 text-[#B31942] hover:text-[#941334] font-bold text-sm px-3.5 py-1.5 rounded-xl hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                >
                    <span>Logout</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                </button>
            </div>
        </header>

        <div class="flex-1 flex w-full px-4 sm:px-6 lg:px-8 py-5 gap-6">
            <!-- Left Sidebar Navigation -->
            <aside
                :class="[
                    'fixed inset-y-0 left-0 z-30 w-64 bg-white lg:bg-transparent lg:static lg:w-60 shrink-0 transition-transform duration-200 ease-in-out pt-20 lg:pt-0 p-4 lg:p-0',
                    mobileSidebarOpen ? 'translate-x-0 shadow-xl lg:shadow-none' : '-translate-x-full lg:translate-x-0'
                ]"
            >
                <div class="bg-white border border-[#0A3161]/15 rounded-2xl p-4 shadow-2xs lg:sticky lg:top-20 space-y-4">
                    <!-- User Profile Area -->
                    <div class="px-1 pb-3 border-b border-[#0A3161]/10">
                        <div class="flex items-center space-x-3">
                            <div class="relative">
                                <img
                                    :src="isAdmin ? '/subLogo.png' : (authUser?.profile_photo_url || '/user-placeholder.svg')"
                                    :alt="isAdmin ? 'Employee Relationship Management' : `${authUser?.name || 'User'} profile photo`"
                                    :class="isAdmin
                                        ? 'h-9 sm:h-11 w-auto max-w-[240px] sm:max-w-[280px] object-contain transition-transform duration-200 group-hover:scale-[1.02]'
                                        : 'h-11 w-11 rounded-full object-cover border border-[#0A3161]/20'"
                                >
                                <span class="absolute bottom-0 right-0 w-3 h-3 bg-[#0A3161] border-2 border-white rounded-full"></span>
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-[#0A3161] text-sm truncate">
                                    {{ authUser?.name || 'Administrator' }}
                                </div>
                                <div class="text-[10px] font-bold text-[#B31942] uppercase tracking-wide">
                                    {{ authUser?.role || 'Admin' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation Links -->
                    <nav class="space-y-1 text-sm font-semibold text-[#0A3161]">
                       
                        <!-- Dashboard -->
                        <Link
                            href="/dashboard"
                            :class="[
                                'flex items-center space-x-3 px-3 py-2.5 rounded-xl transition-all cursor-pointer',
                                isDashboardActive
                                    ? 'bg-[#0A3161] text-white shadow-xs font-bold'
                                    : 'hover:bg-[#EAF1F8] text-[#0A3161] hover:text-[#0A3161]'
                            ]"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                            </svg>
                            <span>Dashboard</span>
                        </Link>
                        <Link
                            href="/chat"
                            :class="[
                                'flex items-center space-x-3 px-3 py-2.5 rounded-xl transition-all cursor-pointer',
                                page.url.startsWith('/chat')
                                    ? 'bg-[#0A3161] text-white shadow-xs font-bold'
                                    : 'hover:bg-[#EAF1F8] text-[#0A3161] hover:text-[#0A3161]'
                            ]"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.4 8.4 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.4 8.4 0 01-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 01-.9-3.8A8.5 8.5 0 018.7 3.9a8.4 8.4 0 013.8-.9h.5a8.5 8.5 0 018 8v.5z"></path>
                            </svg>
                            <span>Chat</span>
                        </Link>

                        <!-- ADMIN NAVIGATION (Admin only) -->
                        <template v-if="isAdmin">
                            <!-- Users -->
                            <Link
                                href="/users"
                                :class="[
                                    'flex items-center space-x-3 px-3 py-2.5 rounded-xl transition-all cursor-pointer',
                                    isDirectoriesActive
                                        ? 'bg-[#0A3161] text-white shadow-xs font-bold'
                                        : 'hover:bg-[#EAF1F8] text-[#0A3161] hover:text-[#0A3161]'
                                ]"
                            >
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10" stroke-width="2"></circle>
                                    <polyline points="12 6 12 12 16 14" stroke-width="2"></polyline>
                                </svg>
                                <span>Users</span>
                            </Link>

                            <!-- Manage Users -->
                            <Link
                                href="/manageUsers"
                                :class="[
                                    'flex items-center space-x-3 px-3 py-2.5 rounded-xl transition-all cursor-pointer',
                                    isManageUsersActive
                                        ? 'bg-[#0A3161] text-white shadow-xs font-bold'
                                        : 'hover:bg-[#EAF1F8] text-[#0A3161] hover:text-[#0A3161]'
                                ]"
                            >
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                </svg>
                                <span>Manage Users</span>
                            </Link>

                            <Link
                                href="/profile"
                                :class="[
                                    'flex items-center space-x-3 px-3 py-2.5 rounded-xl transition-all cursor-pointer',
                                    isProfileActive
                                        ? 'bg-[#0A3161] text-white shadow-xs font-bold'
                                        : 'hover:bg-[#EAF1F8] text-[#0A3161] hover:text-[#0A3161]'
                                ]"
                            >
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                <span>My Profile</span>
                            </Link>
                        </template>

                        <!-- USER NAVIGATION (Regular User only: Folders & Profile) -->
                        <template v-else>
                            <!-- My Folders & Files -->
                            <Link
                                href="/my-folders"
                                :class="[
                                    'flex items-center space-x-3 px-3 py-2.5 rounded-xl transition-all cursor-pointer',
                                    isMyFoldersActive
                                        ? 'bg-[#0A3161] text-white shadow-xs font-bold'
                                        : 'hover:bg-[#EAF1F8] text-[#0A3161] hover:text-[#0A3161]'
                                ]"
                            >
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                </svg>
                                <span>My Folders</span>
                            </Link>

                            <!-- My Profile -->
                            <Link
                                href="/profile"
                                :class="[
                                    'flex items-center space-x-3 px-3 py-2.5 rounded-xl transition-all cursor-pointer',
                                    isProfileActive
                                        ? 'bg-[#0A3161] text-white shadow-xs font-bold'
                                        : 'hover:bg-[#EAF1F8] text-[#0A3161] hover:text-[#0A3161]'
                                ]"
                            >
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                <span>My Profile</span>
                            </Link>
                        </template>
                    </nav>

                    <!-- Sidebar Footer Info / Badge -->
                    <div class="pt-3 border-t border-[#0A3161]/10">
                        <div class="px-2 py-2 bg-[#EAF1F8] rounded-xl text-center">
                            <span class="text-[11px] font-semibold text-[#0A3161]/70 block">System Version</span>
                            <span class="text-xs font-bold text-[#0A3161]">v2.4.0 • Enterprise</span>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Backdrop for mobile menu -->
            <div
                v-if="mobileSidebarOpen"
                @click="mobileSidebarOpen = false"
                class="fixed inset-0 bg-[#0A3161]/40 z-20 lg:hidden"
            ></div>

            <!-- Main Content Slot -->
            <main class="flex-1 min-w-0">
                <slot />
            </main>
        </div>

        <!-- Grounded / Fixed Footer -->
        <footer class="mt-auto sticky bottom-0 z-30 bg-white/95 backdrop-blur-xs border-t border-[#0A3161]/15 py-3 px-4 sm:px-6 lg:px-8">
            <div class="w-full flex items-center justify-center text-center text-xs sm:text-sm text-[#0A3161]/80 font-medium">
                <span>&copy; {{ currentYear }} <strong class="text-[#0A3161] font-bold">Employee Relationship Management</strong>. All rights reserved.</span>
            </div>
        </footer>

        <!-- Custom Logout Confirmation Popup Modal -->
        <div
            v-if="showLogoutModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0A3161]/50 backdrop-blur-xs transition-opacity duration-200"
            @click.self="showLogoutModal = false"
            @keydown.esc="showLogoutModal = false"
        >
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl border border-[#0A3161]/15 transform transition-all text-center">
                <div class="w-14 h-14 rounded-full bg-[#FDF0F3] text-[#B31942] flex items-center justify-center mx-auto mb-4 border border-[#B31942]/20">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                </div>

                <h3 class="text-lg font-extrabold text-[#0A3161]">Sign Out</h3>
                <p class="text-xs text-[#0A3161]/70 mt-1 mb-6">Are you sure you want to log out of your session?</p>

                <div class="grid grid-cols-2 gap-3">
                    <button
                        type="button"
                        @click="showLogoutModal = false"
                        class="w-full py-2.5 px-4 rounded-xl border border-[#0A3161]/20 text-xs font-bold text-[#0A3161] bg-[#EAF1F8] hover:bg-[#EAF1F8]/80 transition-colors cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="confirmLogout"
                        class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-[#B31942] hover:bg-[#941334] shadow-xs transition-colors cursor-pointer"
                    >
                        Yes, Log Out
                    </button>
                </div>
            </div>
        </div>

        <!-- Floating Toast Notification -->
        <div
            :class="[
                'fixed bottom-12 right-6 z-50 transition-all duration-300 flex items-center space-x-3 bg-[#0A3161] text-white px-4 py-3 rounded-xl shadow-lg border border-[#B31942]/40',
                toastVisible ? 'translate-y-0 opacity-100' : 'translate-y-24 opacity-0 pointer-events-none'
            ]"
        >
            <svg class="w-5 h-5 text-[#B31942] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <polyline points="20 6 9 17 4 12" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></polyline>
            </svg>
            <span class="text-sm font-medium">{{ toastMessage }}</span>
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';

const page = usePage();
const mobileSidebarOpen = ref(false);
const currentYear = new Date().getFullYear();
const showLogoutModal = ref(false);

const authUser = computed(() => page.props.auth?.user);

const isAdmin = computed(() => {
    return (authUser.value?.role || '').toLowerCase() === 'admin';
});

const isDashboardActive = computed(() => {
    const url = page.url;
    return url === '/' || url.startsWith('/dashboard');
});

const isDirectoriesActive = computed(() => {
    const url = page.url;
    return url.startsWith('/users') || url.startsWith('/directories') || url.startsWith('/clientPage') || url.startsWith('/clients') || url.includes('/folders');
});

const isManageUsersActive = computed(() => {
    const url = page.url;
    return url.startsWith('/manageUsers') || url.startsWith('/manageusersscreen');
});

const isMyFoldersActive = computed(() => {
    const url = page.url;
    return url.startsWith('/my-folders');
});

const isProfileActive = computed(() => {
    const url = page.url;
    return url.startsWith('/profile');
});

const toastVisible = ref(false);
const toastMessage = ref('');
let toastTimer = null;

function triggerToast(message) {
    toastMessage.value = message;
    toastVisible.value = true;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 3500);
}

defineExpose({
    triggerToast,
});

function handleLogout() {
    showLogoutModal.value = true;
}

function confirmLogout() {
    showLogoutModal.value = false;
    router.post('/logout');
}

</script>
