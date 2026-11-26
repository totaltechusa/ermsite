<template>
    <AppLayout ref="layoutRef">
        <div class="space-y-6">
            <!-- Header Banner -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 sm:p-6 rounded-2xl border border-gray-200/90 shadow-2xs">
                <div>
                    <div class="flex items-center space-x-2.5">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#B31942]">
                            Welcome back, {{ userProfile?.first_name || authUser?.name || 'User' }}
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20">
                            Client Panel
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-[#0A3161]/70 mt-1">
                        Here is an overview of your tasks, folders, and uploaded documents.
                    </p>
                </div>

                <!-- Quick Action Buttons -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <button
                        @click="openAddTaskModal"
                        class="inline-flex items-center space-x-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Add Task</span>
                    </button>
                    <button
                        @click="openCreateFolderModal"
                        class="inline-flex items-center space-x-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white border border-[#0A3161]/30 hover:border-[#0A3161] text-[#0A3161] hover:bg-[#EAF1F8]/50 shadow-2xs transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4 text-[#0A3161]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"></path>
                        </svg>
                        <span>New Folder</span>
                    </button>
                    <button
                        @click="openUploadModal"
                        class="inline-flex items-center space-x-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white border border-[#B31942]/30 hover:border-[#B31942] text-[#B31942] hover:bg-[#FDF0F3] shadow-2xs transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                        </svg>
                        <span>Upload File</span>
                    </button>
                </div>
            </div>

            <!-- Unverified Email Alert Banner (if user is not yet verified) -->
            <div
                v-if="userProfile && !userProfile.is_verified"
                class="p-4 sm:p-5 rounded-2xl bg-[#FDF0F3] border border-[#B31942]/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs animate-in fade-in duration-200"
            >
                <div class="flex items-start sm:items-center space-x-3.5">
                    <div class="w-10 h-10 rounded-xl bg-white text-[#B31942] flex items-center justify-center shrink-0 border border-[#B31942]/20 shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xs sm:text-sm font-bold text-[#B31942]">Email Verification Required</h3>
                        <p class="text-xs text-[#0A3161]/80 mt-0.5">
                            Please verify your email address (<strong class="text-[#0A3161]">{{ userProfile.email }}</strong>) to fully secure your account.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="resendVerificationEmail"
                    :disabled="isResendingVerification"
                    class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-[#B31942] hover:bg-[#8f1435] text-white shadow-xs transition-all cursor-pointer shrink-0 disabled:opacity-50"
                >
                    <svg v-if="isResendingVerification" class="w-3.5 h-3.5 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>{{ isResendingVerification ? 'Sending...' : 'Resend Verification Email' }}</span>
                </button>
            </div>

            <!-- Task & Activity Stat Cards (Pending, In Progress, Completed, Total Files) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- 1. Pending Tasks -->
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#B31942]/25 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-[#B31942] uppercase tracking-wide">Pending Tasks</span>
                        <div class="text-2xl sm:text-3xl font-extrabold text-[#B31942] mt-1">
                            {{ taskStats.pending }}
                        </div>
                        <p class="text-[11px] text-gray-500 mt-0.5">Tasks awaiting action</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-[#FDF0F3] border border-[#B31942]/30 text-[#B31942] flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10" stroke-width="2"></circle>
                            <polyline points="12 6 12 12 14 14" stroke-width="2"></polyline>
                        </svg>
                    </div>
                </div>

                <!-- 2. In Progress Tasks -->
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#0A3161]/20 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-[#0A3161] uppercase tracking-wide">In Progress</span>
                        <div class="text-2xl sm:text-3xl font-extrabold text-[#0A3161] mt-1">
                            {{ taskStats.in_progress }}
                        </div>
                        <p class="text-[11px] text-gray-500 mt-0.5">Actively working on</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-[#EAF1F8] border border-[#0A3161]/20 text-[#0A3161] flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6 animate-spin-slow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                    </div>
                </div>

                <!-- 3. Completed Tasks -->
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#0A3161]/25 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-[#0A3161] uppercase tracking-wide">Completed</span>
                        <div class="text-2xl sm:text-3xl font-extrabold text-[#0A3161] mt-1">
                            {{ taskStats.completed }}
                        </div>
                        <p class="text-[11px] text-gray-500 mt-0.5">Finished successfully</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-[#EAF1F8] border border-[#0A3161]/30 text-[#0A3161] flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10" stroke-width="2"></circle>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4"></path>
                        </svg>
                    </div>
                </div>

                <!-- 4. Total Uploaded Files -->
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#B31942]/20 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-[#B31942] uppercase tracking-wide">Files Uploaded</span>
                        <div class="text-2xl sm:text-3xl font-extrabold text-[#B31942] mt-1">
                            {{ totalFilesCount }}
                        </div>
                        <p class="text-[11px] text-gray-500 mt-0.5">Across {{ folderList.length }} folder(s)</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-[#FDF0F3] border border-[#B31942]/20 text-[#B31942] flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <section class="rounded-2xl border border-[#0A3161]/15 bg-white p-5 shadow-2xs sm:p-6">
                <div class="mb-4 flex flex-col gap-3">
                    <div>
                        <h2 class="text-xl font-extrabold text-[#B31942]">My activity</h2>
                        <p class="mt-1 text-xs text-[#0A3161]/70">Only your tasks, folders, and files are included.</p>
                    </div>
                    <div class="flex flex-wrap items-end gap-2">
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="period in activityPeriods"
                                :key="period.id"
                                type="button"
                                @click="loadPersonalActivity(period.id)"
                                :aria-pressed="activityPeriod === period.id"
                                :class="[
                                    'rounded-full px-3 py-1.5 text-xs font-bold transition-colors',
                                    activityPeriod === period.id
                                        ? 'bg-[#0A3161] text-white'
                                        : 'bg-[#EAF1F8] text-[#0A3161] hover:bg-[#dce8f4]'
                                ]"
                            >
                                {{ period.label }}
                            </button>
                        </div>
                        <label class="text-xs font-semibold text-[#0A3161]">
                            From
                            <input v-model="activityFromDate" type="date" class="mt-1 block rounded-lg border border-[#0A3161]/20 px-2.5 py-1.5 text-sm">
                        </label>
                        <label class="text-xs font-semibold text-[#0A3161]">
                            To
                            <input v-model="activityToDate" type="date" class="mt-1 block rounded-lg border border-[#0A3161]/20 px-2.5 py-1.5 text-sm">
                        </label>
                        <button
                            type="button"
                            @click="loadPersonalActivity('custom')"
                            :disabled="isLoadingActivity || !activityFromDate || !activityToDate"
                            class="rounded-lg bg-[#B31942] px-3.5 py-2 text-xs font-bold text-white disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Apply dates
                        </button>
                    </div>
                </div>
                <ActivityChart
                    title="Tasks, folders, and files"
                    :series="activitySeries"
                    :metrics="activityMetrics"
                    :loading="isLoadingActivity"
                    :error="activityError"
                />
            </section>

            <!-- Main 2-Column Layout: Left (Tasks / To-Dos) & Right (Folders & Documents) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Left Column (2 Cols on lg): My To-Do Tasks -->
                <div class="lg:col-span-2 space-y-4">
                    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-2xs p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-gray-100">
                            <div>
                                <h2 class="text-lg font-extrabold text-[#B31942]">My Tasks & To-Dos</h2>
                                <p class="text-xs text-[#0A3161]/70">Manage your pending, in progress, and completed tasks</p>
                            </div>

                            <!-- Status Filter Tabs: All, Pending, In Progress, Completed -->
                            <div class="flex flex-wrap items-center gap-1.5 bg-gray-50 p-1 rounded-xl border border-gray-200/60">
                                <button
                                    v-for="tab in taskTabs"
                                    :key="tab.id"
                                    @click="setActiveTaskTab(tab.id)"
                                    :class="[
                                        'px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center space-x-1.5',
                                        activeTaskTab === tab.id
                                            ? 'bg-[#0A3161] text-white shadow-xs'
                                            : 'text-gray-600 hover:text-[#0A3161] hover:bg-white'
                                    ]"
                                >
                                    <span>{{ tab.label }}</span>
                                    <span
                                        :class="[
                                            'px-1.5 py-0.2 rounded-full text-[10px] font-extrabold',
                                            activeTaskTab === tab.id ? 'bg-white/20 text-white' : 'bg-gray-200 text-gray-700'
                                        ]"
                                    >
                                        {{ getTaskCountForTab(tab.id) }}
                                    </span>
                                </button>
                            </div>
                        </div>

                        <!-- Task Search -->
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                                </svg>
                            </span>
                            <input
                                v-model="taskSearchQuery"
                                type="text"
                                placeholder="Search tasks by title..."
                                class="w-full pl-10 pr-4 py-2 text-xs bg-gray-50/70 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                            />
                        </div>

                        <!-- Tasks List -->
                        <div class="divide-y divide-gray-100 max-h-[500px] overflow-y-auto pr-1">
                            <div
                                v-for="task in filteredTaskList"
                                :key="task.id"
                                class="py-3.5 flex items-start justify-between gap-3 group hover:bg-gray-50/80 px-2 rounded-xl transition-colors"
                                :class="updatingTaskIds.has(task.id) ? 'opacity-75' : ''"
                            >
                                <div class="flex items-start space-x-3 min-w-0">
                                    <!-- Status Toggle Checkbox / Loader -->
                                    <div
                                        v-if="updatingTaskIds.has(task.id)"
                                        class="mt-0.5 w-5 h-5 flex items-center justify-center shrink-0"
                                        title="Updating task..."
                                    >
                                        <svg class="w-4 h-4 animate-spin text-[#0A3161]" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                        </svg>
                                    </div>
                                    <button
                                        v-else
                                        @click="toggleTaskCompletion(task)"
                                        class="mt-0.5 text-gray-400 hover:text-[#0A3161] transition-colors cursor-pointer shrink-0"
                                        :title="task.completed ? 'Reopen task' : 'Mark as complete'"
                                    >
                                        <div
                                            :class="[
                                                'w-5 h-5 rounded-md border flex items-center justify-center transition-all',
                                                task.completed
                                                    ? 'bg-[#0A3161] border-[#0A3161] text-white'
                                                    : task.status === 'in_progress'
                                                        ? 'bg-[#EAF1F8] border-[#0A3161] text-[#0A3161]'
                                                        : 'border-gray-300 hover:border-[#0A3161] bg-white'
                                            ]"
                                        >
                                            <svg v-if="task.completed" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                            </svg>
                                            <span v-else-if="task.status === 'in_progress'" class="w-2 h-2 rounded-full bg-[#0A3161]"></span>
                                        </div>
                                    </button>

                                    <!-- Task Title & Date -->
                                    <div class="min-w-0">
                                        <div class="flex items-center space-x-2">
                                            <p
                                                :class="[
                                                    'text-sm font-semibold truncate',
                                                    task.completed ? 'line-through text-gray-400' : 'text-gray-900'
                                                ]"
                                            >
                                                {{ task.title }}
                                            </p>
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
                                        <div class="flex items-center space-x-2 text-[11px] text-gray-500 mt-0.5">
                                            <span>{{ task.date || 'Assigned task' }}</span>
                                        </div>
                                        <p v-if="task.due_date" class="mt-1 text-[11px] font-semibold text-[#B31942]">
                                            Due {{ task.due_date }}
                                        </p>
                                        <TodoAttachmentsManager :todo="task" @updated="updateTodoAttachments" />
                                    </div>
                                </div>

                                <!-- Status Badge & Action Menu -->
                                <div class="flex items-center space-x-2 shrink-0">
                                    <!-- Badge -->
                                    <span
                                        :class="[
                                            'px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wide',
                                            task.completed
                                                ? 'bg-gray-100 text-[#0A3161] border border-gray-200'
                                                : task.status === 'in_progress'
                                                    ? 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/30'
                                                    : 'bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/30'
                                        ]"
                                    >
                                        {{ task.completed ? '✓ Completed' : task.status === 'in_progress' ? 'In Progress' : 'Pending' }}
                                    </span>

                                    <!-- Quick Status Change Dropdown -->
                                    <select
                                        :disabled="updatingTaskIds.has(task.id)"
                                        :value="task.status"
                                        @change="updateTaskStatus(task, $event.target.value)"
                                        class="text-[11px] font-semibold bg-gray-50 border border-gray-200 rounded-lg px-2 py-1 text-[#0A3161] focus:outline-none focus:ring-1 focus:ring-[#0A3161] cursor-pointer disabled:opacity-60 disabled:cursor-wait"
                                    >
                                        <option value="pending">Pending</option>
                                        <option value="in_progress">In Progress</option>
                                        <option value="completed">Completed</option>
                                    </select>

                                    <button
                                        type="button"
                                        @click="openReassignTask(task)"
                                        :disabled="updatingTaskIds.has(task.id)"
                                        class="rounded-lg border border-[#0A3161]/20 px-2 py-1 text-[11px] font-semibold text-[#0A3161] hover:bg-[#EAF1F8] disabled:opacity-50"
                                    >
                                        Reassign
                                    </button>

                                    <button
                                        type="button"
                                        @click="openTaskHistory(task)"
                                        class="text-[#0A3161] hover:text-[#B31942] p-1.5 rounded-lg text-[11px] font-semibold cursor-pointer"
                                        title="View task history"
                                    >
                                        History
                                    </button>

                                    <!-- Delete Task for User -->
                                    <button
                                        :disabled="updatingTaskIds.has(task.id)"
                                        @click="deleteUserTask(task)"
                                        class="text-[#B31942] hover:bg-[#FDF0F3] p-1.5 rounded-lg transition-all cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                                        title="Delete task from your list"
                                    >
                                        <svg class="w-4 h-4 text-[#B31942]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Empty state: Red Icon and Larger Text -->
                            <div v-if="filteredTaskList.length === 0" class="text-center py-10 bg-white/90 rounded-2xl border-2 border-dashed border-[#B31942]/25 p-6 flex flex-col items-center justify-center space-y-3">
                                <div class="w-14 h-14 rounded-2xl bg-[#FDF0F3] border border-[#B31942]/30 text-[#B31942] flex items-center justify-center shadow-xs">
                                    <svg class="w-7 h-7 text-[#B31942]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm sm:text-base font-extrabold text-[#0A3161]">
                                        No {{ activeTaskTab === 'all' ? '' : activeTaskTab.replace('_', ' ') }} tasks found
                                    </p>
                                    <p class="text-xs font-semibold text-gray-500 mt-1">
                                        Click <span class="font-bold text-[#B31942]">"+ Add Task"</span> to create a personal to-do item.
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div v-if="taskPagination.total > 0" class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-[#0A3161]/70">
                            <span>Showing {{ taskPagination.from }}-{{ taskPagination.to }} of {{ taskPagination.total }} tasks</span>
                            <div class="flex items-center gap-2">
                                <button type="button" :disabled="taskPagination.current_page <= 1" @click="loadUserTasks(taskPagination.current_page - 1)" class="px-2 py-1 rounded border disabled:opacity-40">Previous</button>
                                <span>{{ taskPagination.current_page }} / {{ taskPagination.last_page }}</span>
                                <button type="button" :disabled="taskPagination.current_page >= taskPagination.last_page" @click="loadUserTasks(taskPagination.current_page + 1)" class="px-2 py-1 rounded border disabled:opacity-40">Next</button>
                            </div>
                        </div>
                    </div>

                    <div v-if="previousTaskList.length" class="mt-4 rounded-2xl border border-gray-200/90 bg-white p-5 shadow-2xs">
                        <div class="mb-3 border-b border-gray-100 pb-3">
                            <h3 class="text-base font-extrabold text-[#0A3161]">Previously Assigned Tasks</h3>
                            <p class="text-xs text-gray-500">Tasks reassigned from you, with their full timeline.</p>
                        </div>
                        <ul class="divide-y divide-gray-100">
                            <li v-for="task in previousTaskList" :key="task.id" class="flex items-center justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[#0A3161]">{{ task.title }}</p>
                                    <p class="mt-0.5 text-[11px] text-gray-500">Originally assigned {{ task.date }}</p>
                                </div>
                                <button
                                    type="button"
                                    @click="openTaskHistory(task)"
                                    class="shrink-0 rounded-lg border border-[#0A3161]/20 px-3 py-1.5 text-xs font-bold text-[#0A3161] hover:bg-[#EAF1F8]"
                                >
                                    View History
                                </button>
                            </li>
                        </ul>
                        <div v-if="previousTaskPagination.total > 0" class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-[#0A3161]/70">
                            <span>{{ previousTaskPagination.from }}-{{ previousTaskPagination.to }} of {{ previousTaskPagination.total }}</span>
                            <div class="flex items-center gap-2">
                                <button type="button" :disabled="previousTaskPagination.current_page <= 1" @click="loadPreviousTasks(previousTaskPagination.current_page - 1)" class="px-2 py-1 rounded border disabled:opacity-40">Previous</button>
                                <span>{{ previousTaskPagination.current_page }} / {{ previousTaskPagination.last_page }}</span>
                                <button type="button" :disabled="previousTaskPagination.current_page >= previousTaskPagination.last_page" @click="loadPreviousTasks(previousTaskPagination.current_page + 1)" class="px-2 py-1 rounded border disabled:opacity-40">Next</button>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Files Table -->
                    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-2xs p-5 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="text-base font-extrabold text-[#0A3161]">Recently Uploaded Documents</h3>
                                <p class="text-xs text-gray-500">Your most recent uploads across folders</p>
                            </div>
                            <Link
                                href="/my-folders"
                                class="text-xs font-bold text-[#B31942] hover:text-[#941334] hover:underline flex items-center space-x-1 cursor-pointer"
                            >
                                <span>View All Documents</span>
                                <span>→</span>
                            </Link>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="text-gray-400 font-bold uppercase tracking-wider border-b border-gray-100 text-[10px]">
                                        <th class="pb-2">File Name</th>
                                        <th class="pb-2">Folder / Subfolder</th>
                                        <th class="pb-2">Type</th>
                                        <th class="pb-2">Upload Date</th>
                                        <th class="pb-2 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="file in recentFilesList" :key="file.id" class="hover:bg-gray-50/70">
                                        <td class="py-2.5 font-bold text-[#0A3161] max-w-[200px] truncate">
                                            {{ file.name }}
                                        </td>
                                        <td class="py-2.5 text-gray-600">
                                            <span class="font-semibold text-gray-800">{{ file.folderName }}</span>
                                            <span v-if="file.subFolder && file.subFolder !== 'Root'" class="text-gray-400"> / {{ file.subFolder }}</span>
                                        </td>
                                        <td class="py-2.5">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase bg-gray-100 text-gray-700">
                                                {{ file.type }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 text-gray-500">{{ file.uploadedAt }}</td>
                                        <td class="py-2.5 text-right">
                                            <a
                                                v-if="file.id || file.url"
                                                :href="file.id ? `/files/${file.id}/view` : file.url"
                                                target="_blank"
                                                class="px-2.5 py-1 rounded-lg text-xs font-bold text-[#0A3161] bg-[#EAF1F8] hover:bg-[#0A3161] hover:text-white transition-colors inline-flex items-center space-x-1"
                                                title="View file in new tab"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <span>View</span>
                                            </a>
                                            <span v-else class="text-gray-400 text-[11px]">—</span>
                                        </td>
                                    </tr>
                                    <tr v-if="recentFilesList.length === 0">
                                        <td colspan="5" class="py-6 text-center text-gray-400 text-xs">
                                            No files uploaded yet. Click "Upload File" to start.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Right Column (1 Col on lg): Folders Quick Navigation & Profile Card -->
                <div class="space-y-4">
                    <!-- Folders & Subfolders Quick Box -->
                    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-2xs p-5 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="text-base font-extrabold text-[#B31942]">My Folders</h3>
                                <p class="text-xs text-gray-500">{{ folderPagination.total }} Folder(s) available</p>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <button
                                    @click="openCreateFolderModal"
                                    class="p-1.5 rounded-lg text-[#0A3161] hover:bg-[#EAF1F8] transition-colors cursor-pointer"
                                    title="Create Folder"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                </button>
                                <button
                                    @click="openCreateSubFolderModal"
                                    class="p-1.5 rounded-lg text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                                    title="Create Subfolder"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Folder Cards List -->
                        <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                            <Link
                                v-for="folder in folderList"
                                :key="folder.id"
                                :href="`/my-folders`"
                                class="flex items-center justify-between p-3 rounded-xl border border-gray-100 hover:border-[#0A3161]/30 hover:bg-[#EAF1F8]/40 transition-all cursor-pointer group"
                            >
                                <div class="flex items-center space-x-3 min-w-0">
                                    <div class="w-9 h-9 rounded-xl bg-[#EAF1F8] text-[#0A3161] flex items-center justify-center shrink-0 group-hover:bg-[#0A3161] group-hover:text-white transition-colors">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-gray-900 group-hover:text-[#0A3161] truncate">
                                            {{ folder.name }}
                                        </div>
                                        <div class="text-[10px] text-gray-500">
                                            {{ folder.fileCount || 0 }} file(s)
                                        </div>
                                    </div>
                                </div>
                                <svg class="w-4 h-4 text-gray-400 group-hover:text-[#0A3161] group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </Link>

                            <div v-if="folderList.length === 0" class="text-center py-6 text-gray-400 text-xs">
                                No folders yet. Create your first folder to organize files.
                            </div>
                        </div>
                        <div v-if="folderPagination.total > 0" class="flex items-center justify-between text-xs text-[#0A3161]/70">
                            <span>{{ folderPagination.from }}-{{ folderPagination.to }} of {{ folderPagination.total }}</span>
                            <div class="flex items-center gap-2">
                                <button type="button" :disabled="folderPagination.current_page <= 1" @click="loadUserFolders(folderPagination.current_page - 1)" class="px-2 py-1 rounded border disabled:opacity-40">Previous</button>
                                <span>{{ folderPagination.current_page }} / {{ folderPagination.last_page }}</span>
                                <button type="button" :disabled="folderPagination.current_page >= folderPagination.last_page" @click="loadUserFolders(folderPagination.current_page + 1)" class="px-2 py-1 rounded border disabled:opacity-40">Next</button>
                            </div>
                        </div>

                        <!-- Subfolders List Pill Badges -->
                        <div v-if="subFolderList.length > 0" class="pt-2 border-t border-gray-100">
                            <span class="text-[11px] font-bold text-[#0A3161] block mb-2">Existing Subfolders:</span>
                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="sf in subFolderList"
                                    :key="sf"
                                    class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-gray-100 text-gray-700 border border-gray-200"
                                >
                                    📁 {{ sf }}
                                </span>
                            </div>
                        </div>

                        <Link
                            href="/my-folders"
                            class="w-full block py-2.5 text-center text-xs font-bold text-[#0A3161] bg-[#EAF1F8] hover:bg-[#0A3161] hover:text-white rounded-xl transition-colors cursor-pointer"
                        >
                            Open Full Folder Directory →
                        </Link>
                    </div>

                    <!-- My Profile Summary Card -->
                    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-2xs p-5 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <div class="flex items-center gap-3">
                                <img
                                    :src="userProfile?.profile_photo_url || authUser?.profile_photo_url || '/user-placeholder.svg'"
                                    :alt="`${userProfile?.name || authUser?.name || 'User'} profile photo`"
                                    class="w-10 h-10 rounded-full object-cover border border-gray-200"
                                >
                                <h3 class="text-base font-extrabold text-[#0A3161]">My Profile</h3>
                            </div>
                            <Link
                                href="/profile"
                                class="text-xs font-bold text-[#B31942] hover:underline"
                            >
                                Edit Profile
                            </Link>
                        </div>

                        <div class="space-y-2.5 text-xs">
                            <div class="flex justify-between py-1 border-b border-gray-50">
                                <span class="text-gray-500">Full Name</span>
                                <span class="font-bold text-[#0A3161]">{{ userProfile?.name || authUser?.name }}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-gray-50">
                                <span class="text-gray-500">Email</span>
                                <span class="font-semibold text-gray-800">{{ userProfile?.email || authUser?.email }}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-gray-50">
                                <span class="text-gray-500">Phone</span>
                                <span class="font-semibold text-gray-800">{{ userProfile?.phone || 'Not set' }}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-gray-50">
                                <span class="text-gray-500">City & Country</span>
                                <span class="font-semibold text-gray-800">
                                    {{ [userProfile?.city, userProfile?.country].filter(Boolean).join(', ') || 'Not specified' }}
                                </span>
                            </div>
                            <div class="flex justify-between py-1">
                                <span class="text-gray-500">Last Login</span>
                                <span class="font-semibold text-gray-800">{{ userProfile?.last_login_at || 'Recently' }}</span>
                            </div>
                        </div>

                        <Link
                            href="/profile"
                            class="w-full block py-2.5 text-center text-xs font-bold text-[#B31942] border border-[#B31942]/30 hover:bg-[#FDF0F3] rounded-xl transition-colors cursor-pointer"
                        >
                            Update Account Details
                        </Link>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- MODAL 1: ADD TASK MODAL -->
            <!-- ========================================== -->
            <div
                v-if="showAddTaskModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
            >
                <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-[#B31942]">Create New Task</h3>
                        <button @click="showAddTaskModal = false" class="text-gray-400 hover:text-[#B31942] cursor-pointer">
                            ✕
                        </button>
                    </div>
                    <form @submit.prevent="saveNewTaskSubmit" novalidate class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Task Title *</label>
                            <input
                                v-model="newTaskTitle"
                                type="text"
                                placeholder="e.g. Upload passport copy or sign document"
                                class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                autofocus
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Initial Status</label>
                            <select
                                v-model="newTaskStatus"
                                class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                            >
                                <option value="pending">Pending</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Due Date</label>
                            <input
                                v-model="newTaskDueDate"
                                type="date"
                                class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                            >
                            <p class="mt-1 text-[11px] text-gray-500">The task will be marked complete after this date.</p>
                        </div>
                        <TodoAttachmentPicker v-model="newTaskFiles" :disabled="isSubmittingTask" />
                        <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                            <button
                                type="button"
                                @click="showAddTaskModal = false"
                                class="px-4 py-2 rounded-xl text-xs font-bold border border-[#B31942]/30 text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="isSubmittingTask"
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50"
                            >
                                {{ isSubmittingTask ? 'Creating...' : 'Create Task' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- MODAL 2: CREATE FOLDER MODAL -->
            <!-- ========================================== -->
            <div
                v-if="showCreateFolderModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
            >
                <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-[#0A3161]">Create New Folder</h3>
                        <button @click="showCreateFolderModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                            ✕
                        </button>
                    </div>
                    <form @submit.prevent="saveNewFolderSubmit" novalidate class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Folder Name *</label>
                            <input
                                v-model="newFolderName"
                                type="text"
                                maxlength="30"
                                @input="folderNameError = validateName(newFolderName, 'Folder', 30, true)"
                                placeholder="e.g. Identity Documents, Invoices, Contracts"
                                class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                autofocus
                            />
                            <p v-if="folderNameError" class="mt-1 text-xs font-semibold text-[#B31942]">{{ folderNameError }}</p>
                        </div>
                        <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                            <button
                                type="button"
                                @click="showCreateFolderModal = false"
                                class="px-4 py-2 rounded-xl text-xs font-bold border border-[#B31942]/30 text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="isSubmittingFolder"
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50"
                            >
                                {{ isSubmittingFolder ? 'Creating...' : 'Create Folder' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- MODAL 3: CREATE SUBFOLDER MODAL -->
            <!-- ========================================== -->
            <div
                v-if="showCreateSubFolderModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
            >
                <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-[#B31942]">Create New Subfolder</h3>
                        <button @click="showCreateSubFolderModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                            ✕
                        </button>
                    </div>
                    <form @submit.prevent="saveNewSubFolderSubmit" novalidate class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Select Parent Folder *</label>
                            <select
                                v-model="targetParentFolderId"
                                class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                            >
                                <option value="" disabled>Choose parent folder...</option>
                                <option v-for="f in folderList" :key="f.id" :value="f.id">{{ f.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Subfolder Name *</label>
                            <input
                                v-model="newSubFolderName"
                                type="text"
                                maxlength="30"
                                @input="subFolderNameError = validateName(newSubFolderName, 'Subfolder', 30, true)"
                                placeholder="e.g. 2026 Reports, Signed Copies"
                                class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                            />
                            <p v-if="subFolderNameError" class="mt-1 text-xs font-semibold text-[#B31942]">{{ subFolderNameError }}</p>
                        </div>
                        <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                            <button
                                type="button"
                                @click="showCreateSubFolderModal = false"
                                class="px-4 py-2 rounded-xl text-xs font-bold border border-[#B31942]/30 text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer"
                            >
                                Create Subfolder
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- MODAL 4: UPLOAD FILE MODAL -->
            <!-- ========================================== -->
            <div
                v-if="showUploadModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
            >
                <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-gray-100 max-h-[92vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3.5 mb-4 border-b border-gray-100">
                        <div>
                            <h3 class="text-xl font-bold tracking-tight text-[#B31942]">Upload Document</h3>
                            <p class="text-xs font-semibold text-[#0A3161]/70 mt-0.5">
                                Select target folder, subfolder, and choose file
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="showUploadModal = false"
                            class="w-8 h-8 rounded-full bg-gray-100 hover:bg-[#FDF0F3] text-gray-400 hover:text-[#B31942] flex items-center justify-center text-sm transition-colors cursor-pointer"
                        >
                            ✕
                        </button>
                    </div>

                    <form @submit.prevent="saveUploadSubmit" novalidate class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Select Folder -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Target Folder *</label>
                                <select
                                    v-model="uploadFolderId"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                >
                                    <option value="" disabled>Select folder...</option>
                                    <option v-for="f in folderList" :key="f.id" :value="f.id">{{ f.name }}</option>
                                </select>
                            </div>

                            <!-- Select / Create Subfolder -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Subfolder (Optional)</label>
                                <select
                                    v-model="uploadSubFolder"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                >
                                    <option value="">Root (No Subfolder)</option>
                                    <option v-for="sf in subFolderList" :key="sf" :value="sf">{{ sf }}</option>
                                    <option value="__new__">+ Create New Subfolder...</option>
                                </select>
                            </div>
                        </div>

                        <!-- Custom Subfolder Input -->
                        <div v-if="uploadSubFolder === '__new__'" class="bg-blue-50/60 p-3 rounded-xl border border-blue-200/60 animate-in fade-in duration-150">
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">New Subfolder Name *</label>
                            <input
                                v-model="uploadNewSubFolderName"
                                type="text"
                                maxlength="30"
                                @input="uploadSubFolderError = validateName(uploadNewSubFolderName, 'Subfolder', 30, true)"
                                placeholder="Enter subfolder name"
                                class="w-full px-3.5 py-2 text-xs bg-white border border-[#0A3161]/30 rounded-xl text-[#0A3161] focus:outline-none focus:ring-2 focus:ring-[#0A3161]/40 focus:border-[#0A3161]"
                            />
                            <p v-if="uploadSubFolderError" class="mt-1 text-xs font-semibold text-[#B31942]">{{ uploadSubFolderError }}</p>
                        </div>

                        <!-- File Name -->
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">File Name *</label>
                            <input
                                v-model="uploadFileName"
                                type="text"
                                maxlength="100"
                                @input="uploadFileNameError = validateName(uploadFileName, 'File', 100, true)"
                                placeholder="Enter file name"
                                class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] focus:outline-none focus:ring-2 focus:ring-[#0A3161]/40 focus:border-[#0A3161]"
                            />
                            <p v-if="uploadFileNameError" class="mt-1 text-xs font-semibold text-[#B31942]">{{ uploadFileNameError }}</p>
                        </div>

                        <!-- Dropzone File Selector -->
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Select File *</label>
                            <div
                                @click="triggerFileInput"
                                class="border-2 border-dashed border-[#0A3161]/25 hover:border-[#0A3161] rounded-2xl p-5 text-center cursor-pointer bg-[#EAF1F8] hover:bg-[#EAF1F8]/50 transition-all flex flex-col items-center justify-center space-y-2 group"
                            >
                                <div class="w-10 h-10 rounded-xl bg-[#0A3161] text-white flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                                    </svg>
                                </div>
                                <div v-if="selectedFile" class="text-xs font-bold text-[#0A3161] bg-white px-3 py-1.5 rounded-lg border border-[#0A3161]/30">
                                    ✓ {{ selectedFile.name }} ({{ formatFileSize(selectedFile.size) }})
                                </div>
                                <div v-else class="text-xs font-semibold text-[#0A3161]/70">
                                    Click to select PDF, Excel, Doc, Photo, Video, or any file
                                </div>
                            </div>
                            <input
                                ref="fileInputRef"
                                type="file"
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,image/*,video/*"
                                @change="onFileSelected"
                                class="hidden"
                            />
                        </div>

                        <!-- Optional Note -->
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Optional Note</label>
                            <input
                                v-model="uploadNote"
                                type="text"
                                placeholder="Add an optional reference note"
                                class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] focus:outline-none focus:ring-2 focus:ring-[#0A3161]/40 focus:border-[#0A3161]"
                            />
                        </div>

                        <!-- Modal Actions -->
                        <div class="grid grid-cols-2 gap-3 pt-3 border-t border-gray-100">
                            <button
                                type="button"
                                @click="showUploadModal = false"
                                class="w-full py-2.5 rounded-xl text-xs font-bold border border-[#B31942]/30 text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="isSubmittingUpload"
                                class="w-full py-2.5 rounded-xl text-xs font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50"
                            >
                                {{ isSubmittingUpload ? 'Uploading...' : 'Upload Document' }}
                            </button>
                        </div>
                    </form>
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
                            <p class="mt-0.5 truncate text-sm text-slate-500">{{ taskHistoryTitle }}</p>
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
        <div v-if="showReassignTask" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4" @click.self="showReassignTask = false">
            <section class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
                <header class="mb-4">
                    <h3 class="text-lg font-bold text-[#0A3161]">Reassign Task</h3>
                    <p class="mt-1 text-sm text-gray-500">{{ taskToReassign?.title }}</p>
                </header>
                <label for="reassign-target-user" class="mb-1.5 block text-xs font-semibold text-[#0A3161]">Assign to *</label>
                <select
                    id="reassign-target-user"
                    v-model="reassignTargetUserId"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-[#0A3161] focus:border-[#0A3161] focus:outline-none focus:ring-2 focus:ring-[#0A3161]/25"
                >
                    <option value="" disabled>Select a person...</option>
                    <option v-for="person in delegationUsers" :key="person.id" :value="person.id">
                        {{ person.name }}{{ person.email ? ` (${person.email})` : '' }}
                    </option>
                </select>
                <p v-if="reassignError" class="mt-2 text-xs font-semibold text-[#B31942]">{{ reassignError }}</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="showReassignTask = false" class="rounded-xl px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100">Cancel</button>
                    <button
                        type="button"
                        @click="submitTaskReassignment"
                        :disabled="!reassignTargetUserId || isReassigningTask"
                        class="rounded-xl bg-[#0A3161] px-4 py-2 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ isReassigningTask ? 'Reassigning...' : 'Reassign Task' }}
                    </button>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import ActivityChart from '@/Components/ActivityChart.vue';
import TodoAttachmentPicker from '@/Components/TodoAttachmentPicker.vue';
import TodoAttachmentsManager from '@/Components/TodoAttachmentsManager.vue';

const page = usePage();
const layoutRef = ref(null);
const fileInputRef = ref(null);

const props = defineProps({
    taskCounts: {
        type: Object,
        default: () => ({ total: 0, pending: 0, in_progress: 0, completed: 0 })
    },
    tasks: {
        type: Array,
        default: () => []
    },
    tasksPagination: {
        type: Object,
        default: () => ({ current_page: 1, last_page: 1, per_page: 20, total: 0, from: null, to: null })
    },
    previousTasks: {
        type: Array,
        default: () => []
    },
    previousTasksPagination: {
        type: Object,
        default: () => ({ current_page: 1, last_page: 1, per_page: 20, total: 0, from: null, to: null })
    },
    delegationUsers: {
        type: Array,
        default: () => []
    },
    folders: {
        type: Array,
        default: () => []
    },
    foldersPagination: {
        type: Object,
        default: () => ({ current_page: 1, last_page: 1, per_page: 20, total: 0, from: null, to: null })
    },
    recentFiles: {
        type: Array,
        default: () => []
    },
    totalFiles: {
        type: Number,
        default: 0
    },
    subFolders: {
        type: Array,
        default: () => []
    },
    userProfile: {
        type: Object,
        default: () => ({})
    }
});

const authUser = computed(() => page.props.auth?.user);

const activityPeriods = [
    { id: '7days', label: '7 days' },
    { id: '30days', label: '30 days' },
    { id: '90days', label: '90 days' },
    { id: 'alltime', label: 'All time' },
];
const activityMetrics = [
    { key: 'todos', label: 'Todos', color: '#B31942' },
    { key: 'folders', label: 'Folders', color: '#0A3161' },
    { key: 'files', label: 'Files', color: '#B31942' },
];
const activityPeriod = ref('30days');
const activitySeries = ref([]);
const isLoadingActivity = ref(false);
const activityError = ref('');
const activityRange = (() => {
    const to = new Date();
    const from = new Date(to);
    from.setDate(from.getDate() - 29);
    const format = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    return { from: format(from), to: format(to) };
})();
const activityFromDate = ref(activityRange.from);
const activityToDate = ref(activityRange.to);

async function loadPersonalActivity(period = activityPeriod.value) {
    activityPeriod.value = period;
    activityError.value = '';
    const params = period === 'custom'
        ? { period, from_date: activityFromDate.value, to_date: activityToDate.value }
        : { period };
    if (period === 'custom' && activityFromDate.value > activityToDate.value) {
        activityError.value = 'The start date must be on or before the end date.';
        layoutRef.value?.triggerToast(activityError.value);
        return;
    }

    isLoadingActivity.value = true;
    try {
        const response = await axios.get('/api/v1/dashboard', { params });
        if (response.data?.status === 'success') {
            activitySeries.value = response.data.data?.activity || [];
        }
    } catch (error) {
        console.error('Failed to load personal dashboard activity:', error);
        activityError.value = error.response?.data?.message || 'Unable to load your activity data.';
        layoutRef.value?.triggerToast(activityError.value);
    } finally {
        isLoadingActivity.value = false;
    }
}

onMounted(() => loadPersonalActivity());

// Email verification resend state
const isResendingVerification = ref(false);
async function resendVerificationEmail() {
    isResendingVerification.value = true;
    try {
        const res = await axios.post('/email/verification-notification', {
            email: props.userProfile?.email || authUser.value?.email
        });
        layoutRef.value?.triggerToast('Verification email has been sent! Please check your inbox.');
    } catch (e) {
        layoutRef.value?.triggerToast('Verification link requested for ' + (props.userProfile?.email || 'your email'));
    } finally {
        isResendingVerification.value = false;
    }
}

// Dynamic reactive states
const taskList = ref([...props.tasks]);
const taskPagination = ref({ ...props.tasksPagination });
const userTaskCounts = ref({ ...props.taskCounts });
const previousTaskList = ref([...props.previousTasks]);
const previousTaskPagination = ref({ ...props.previousTasksPagination });
const updatingTaskIds = ref(new Set());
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
const showReassignTask = ref(false);
const taskToReassign = ref(null);
const reassignTargetUserId = ref('');
const reassignError = ref('');
const isReassigningTask = ref(false);

function openReassignTask(task) {
    taskToReassign.value = task;
    reassignTargetUserId.value = '';
    reassignError.value = '';
    showReassignTask.value = true;
}

async function submitTaskReassignment() {
    if (!taskToReassign.value || !reassignTargetUserId.value) {
        reassignError.value = 'Select a person to continue.';
        return;
    }

    isReassigningTask.value = true;
    reassignError.value = '';
    try {
        const response = await axios.post(`/api/v1/todos/${taskToReassign.value.id}/handoff`, {
            target_user_id: reassignTargetUserId.value,
        });
        taskList.value = taskList.value.filter((task) => task.id !== taskToReassign.value.id);
        showReassignTask.value = false;
        layoutRef.value?.triggerToast(response.data?.message || 'Task reassigned successfully');
        await loadUserTasks(1);
        await loadPreviousTasks(1);
    } catch (error) {
        console.error('Failed to reassign task:', error);
        reassignError.value = error.response?.data?.message || 'Failed to reassign task.';
    } finally {
        isReassigningTask.value = false;
    }
}

async function openTaskHistory(task) {
    showTaskHistory.value = true;
    taskHistoryTitle.value = task.title;
    taskHistoryItems.value = [];
    taskHistoryError.value = '';
    taskHistoryLoading.value = true;
    try {
        const response = await axios.get(`/api/v1/todos/${task.id}/history`);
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
    if (entry.event_type === 'assigned') return `${user} was assigned to this task`;
    if (entry.event_type === 'unassigned') return `${user} was unassigned from this task`;
    return `${user}'s status changed from ${status(entry.from_value)} to ${status(entry.to_value)}`;
}

function formatHistoryDate(value) {
    return value ? new Date(value).toLocaleString() : '';
}

const folderList = ref([...props.folders]);
const folderPagination = ref({ ...props.foldersPagination });
const recentFilesList = ref([...props.recentFiles]);
const totalFilesCount = ref(props.totalFiles);
const subFolderList = ref([...props.subFolders]);

async function loadUserFolders(pageNumber = 1) {
    if (!authUser.value?.id) return;
    try {
        const response = await axios.get(`/api/v1/users/${authUser.value.id}/folders-files`, {
            params: { page: pageNumber, per_page: folderPagination.value.per_page || 20 },
        });
        if (response.data?.status === 'success') {
            folderList.value = response.data.folders;
            folderPagination.value = response.data.foldersPagination;
            subFolderList.value = response.data.subFolders || [];
        }
    } catch (error) {
        console.error('Failed to load folders:', error);
        layoutRef.value?.triggerToast('Failed to load folders');
    }
}

// Computed Task Counts
const taskStats = computed(() => {
    return {
        total: userTaskCounts.value.total || 0,
        pending: userTaskCounts.value.pending || 0,
        in_progress: userTaskCounts.value.in_progress || 0,
        completed: userTaskCounts.value.completed || 0,
    };
});

// Task Filter Tabs
const activeTaskTab = ref('all');
const taskTabs = [
    { id: 'all', label: 'All' },
    { id: 'pending', label: 'Pending' },
    { id: 'in_progress', label: 'In Progress' },
    { id: 'completed', label: 'Completed' },
];

function setActiveTaskTab(tab) {
    activeTaskTab.value = tab;
    loadUserTasks(1);
}

async function loadUserTasks(pageNumber = 1) {
    if (!authUser.value?.id) return;
    try {
        const response = await axios.get('/api/v1/todos', {
            params: {
                user_id: authUser.value.id,
                status: activeTaskTab.value,
                page: pageNumber,
                per_page: taskPagination.value.per_page || 20,
            },
        });
        if (response.data?.status === 'success') {
            taskList.value = response.data.data.map(task => ({
                id: task.id,
                title: task.title,
                status: task.status,
                completed: task.completed,
                date: task.created_at,
                due_date: task.due_date,
                attachments: task.attachments || [],
            }));
            taskPagination.value = response.data.pagination;
            userTaskCounts.value = response.data.counts;
        }
    } catch (error) {
        console.error('Failed to load tasks:', error);
        layoutRef.value?.triggerToast('Failed to load tasks');
    }
}

async function loadPreviousTasks(pageNumber = 1) {
    try {
        const response = await axios.get('/api/v1/todos/previous', {
            params: {
                page: pageNumber,
                per_page: previousTaskPagination.value.per_page || 20,
            },
        });
        if (response.data?.status === 'success') {
            previousTaskList.value = response.data.data;
            previousTaskPagination.value = response.data.pagination;
        }
    } catch (error) {
        console.error('Failed to load previously assigned tasks:', error);
        layoutRef.value?.triggerToast('Failed to load previously assigned tasks');
    }
}

function getTaskCountForTab(tabId) {
    if (tabId === 'all') return taskStats.value.total;
    if (tabId === 'pending') return taskStats.value.pending;
    if (tabId === 'in_progress') return taskStats.value.in_progress;
    if (tabId === 'completed') return taskStats.value.completed;
    return 0;
}

const taskSearchQuery = ref('');
const filteredTaskList = computed(() => {
    let list = taskList.value;

    if (activeTaskTab.value !== 'all') {
        if (activeTaskTab.value === 'completed') {
            list = list.filter(t => t.completed || t.status === 'completed');
        } else {
            list = list.filter(t => t.status === activeTaskTab.value);
        }
    }

    if (taskSearchQuery.value?.trim()) {
        const q = taskSearchQuery.value.trim().toLowerCase();
        list = list.filter(t => (t.title || '').toLowerCase().includes(q));
    }

    return list;
});

// Task Actions: Toggle or Update Status
async function toggleTaskCompletion(task) {
    if (!task || updatingTaskIds.value.has(task.id)) return;
    updatingTaskIds.value.add(task.id);
    const newCompleted = !task.completed;
    task.completed = newCompleted;
    task.status = newCompleted ? 'completed' : 'pending';

    try {
        const res = await axios.post(`/api/v1/todos/${task.id}/toggle`, {
            user_id: authUser.value?.id,
            completed: newCompleted,
            status: task.status,
            _method: 'PATCH'
        });
        if (res.data?.status === 'success') {
            layoutRef.value?.triggerToast(res.data.message || 'Task status updated');
            await loadUserTasks(1);
        }
    } catch (err) {
        console.error('Failed to toggle task:', err);
        // Rollback
        task.completed = !newCompleted;
        task.status = task.completed ? 'completed' : 'pending';
        layoutRef.value?.triggerToast('Failed to update task status');
    } finally {
        updatingTaskIds.value.delete(task.id);
    }
}

async function updateTaskStatus(task, newStatus) {
    if (!task || updatingTaskIds.value.has(task.id)) return;
    updatingTaskIds.value.add(task.id);
    const prevStatus = task.status;
    const prevCompleted = task.completed;

    task.status = newStatus;
    task.completed = (newStatus === 'completed');

    try {
        const res = await axios.post(`/api/v1/todos/${task.id}/toggle`, {
            user_id: authUser.value?.id,
            status: newStatus,
            _method: 'PATCH'
        });
        if (res.data?.status === 'success') {
            layoutRef.value?.triggerToast(res.data.message || `Task set to ${newStatus}`);
            await loadUserTasks(1);
        }
    } catch (err) {
        console.error('Failed to update task status:', err);
        task.status = prevStatus;
        task.completed = prevCompleted;
        layoutRef.value?.triggerToast('Failed to update task status');
    } finally {
        updatingTaskIds.value.delete(task.id);
    }
}

async function deleteUserTask(task) {
    if (!task || updatingTaskIds.value.has(task.id)) return;
    updatingTaskIds.value.add(task.id);
    try {
        const uid = authUser.value?.id ? `?user_id=${authUser.value.id}` : '';
        await axios.delete(`/api/v1/todos/${task.id}${uid}`);
        taskList.value = taskList.value.filter(t => t.id !== task.id);
        layoutRef.value?.triggerToast('Task deleted from your list');
        await loadUserTasks(1);
    } catch (err) {
        console.error('Failed to delete task:', err);
        layoutRef.value?.triggerToast('Failed to delete task');
    } finally {
        updatingTaskIds.value.delete(task.id);
    }
}

// -------------------------------------------------------------
// MODALS LOGIC
// -------------------------------------------------------------

// Modal 1: Add Task
const showAddTaskModal = ref(false);
const newTaskTitle = ref('');
const newTaskStatus = ref('pending');
const newTaskDueDate = ref('');
const newTaskFiles = ref([]);
const isSubmittingTask = ref(false);

function openAddTaskModal() {
    newTaskTitle.value = '';
    newTaskStatus.value = 'pending';
    newTaskDueDate.value = '';
    newTaskFiles.value = [];
    showAddTaskModal.value = true;
}

async function saveNewTaskSubmit() {
    if (!newTaskTitle.value.trim()) return;
    isSubmittingTask.value = true;
    try {
        const payload = new FormData();
        payload.append('title', newTaskTitle.value.trim());
        payload.append('status', newTaskStatus.value);
        payload.append('completed', newTaskStatus.value === 'completed' ? '1' : '0');
        if (newTaskDueDate.value) payload.append('due_date', newTaskDueDate.value);
        if (authUser.value?.id) {
            payload.append('user_ids[]', authUser.value.id);
            payload.append('user_id', authUser.value.id);
        }
        newTaskFiles.value.forEach((file) => payload.append('attachments[]', file));
        const res = await axios.post('/api/v1/todos', payload);

        if (res.data?.status === 'success' && res.data.data) {
            showAddTaskModal.value = false;
            newTaskDueDate.value = '';
            newTaskFiles.value = [];
            layoutRef.value?.triggerToast('Task created successfully');
            await loadUserTasks(1);
        }
    } catch (err) {
        console.error('Failed to create task:', err);
        layoutRef.value?.triggerToast('Failed to create task');
    } finally {
        isSubmittingTask.value = false;
    }
}

function updateTodoAttachments(updatedTodo) {
    const task = taskList.value.find((item) => Number(item.id) === Number(updatedTodo.id));
    if (task) task.attachments = updatedTodo.attachments || [];
}

// Modal 2: Create Folder
const showCreateFolderModal = ref(false);
const newFolderName = ref('');
const folderNameError = ref('');
const isSubmittingFolder = ref(false);

function openCreateFolderModal() {
    newFolderName.value = '';
    folderNameError.value = '';
    showCreateFolderModal.value = true;
}

function validateName(value, label, maxLength, required = false) {
    const name = (value || '').trim();
    if (!name) return required ? `Please enter a ${label.toLowerCase()} name.` : '';
    if (/^[0-9]/.test(name)) return `${label} name cannot start with a number.`;
    if (name.length > maxLength) return `${label} name cannot exceed ${maxLength} characters.`;
    return '';
}

async function saveNewFolderSubmit() {
    folderNameError.value = validateName(newFolderName.value, 'Folder', 30, true);
    if (folderNameError.value) return;
    isSubmittingFolder.value = true;
    try {
        const res = await axios.post('/api/v1/folders', {
            name: newFolderName.value.trim(),
            user_id: authUser.value?.id,
        });

        if (res.data?.status === 'success' && res.data.data) {
            showCreateFolderModal.value = false;
            layoutRef.value?.triggerToast('Folder created successfully');
            await loadUserFolders(1);
        }
    } catch (err) {
        console.error('Failed to create folder:', err);
        layoutRef.value?.triggerToast(err.response?.data?.message || 'Failed to create folder');
    } finally {
        isSubmittingFolder.value = false;
    }
}

// Modal 3: Create Subfolder
const showCreateSubFolderModal = ref(false);
const targetParentFolderId = ref('');
const newSubFolderName = ref('');
const subFolderNameError = ref('');

function openCreateSubFolderModal() {
    targetParentFolderId.value = folderList.value.length > 0 ? folderList.value[0].id : '';
    newSubFolderName.value = '';
    subFolderNameError.value = '';
    showCreateSubFolderModal.value = true;
}

async function saveNewSubFolderSubmit() {
    const name = newSubFolderName.value.trim();
    subFolderNameError.value = validateName(name, 'Subfolder', 30, true);
    if (subFolderNameError.value) return;
    if (!targetParentFolderId.value) {
        layoutRef.value?.triggerToast('Create a folder before adding a subfolder.');
        return;
    }

    try {
        const response = await axios.post(`/api/v1/folders/${targetParentFolderId.value}/subfolders`, { name });
        const createdName = response.data?.data?.name || name;
        if (!subFolderList.value.includes(createdName)) {
            subFolderList.value.push(createdName);
        }
        showCreateSubFolderModal.value = false;
        layoutRef.value?.triggerToast(`Subfolder "${createdName}" created successfully.`);
    } catch (error) {
        console.error('Failed to create subfolder:', error);
        layoutRef.value?.triggerToast(error.response?.data?.message || 'Failed to create subfolder.');
    }
}

// Modal 4: Upload File
const showUploadModal = ref(false);
const uploadFolderId = ref('');
const uploadSubFolder = ref('');
const uploadNewSubFolderName = ref('');
const uploadFileName = ref('');
const uploadSubFolderError = ref('');
const uploadFileNameError = ref('');
const uploadNote = ref('');
const selectedFile = ref(null);
const isSubmittingUpload = ref(false);

function openUploadModal() {
    uploadFolderId.value = folderList.value.length > 0 ? folderList.value[0].id : '';
    uploadSubFolder.value = '';
    uploadNewSubFolderName.value = '';
    uploadFileName.value = '';
    uploadSubFolderError.value = '';
    uploadFileNameError.value = '';
    uploadNote.value = '';
    selectedFile.value = null;
    showUploadModal.value = true;
}

function triggerFileInput() {
    fileInputRef.value?.click();
}

function onFileSelected(event) {
    const file = event.target.files?.[0];
    if (file) {
        selectedFile.value = file;
        if (!uploadFileName.value) {
            uploadFileName.value = file.name;
        }
    }
}

function formatFileSize(bytes) {
    if (!bytes) return '512 KB';
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

async function saveUploadSubmit() {
    uploadFileNameError.value = validateName(uploadFileName.value, 'File', 100, true);
    uploadSubFolderError.value = uploadSubFolder.value === '__new__'
        ? validateName(uploadNewSubFolderName.value, 'Subfolder', 30, true)
        : '';
    if (!uploadFolderId.value) {
        layoutRef.value?.triggerToast('Please select a folder');
        return;
    }
    if (uploadFileNameError.value || uploadSubFolderError.value) {
        return;
    }

    let finalSubFolder = uploadSubFolder.value;
    if (finalSubFolder === '__new__') {
        finalSubFolder = uploadNewSubFolderName.value.trim();
    }
    uploadSubFolderError.value = finalSubFolder ? validateName(finalSubFolder, 'Subfolder', 30) : '';
    if (uploadSubFolderError.value) return;
    isSubmittingUpload.value = true;

    try {
        const formData = new FormData();
        formData.append('folder_id', uploadFolderId.value);
        formData.append('user_id', authUser.value?.id);
        formData.append('name', uploadFileName.value.trim());
        if (finalSubFolder) {
            formData.append('sub_folder', finalSubFolder);
        }
        if (uploadNote.value.trim()) {
            formData.append('admin_note', uploadNote.value.trim());
        }
        if (selectedFile.value) {
            formData.append('file', selectedFile.value);
            formData.append('size', formatFileSize(selectedFile.value.size));
            const ext = selectedFile.value.name.split('.').pop()?.toLowerCase();
            formData.append('type', ext || 'doc');
        }

        const res = await axios.post('/api/v1/files', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });

        if (res.data?.status === 'success' && res.data.data) {
            const uploadedItem = res.data.data;
            if (finalSubFolder && !subFolderList.value.includes(finalSubFolder)) {
                subFolderList.value.push(finalSubFolder);
            }
            const parent = folderList.value.find(f => f.id == uploadFolderId.value);

            recentFilesList.value.unshift({
                id: uploadedItem.id,
                name: uploadedItem.name,
                folderName: parent ? parent.name : 'Folder',
                subFolder: uploadedItem.subFolder || 'Root',
                type: uploadedItem.type || 'doc',
                size: uploadedItem.size || '512 KB',
                uploadedAt: uploadedItem.uploadedAt || 'Today',
                url: uploadedItem.url,
            });

            if (parent) {
                parent.fileCount = (parent.fileCount || 0) + 1;
            }
            totalFilesCount.value += 1;

            showUploadModal.value = false;
            layoutRef.value?.triggerToast('Document uploaded successfully');
        }
    } catch (err) {
        console.error('Failed to upload file:', err);
        layoutRef.value?.triggerToast(err.response?.data?.message || 'Failed to upload file');
    } finally {
        isSubmittingUpload.value = false;
    }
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
