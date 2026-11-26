<template>
    <AppLayout ref="layoutRef">
        <div class="space-y-6">
            <!-- Card 1: Statistics Section -->
            <section class="dashboard-card p-5 sm:p-6 bg-white border border-[#0A3161]/15 rounded-2xl shadow-2xs">
              
                <!-- Timeframe Filter Buttons -->
                <div class="flex flex-wrap gap-2 mb-5">
                    <button
                        v-for="tf in timeframes"
                        :key="tf.id"
                        @click="selectTimeframe(tf.id)"
                        :class="[
                            'px-4 py-1.5 rounded-full text-xs font-semibold transition-all cursor-pointer',
                            activeTimeframe === tf.id
                                ? 'bg-[#0A3161] text-white shadow-xs font-bold'
                                : 'bg-[#EAF1F8] text-[#0A3161] hover:bg-[#EAF1F8]/80'
                        ]"
                    >
                        {{ tf.label }}
                    </button>
                </div>

                <div class="flex flex-wrap items-end gap-3 mb-5">
                    <label class="text-xs font-semibold text-[#0A3161]">
                        From date
                        <input
                            v-model="fromDate"
                            @change="markCustomDateRange"
                            type="date"
                            class="mt-1 block rounded-lg border border-[#0A3161]/20 bg-white px-3 py-2 text-sm text-[#0A3161] focus:border-[#0A3161] focus:outline-none focus:ring-2 focus:ring-[#0A3161]/20"
                        >
                    </label>
                    <label class="text-xs font-semibold text-[#0A3161]">
                        To date
                        <input
                            v-model="toDate"
                            @change="markCustomDateRange"
                            type="date"
                            class="mt-1 block rounded-lg border border-[#0A3161]/20 bg-white px-3 py-2 text-sm text-[#0A3161] focus:border-[#0A3161] focus:outline-none focus:ring-2 focus:ring-[#0A3161]/20"
                        >
                    </label>
                    <button
                        type="button"
                        @click="applyCustomDateRange"
                        :disabled="isLoadingDashboard || !fromDate || !toDate"
                        class="rounded-lg bg-[#0A3161] px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-[#06254A] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ isLoadingDashboard ? 'Loading...' : 'Apply dates' }}
                    </button>
                    <p v-if="dateRangeError" class="text-sm font-semibold text-[#B31942]" role="alert">
                        {{ dateRangeError }}
                    </p>
                </div>

                <!-- Statistics KPI Grid (4 Columns to eliminate whitespace) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- 1. Total / New Users -->
                    <div class="stat-box p-4 bg-[#EAF1F8]/50 hover:bg-white border border-[#0A3161]/15 hover:border-[#0A3161]/30 rounded-xl transition-all shadow-2xs flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold text-[#0A3161]/70 uppercase tracking-wider">Users in period</div>
                            <div class="text-2xl sm:text-3xl font-extrabold text-[#0A3161] mt-1">{{ currentStats.newUsers }}</div>
                            <div class="text-[11px] font-medium text-[#0A3161]/70 mt-0.5">All active users: <span class="font-bold text-[#0A3161]">{{ totalUsersCount }}</span></div>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-[#0A3161]/10 flex items-center justify-center text-[#0A3161] shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- 2. Total File Uploaded -->
                    <div class="stat-box p-4 bg-[#EAF1F8]/50 hover:bg-white border border-[#0A3161]/15 hover:border-[#B31942]/30 rounded-xl transition-all shadow-2xs flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold text-[#0A3161]/70 uppercase tracking-wider">Files in period</div>
                            <div class="text-2xl sm:text-3xl font-extrabold text-[#0A3161] mt-1">{{ currentStats.files }}</div>
                            <div class="text-[11px] font-medium text-[#0A3161]/70 mt-0.5">All files in system: <span class="font-bold text-[#0A3161]">{{ totalFilesCount }}</span></div>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-[#B31942]/10 flex items-center justify-center text-[#B31942] shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>

                    <div class="stat-box p-4 bg-[#EAF1F8]/50 border border-[#0A3161]/15 rounded-xl shadow-2xs flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold text-[#0A3161]/70 uppercase tracking-wider">Folders in period</div>
                            <div class="text-2xl sm:text-3xl font-extrabold text-[#0A3161] mt-1">{{ currentStats.folders || 0 }}</div>
                            <div class="text-[11px] font-medium text-[#0A3161]/70 mt-0.5">All folders: <span class="font-bold text-[#0A3161]">{{ currentStats.totalFolders || 0 }}</span></div>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-[#0A3161]/10 flex items-center justify-center text-[#0A3161] shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"></path>
                            </svg>
                        </div>
                    </div>

                    <div class="stat-box p-4 bg-[#EAF1F8]/50 border border-[#0A3161]/15 rounded-xl shadow-2xs flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold text-[#0A3161]/70 uppercase tracking-wider">Todos in period</div>
                            <div class="text-2xl sm:text-3xl font-extrabold text-[#0A3161] mt-1">{{ currentStats.todos || 0 }}</div>
                            <div class="text-[11px] font-medium text-[#0A3161]/70 mt-0.5">All todos: <span class="font-bold text-[#0A3161]">{{ currentStats.totalTodos || 0 }}</span></div>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-[#B31942]/10 flex items-center justify-center text-[#B31942] shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5h6m-7 4h8m-8 4h8m-8 4h5M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </section>

            <ActivityChart
                title="System activity"
                :series="activitySeries"
                :metrics="activityMetrics"
                :loading="isLoadingDashboard"
                :error="dateRangeError"
            />

            <!-- 2x2 Grid of Management Cards -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- 1. Recent Users Card -->
                <section class="dashboard-card p-5 sm:p-6 bg-white border border-[#0A3161]/15 rounded-2xl shadow-2xs flex flex-col">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-2">
                            <h2 class="text-xl font-extrabold tracking-tight text-[#B31942]">Recent Users</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20">
                                {{ totalUsersCount || filteredRecentUsers.length }} Users
                            </span>
                        </div>
                        <Link href="/users" class="text-xs font-semibold text-[#0A3161] hover:text-[#B31942] hover:underline">
                            View All Users →
                        </Link>
                    </div>

                    <!-- Search Input -->
                    <div class="relative mb-4">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-[#0A3161]/40">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                            </svg>
                        </span>
                        <input
                            v-model="userSearchQuery"
                            type="text"
                            placeholder="Search recent user"
                            class="w-full pl-10 pr-4 py-2.5 text-sm bg-[#EAF1F8]/60 border border-[#0A3161]/20 rounded-full text-[#0A3161] placeholder-[#0A3161]/40 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161] transition-all"
                        >
                    </div>

                    <!-- Users List -->
                    <div class="space-y-3 flex-1">
                        <div
                            v-for="user in filteredRecentUsers"
                            :key="user.id || user.email"
                            class="item-box p-3 sm:p-3.5 bg-[#EAF1F8]/40 hover:bg-[#EAF1F8] border border-[#0A3161]/15 rounded-xl flex items-center justify-between transition-colors"
                        >
                            <div class="flex items-center space-x-3 min-w-0">
                                <img
                                    :src="user.profile_photo_url || '/user-placeholder.svg'"
                                    :alt="`${user.name || 'User'} profile photo`"
                                    class="w-10 h-10 rounded-full object-cover shrink-0 border border-[#0A3161]/20 shadow-2xs"
                                >
                                <div class="min-w-0">
                                    <div class="flex items-center space-x-2">
                                        <div class="text-sm font-bold text-[#B31942] truncate">{{ user.name }}</div>
                                        <span :class="['px-1.5 py-0.2 rounded text-[10px] font-extrabold uppercase tracking-wider', (user.status || '').toLowerCase() === 'inactive' ? 'bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/30' : 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20']">
                                            {{ user.status || 'active' }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-[#0A3161]/70 truncate">{{ user.email }}</div>
                                </div>
                            </div>
                            <div class="text-right text-[11px] text-[#0A3161]/70 font-medium whitespace-nowrap pl-2 space-y-0.5">
                                <div>Register: <span class="font-semibold text-[#0A3161]">{{ user.registerDate || user.date || '-' }}</span></div>
                                <div>Last Login: <span class="font-semibold text-[#0A3161]">{{ user.lastLogin || 'Never' }}</span></div>
                            </div>
                        </div>

                        <div v-if="filteredRecentUsers.length === 0" class="py-8 text-center text-sm text-[#0A3161]/50">
                            No users found in database.
                        </div>
                    </div>
                </section>

                <!-- 3. New uploads Card -->
                <section class="dashboard-card p-5 sm:p-6 bg-white border border-[#0A3161]/15 rounded-2xl shadow-2xs flex flex-col">
                    <h2 class="text-xl font-extrabold tracking-tight text-[#B31942] mb-4">New uploads</h2>

                    <div class="space-y-3">
                        <div
                            v-for="item in newUploads"
                            :key="item.id"
                            class="p-3.5 bg-[#EAF1F8]/40 hover:bg-[#EAF1F8] border border-[#0A3161]/15 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-colors"
                        >
                            <div>
                                <div class="flex items-center space-x-2">
                                    <!-- Pending / Read Badge (Pending if not read by admin) -->
                                    <div class="text-sm font-bold text-[#B31942]">{{ item.title }}</div>
                                    <!-- <span
                                        :class="[
                                            'px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider',
                                            item.done
                                                ? 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20'
                                                : 'bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/30'
                                        ]"
                                    >
                                        {{ item.done ? 'Read' : 'Pending' }}
                                    </span> -->
                                </div>
                                <div class="text-xs text-[#0A3161]/70 mt-0.5">{{ item.date }}</div>
                            </div>
                            <!-- <div class="flex items-center justify-between sm:justify-end sm:space-x-4">
                                <span class="text-xs text-[#0A3161]/70">Uploaded by: {{ item.uploadedBy }}</span>
                                <button
                                    @click="toggleUploadDone(item)"
                                    class="flex flex-col items-center group cursor-pointer active:scale-95 transition-transform"
                                    title="Toggle read status"
                                >
                                    <div
                                        :class="[
                                            'w-7 h-7 rounded-full text-white flex items-center justify-center shadow-2xs transition-colors',
                                            item.done ? 'bg-[#0A3161] ring-2 ring-[#0A3161]/30' : 'bg-[#B31942] group-hover:bg-[#941334]'
                                        ]"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <polyline points="20 6 9 17 4 12" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></polyline>
                                        </svg>
                                    </div>
                                    <span
                                        :class="[
                                            'text-[10px] mt-0.5 whitespace-nowrap',
                                            item.done ? 'font-bold text-[#0A3161]' : 'font-semibold text-[#B31942]'
                                        ]"
                                    >
                                        {{ item.done ? 'Done ✓' : 'Mark as done' }}
                                    </span>
                                </button>
                            </div> -->
                        </div>
                        <div v-if="newUploads.length === 0" class="py-8 text-center text-sm text-[#0A3161]/50">
                            No files have been uploaded yet.
                        </div>
                    </div>
                </section>

                <!-- 4. To-do List Card -->
                <section class="dashboard-card p-5 sm:p-6 bg-white border border-[#0A3161]/15 rounded-2xl shadow-2xs flex flex-col">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="text-xl font-extrabold tracking-tight text-[#B31942]">To-do List</h2>
                            <p class="text-xs text-[#0A3161]/70 font-medium">
                                <template v-if="authUser">
                                    Assigned to: <strong class="text-[#0A3161]">{{ authUser.name }}</strong>
                                </template>
                                <template v-else>
                                    Assigned tasks
                                </template>
                            </p>
                        </div>
                        <Link href="/users" class="text-xs font-semibold text-[#0A3161] hover:text-[#B31942] hover:underline">
                            Manage Tasks →
                        </Link>
                    </div>

                    <div class="space-y-2.5 max-h-[380px] overflow-y-auto pr-1">
                        <div
                            v-for="(todo, i) in activeTodoList"
                            :key="todo.id || i"
                            class="p-3 bg-[#EAF1F8]/40 hover:bg-[#EAF1F8] border border-[#0A3161]/15 rounded-xl flex items-center justify-between transition-colors group"
                        >
                            <div class="flex items-center space-x-2.5 min-w-0 mr-2">
                                <!-- <input
                                    type="checkbox"
                                    :checked="todo.completed"
                                    @change="toggleDashboardTodo(todo)"
                                    class="w-4 h-4 text-[#0A3161] rounded-sm focus:ring-[#0A3161] cursor-pointer shrink-0"
                                > -->
                                <div class="min-w-0">
                                    <span :class="[todo.completed ? 'line-through text-[#0A3161]/40' : 'text-[#0A3161]', 'text-sm font-semibold truncate']">
                                        {{ todo.text }}
                                    </span>
                                    <p v-if="todo.due_date" class="text-[11px] font-semibold text-[#B31942]">
                                        Due {{ todo.due_date }}
                                    </p>
                                </div>
                            </div>
                            <span
                                :class="[
                                    'text-xs font-semibold px-2.5 py-0.5 rounded-full shrink-0',
                                    todo.completed
                                        ? 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20'
                                        : 'bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/30'
                                ]"
                            >
                                {{ todo.completed ? 'Done ✓' : 'Pending' }}
                            </span>
                        </div>

                        <div v-if="activeTodoList.length === 0" class="text-center py-8 text-[#0A3161]/60 text-xs">
                            No tasks assigned right now.
                        </div>
                    </div>
                    <div v-if="userTodosPagination?.total > 0" class="mt-3 pt-3 border-t border-[#0A3161]/10 flex items-center justify-between text-xs text-[#0A3161]/70">
                        <span>Showing {{ userTodosPagination.from }}-{{ userTodosPagination.to }} of {{ userTodosPagination.total }} tasks</span>
                        <div class="flex items-center gap-2">
                            <button type="button" :disabled="userTodosPagination.current_page <= 1" @click="loadDashboardTodos(userTodosPagination.current_page - 1)" class="px-2 py-1 rounded border border-[#0A3161]/20 hover:bg-[#EAF1F8] disabled:opacity-40 font-bold">Previous</button>
                            <span class="font-bold text-[#0A3161]">{{ userTodosPagination.current_page }} / {{ userTodosPagination.last_page }}</span>
                            <button type="button" :disabled="userTodosPagination.current_page >= userTodosPagination.last_page" @click="loadDashboardTodos(userTodosPagination.current_page + 1)" class="px-2 py-1 rounded border border-[#0A3161]/20 hover:bg-[#EAF1F8] disabled:opacity-40 font-bold">Next</button>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import ActivityChart from '@/Components/ActivityChart.vue';

const page = usePage();
const authUser = computed(() => page.props.auth?.user);

const props = defineProps({
    totalUsersCount: {
        type: Number,
        default: 0
    },
    totalFilesCount: {
        type: Number,
        default: 0
    },
    recentUsersList: {
        type: Array,
        default: () => []
    },
    recentUploads: {
        type: Array,
        default: () => []
    },
    liveStats: {
        type: Object,
        default: () => null
    },
    timeframeStats: {
        type: Object,
        default: () => null
    },
    recentTodos: {
        type: Array,
        default: () => []
    },
    userTodos: {
        type: Array,
        default: () => []
    },
    userTodosPagination: {
        type: Object,
        default: null
    }
});

const layoutRef = ref(null);
const isRefreshing = ref(false);

const timeframes = [
    { id: '7days', label: 'Last 7 Days' },
    { id: '30days', label: 'Last 30 Days' },
    { id: '90days', label: 'Last 90 Days' },
    { id: 'alltime', label: 'All Time' },
];
const activeTimeframe = ref('7days');
function getDateRange(days) {
    const end = new Date();
    const start = new Date(end);
    start.setDate(start.getDate() - days + 1);
    const toInputDate = date => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };

    return { from: toInputDate(start), to: toInputDate(end) };
}
const initialDateRange = getDateRange(7);
const fromDate = ref(initialDateRange.from);
const toDate = ref(initialDateRange.to);
const dateRangeError = ref('');
const isLoadingDashboard = ref(false);
const dashboardStats = ref({ ...(props.timeframeStats?.['7days'] || props.liveStats || {}) });
const activitySeries = ref([]);
const activityMetrics = [
    { key: 'users', label: 'Users', color: '#0A3161' },
    { key: 'todos', label: 'Todos', color: '#B31942' },
    { key: 'folders', label: 'Folders', color: '#0A3161' },
    { key: 'files', label: 'Files', color: '#B31942' },
];

const currentStats = computed(() => {
    return dashboardStats.value;
});

async function loadAdminDashboard(params = { period: activeTimeframe.value }) {
    dateRangeError.value = '';
    isLoadingDashboard.value = true;
    try {
        const response = await axios.get('/api/v1/admin/dashboard', { params });
        if (response.data?.status === 'success') {
            const data = response.data.data;
            dashboardStats.value = data.stats;
            recentUsersList.value = data.recent_users || [];
            newUploads.value = (data.recent_uploads || []).map(upload => ({ ...upload }));
            activitySeries.value = data.activity || [];
        }
    } catch (error) {
        console.error('Failed to load dashboard statistics:', error);
        dateRangeError.value = error.response?.data?.message || 'Unable to load dashboard data for this date range.';
        layoutRef.value?.triggerToast(dateRangeError.value);
    } finally {
        isLoadingDashboard.value = false;
    }
}

function selectTimeframe(period) {
    activeTimeframe.value = period;
    if (period === 'alltime') {
        fromDate.value = '';
        toDate.value = '';
    } else {
        const days = Number.parseInt(period, 10);
        const dateRange = getDateRange(days);
        fromDate.value = dateRange.from;
        toDate.value = dateRange.to;
    }
    dateRangeError.value = '';
    loadAdminDashboard({ period });
}

function markCustomDateRange() {
    activeTimeframe.value = 'custom';
    dateRangeError.value = '';
}

function applyCustomDateRange() {
    dateRangeError.value = '';
    if (!fromDate.value || !toDate.value) {
        dateRangeError.value = 'Select both a start date and an end date.';
        return;
    }
    if (fromDate.value > toDate.value) {
        dateRangeError.value = 'The start date must be on or before the end date.';
        return;
    }
    activeTimeframe.value = 'custom';
    loadAdminDashboard({
        period: 'custom',
        from_date: fromDate.value,
        to_date: toDate.value,
    });
}

function refreshDatabase() {
    isRefreshing.value = true;
    const params = activeTimeframe.value === 'custom'
        ? { period: 'custom', from_date: fromDate.value, to_date: toDate.value }
        : { period: activeTimeframe.value };
    loadAdminDashboard(params).then(() => {
        isRefreshing.value = false;
        if (!dateRangeError.value) {
            layoutRef.value?.triggerToast('Dashboard data refreshed successfully.');
        }
    });
}

const userSearchQuery = ref('');

const recentUsersList = ref(Array.isArray(props.recentUsersList) ? [...props.recentUsersList] : []);
const recentUsers = computed(() => recentUsersList.value);

const filteredRecentUsers = computed(() => {
    if (!userSearchQuery.value.trim()) return recentUsers.value;
    const q = userSearchQuery.value.toLowerCase().trim();
    return recentUsers.value.filter(c =>
        (c.name && c.name.toLowerCase().includes(q)) ||
        (c.email && c.email.toLowerCase().includes(q)) ||
        (c.role && c.role.toLowerCase().includes(q))
    );
});

const newUploads = ref([]);

watch(
    () => props.recentUploads,
    uploads => {
        newUploads.value = Array.isArray(uploads) ? uploads.map(upload => ({ ...upload })) : [];
    },
    { immediate: true }
);

onMounted(() => {
    loadAdminDashboard({ period: activeTimeframe.value });
});

function toggleUploadDone(item) {
    item.done = !item.done;
    layoutRef.value?.triggerToast(item.done ? 'Item marked as completed' : 'Item marked as pending');
}

const activeTodoList = ref([]);
const dashboardTodoPagination = ref(props.userTodosPagination ? { ...props.userTodosPagination } : null);

watch(
    () => [props.userTodos, props.recentTodos, props.userTodosPagination],
    () => {
        dashboardTodoPagination.value = props.userTodosPagination ? { ...props.userTodosPagination } : null;
        if (Array.isArray(props.userTodos) && props.userTodos.length > 0) {
            activeTodoList.value = [...props.userTodos];
        } else if (Array.isArray(props.recentTodos) && props.recentTodos.length > 0) {
            activeTodoList.value = [...props.recentTodos];
        } else {
            activeTodoList.value = [];
        }
    },
    { immediate: true, deep: true }
);

const userTodosPagination = computed(() => dashboardTodoPagination.value);

async function loadDashboardTodos(page = 1) {
    if (!authUser.value?.id) return;
    try {
        const response = await axios.get('/api/v1/todos', {
            params: {
                user_id: authUser.value.id,
                page,
                per_page: dashboardTodoPagination.value?.per_page || 8,
            },
        });
        if (response.data?.status === 'success') {
            activeTodoList.value = response.data.data.map(todo => ({
                id: todo.id,
                text: todo.title,
                status: todo.status,
                completed: todo.completed,
                due_date: todo.due_date,
            }));
            dashboardTodoPagination.value = response.data.pagination;
        }
    } catch (error) {
        console.error('Failed to load dashboard tasks:', error);
        layoutRef.value?.triggerToast('Failed to load tasks');
    }
}

async function toggleDashboardTodo(todo) {
    if (!todo.id) return;
    const oldStatus = todo.completed;
    todo.completed = !todo.completed;
    todo.status = todo.completed ? 'Completed' : 'Pending';
    try {
        await axios.patch(`/api/v1/todos/${todo.id}/toggle`);
        layoutRef.value?.triggerToast(todo.completed ? 'Task completed!' : 'Task set to pending');
    } catch (e) {
        todo.completed = oldStatus;
        todo.status = oldStatus ? 'Completed' : 'Pending';
        layoutRef.value?.triggerToast('Failed to update task');
    }
}
</script>
