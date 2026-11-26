<template>
    <AppLayout ref="layoutRef">
        <div class="space-y-6">
            <!-- Page Title -->
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-[#B31942]">
                        {{ isUserView ? 'My Documents & Folders' : 'Users' }}
                    </h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20">
                        Folder Directory
                    </span>
                </div>
            </div>

            <!-- Grid: Left side Folders/Files Area & Right side To-Do List Area -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

                <!-- Left 2 Columns: User Folders & Files Section -->
                <div class="xl:col-span-2 space-y-5">

                    <!-- ========================================== -->
                    <!-- VIEW 1: ALL FOLDERS GRID (activeFolder is null) -->
                    <!-- ========================================== -->
                    <div v-if="!activeFolder" class="space-y-5">
                        <!-- Header Row: Back button, Avatar, User Name & Action Bar -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/90 shadow-2xs">
                            <!-- User Identification -->
                            <div class="flex items-center space-x-3.5">
                                <!-- Back Arrow Button -->
                                <Link
                                    :href="isUserView ? '/dashboard' : '/users'"
                                    class="p-2 rounded-xl text-[#0A3161]/70 hover:text-[#0A3161] hover:bg-[#EAF1F8] transition-colors cursor-pointer"
                                    :title="isUserView ? 'Back to Dashboard' : 'Back to Users'"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                    </svg>
                                </Link>

                                <!-- Circular User Avatar -->
                                <div class="w-10 h-10 rounded-full bg-[#0A3161] text-white flex items-center justify-center shrink-0 shadow-xs">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"></path>
                                    </svg>
                                </div>

                                <!-- User Name -->
                                <div>
                                    <h2 class="text-xl font-bold tracking-tight text-[#B31942]">{{ currentUser?.name || 'User' }}</h2>
                                    <p class="text-xs text-[#0A3161]/70 font-medium">{{ currentUser?.email || '' }}</p>
                                </div>
                            </div>

                            <!-- Top Right Controls: Create Folder Button & Search Input -->
                            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                                <!-- Create Folder Button with Brand Blue Circle -->
                                <button
                                    @click="openCreateFolderModal"
                                    class="inline-flex items-center justify-between bg-white hover:bg-gray-50 border border-gray-300 rounded-full pl-4 pr-1 py-1 text-sm font-semibold text-gray-700 shadow-2xs transition-all active:scale-98 cursor-pointer"
                                >
                                    <span class="mr-3">Create folder</span>
                                    <div class="w-7 h-7 rounded-full bg-[#0A3161] text-white flex items-center justify-center shadow-xs">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                                        </svg>
                                    </div>
                                </button>

                                <!-- Search Folder, Subfolder, and Files Input -->
                                <div class="relative w-full sm:w-64 md:w-80">
                                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                                            <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                                        </svg>
                                    </span>
                                    <input
                                        v-model="searchQuery"
                                        type="text"
                                        placeholder="Search folders, subfolders, files..."
                                        class="w-full pl-9 pr-8 py-2 text-xs sm:text-sm bg-gray-50 border border-gray-200 rounded-full text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161] transition-all"
                                    >
                                    <button
                                        v-if="searchQuery"
                                        @click="searchQuery = ''"
                                        type="button"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600 cursor-pointer"
                                        title="Clear search"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Active Search Indicator Banner -->
                        <div
                            v-if="searchQuery"
                            class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-[#EAF1F8] border border-[#0A3161]/20 rounded-xl px-4 py-2.5 text-xs text-[#0A3161] animate-in fade-in duration-150"
                        >
                            <div class="flex items-center space-x-2">
                                <svg class="w-4 h-4 text-[#0A3161] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                                </svg>
                                <span>
                                    Search results for "<strong>{{ searchQuery }}</strong>":
                                    <span class="font-bold">{{ filteredFolders.length }}</span> folder(s),
                                    <span class="font-bold">{{ globalMatchingSubfolders.length }}</span> subfolder(s),
                                    <span class="font-bold">{{ matchingFilesList.length }}</span> file(s)
                                </span>
                            </div>
                            <button
                                @click="searchQuery = ''"
                                class="text-xs font-bold text-[#B31942] hover:underline cursor-pointer self-start sm:self-auto"
                            >
                                Clear search
                            </button>
                        </div>

                        <!-- Folders Grid (2 Columns) -->
                        <div v-if="filteredFolders.length > 0" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div
                                    v-for="(folder, index) in paginatedFolders"
                                    :key="folder.id || index"
                                    @click="openFolder(folder)"
                                    class="bg-white hover:bg-blue-50/20 border border-gray-200/90 hover:border-[#0A3161]/30 rounded-2xl p-4 flex items-center justify-between shadow-2xs hover:shadow-md transition-all duration-200 group cursor-pointer relative"
                                >
                                    <!-- Folder Icon & Name -->
                                    <div class="flex items-center space-x-3.5 min-w-0">
                                        <div class="w-11 h-11 rounded-xl bg-[#EAF1F8] group-hover:bg-[#0A3161] text-[#0A3161] group-hover:text-white flex items-center justify-center shrink-0 transition-colors shadow-2xs">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="text-sm sm:text-base font-semibold text-gray-800 group-hover:text-[#0A3161] truncate block transition-colors">
                                                {{ folder.name }}
                                            </span>
                                            <div class="flex items-center flex-wrap gap-1.5 mt-0.5">
                                                <span class="text-xs text-gray-500 font-medium">
                                                    {{ getFolderFileCount(folder) }} files
                                                </span>
                                                <!-- Matching Files Count Badge -->
                                                <template v-if="searchQuery">
                                                    <span
                                                        v-if="getFolderMatchingCount(folder) > 0"
                                                        class="inline-flex items-center space-x-1 text-[10px] font-bold text-[#0A3161] bg-[#EAF1F8] px-2 py-0.5 rounded-full border border-[#0A3161]/20"
                                                    >
                                                        <span>{{ getFolderMatchingCount(folder) }} matching file(s)</span>
                                                    </span>
                                                    <span
                                                        v-for="subf in getFolderMatchingSubfolders(folder)"
                                                        :key="subf"
                                                        class="inline-flex items-center space-x-1 text-[10px] font-bold text-[#B31942] bg-[#FDF0F3] px-2 py-0.5 rounded-full border border-[#B31942]/20"
                                                    >
                                                        <span>Subfolder: {{ subf }}</span>
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Kebab Menu (3 dots) -->
                                    <div class="relative" @click.stop>
                                        <button
                                            @click="toggleFolderMenu(folder.id)"
                                            class="p-2 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-colors cursor-pointer"
                                            title="Folder options"
                                        >
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path>
                                            </svg>
                                        </button>

                                        <!-- Folder Action Dropdown: ONLY Edit Folder & Delete Folder -->
                                        <div
                                            v-if="activeMenuFolderId === folder.id"
                                            class="absolute right-0 mt-1 w-40 bg-white rounded-xl shadow-xl border border-gray-100 py-1.5 z-30 text-xs font-semibold text-gray-700 animate-in fade-in zoom-in-95 duration-150"
                                        >
                                            <!-- Edit Folder -->
                                            <button
                                                @click.stop="openEditFolderModal(folder)"
                                                class="w-full text-left px-3.5 py-2 hover:bg-blue-50 text-gray-700 hover:text-[#0A3161] flex items-center space-x-2 cursor-pointer transition-colors"
                                            >
                                                <svg class="w-4 h-4 text-[#0A3161]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                                <span>Edit Folder</span>
                                            </button>

                                            <!-- Delete Folder (Negative => Red) -->
                                            <button
                                                @click.stop="openDeleteFolderModal(folder)"
                                                class="w-full text-left px-3.5 py-2 hover:bg-rose-50 flex items-center space-x-2 text-[#B31942] cursor-pointer transition-colors"
                                            >
                                                <svg class="w-4 h-4 text-[#B31942]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                                <span>Delete Folder</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Folders Pagination Controls -->
                            <div
                                v-if="filteredFolders.length > 0"
                                class="flex flex-col sm:flex-row items-center justify-between gap-3 bg-white p-3.5 sm:p-4 rounded-2xl border border-gray-200/90 shadow-2xs"
                            >
                                <div class="text-xs font-semibold text-[#0A3161]/80">
                                    Showing <span class="font-bold text-[#0A3161]">{{ startFolderIndex }}</span> to <span class="font-bold text-[#0A3161]">{{ endFolderIndex }}</span> of <span class="font-bold text-[#B31942]">{{ totalFoldersCount }}</span> folders
                                </div>

                                <div class="flex items-center space-x-1.5 flex-wrap justify-center">
                                    <button
                                        type="button"
                                        :disabled="foldersCurrentPage === 1"
                                        @click="loadFoldersAndFilesFromDb({ folderPage: foldersCurrentPage - 1 })"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center space-x-1"
                                        :class="foldersCurrentPage === 1 ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200 cursor-pointer shadow-2xs'"
                                    >
                                        <span>‹ Previous</span>
                                    </button>

                                    <template v-for="page in visibleFolderPages" :key="page">
                                        <span v-if="page === '...'" class="px-2 text-xs text-gray-400 font-bold select-none">...</span>
                                        <button
                                            v-else
                                            type="button"
                                            @click="loadFoldersAndFilesFromDb({ folderPage: page })"
                                            class="w-8 h-8 rounded-xl text-xs font-bold transition-all cursor-pointer flex items-center justify-center shadow-2xs"
                                            :class="foldersCurrentPage === page ? 'bg-[#0A3161] text-white shadow-xs' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200'"
                                        >
                                            {{ page }}
                                        </button>
                                    </template>

                                    <button
                                        type="button"
                                        :disabled="foldersCurrentPage === totalFolderPages"
                                        @click="loadFoldersAndFilesFromDb({ folderPage: foldersCurrentPage + 1 })"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center space-x-1"
                                        :class="foldersCurrentPage === totalFolderPages ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200 cursor-pointer shadow-2xs'"
                                    >
                                        <span>Next ›</span>
                                    </button>
                                </div>

                                <div class="flex items-center space-x-2 text-xs font-semibold text-[#0A3161]/80">
                                    <span>Per page:</span>
                                    <select
                                        v-model="foldersPerPage"
                                        @change="loadFoldersAndFilesFromDb({ folderPage: 1 })"
                                        class="bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1 text-xs font-bold text-[#0A3161] focus:ring-1 focus:ring-[#0A3161] outline-none cursor-pointer"
                                    >
                                        <option :value="6">6</option>
                                        <option :value="12">12</option>
                                        <option :value="24">24</option>
                                        <option value="all">All</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Matching Files Direct Results Section (When searching) -->
                        <div
                            v-if="searchQuery && matchingFilesList.length > 0"
                            class="space-y-3 pt-3 animate-in fade-in duration-200"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-200 pb-2.5">
                                <div class="flex items-center space-x-2.5">
                                    <div class="w-2.5 h-5 bg-[#0A3161] rounded-full"></div>
                                    <h3 class="text-base font-bold text-[#0A3161]">
                                        Matching Files
                                    </h3>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-[#0A3161] text-white">
                                        {{ matchingFilesList.length }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 font-medium">
                                    Click "View" to open directly, or click the folder name to jump to its folder
                                </p>
                            </div>

                            <!-- Grid of Matching File Cards -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div
                                    v-for="file in matchingFilesList"
                                    :key="file.id"
                                    @click="openMatchingFile(file)"
                                    class="bg-white hover:bg-gray-50/70 border border-gray-200/90 hover:border-gray-300 rounded-2xl p-4 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between group relative cursor-pointer"
                                >
                                    <div>
                                        <div class="flex items-start justify-between">
                                            <div class="flex items-start space-x-3.5 min-w-0">
                                                <!-- File Icon Badge (Click to View) -->
                                                <div
                                                    @click.stop="viewFileInNewTab(file)"
                                                    :class="[
                                                        'w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 font-extrabold text-[11px] shadow-2xs cursor-pointer hover:opacity-85 transition-opacity',
                                                        getFileBadgeClass(file.type)
                                                    ]"
                                                    title="View file"
                                                >
                                                    <svg v-if="file.type === 'pdf'" class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                                                        <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-9.5 8.5h-2v1h2c.55 0 1-.45 1-1s-.45-1-1-1zm6 3.5h-1.5v-1h1.5c.55 0 1-.45 1-1s-.45-1-1-1H14v5h1.5v-2zm-3-4.5h-1.5v5H12c.55 0 1-.45 1-1V11c0-.55-.45-1-1-1z"></path>
                                                    </svg>
                                                    <svg v-else-if="file.type === 'excel' || file.type === 'csv'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                    </svg>
                                                    <svg v-else-if="file.type === 'photo' || file.type === 'image'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                    </svg>
                                                    <svg v-else-if="file.type === 'video'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                                    </svg>
                                                    <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                    </svg>
                                                </div>

                                                <!-- File Name & User Name -->
                                                <div class="min-w-0">
                                                    <div class="text-[11px] text-[#0A3161]/70 font-semibold truncate">
                                                        {{ file.uploadedBy || currentUser?.name }}
                                                    </div>
                                                    <!-- File Title (Click to view) -->
                                                    <div
                                                        @click.stop="viewFileInNewTab(file)"
                                                        class="text-sm sm:text-base font-bold text-[#B31942] hover:underline truncate cursor-pointer"
                                                        title="Click to view file"
                                                    >
                                                        {{ file.name }}
                                                    </div>
                                                    <!-- Sequence: folder > sub folder -->
                                                    <div class="text-[11px] text-[#0A3161] font-semibold mt-0.5 flex items-center space-x-1 flex-wrap">
                                                        <button
                                                            type="button"
                                                            @click.stop="openFolderById(file.folderId)"
                                                            class="hover:underline text-[#0A3161] font-bold cursor-pointer"
                                                            title="Open this folder"
                                                        >
                                                            {{ file.folderName }}
                                                        </button>
                                                        <template v-if="file.subFolder">
                                                            <span class="text-gray-400">></span>
                                                            <span class="font-bold text-[#0A3161]">{{ file.subFolder }}</span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Direct View Button + Download + Share -->
                                            <div class="flex items-center space-x-1 shrink-0" @click.stop>
                                                <button
                                                    type="button"
                                                    @click.stop="viewFileInNewTab(file)"
                                                    class="inline-flex items-center space-x-1 px-2.5 py-1 text-xs font-bold text-[#0A3161] hover:text-white bg-[#EAF1F8] hover:bg-[#0A3161] border border-[#0A3161]/30 rounded-lg transition-all cursor-pointer shadow-2xs active:scale-95"
                                                    title="View file"
                                                >
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                    <span>View</span>
                                                </button>
                                                <!-- Download -->
                                                <button type="button" @click.stop="downloadFile(file)" class="inline-flex items-center justify-center w-7 h-7 text-[#0A3161] hover:text-white bg-[#EAF1F8] hover:bg-[#0A3161] border border-[#0A3161]/30 rounded-lg transition-all cursor-pointer shadow-2xs active:scale-95" title="Download file">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                                </button>
                                                <!-- Share dropdown -->
                                                <div class="relative" @click.stop>
                                                    <button type="button" @click.stop="toggleShareMenu(file.id)" class="inline-flex items-center justify-center w-7 h-7 text-[#0A3161] hover:text-white bg-[#EAF1F8] hover:bg-[#0A3161] border border-[#0A3161]/30 rounded-lg transition-all cursor-pointer shadow-2xs active:scale-95" title="Share file">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" /></svg>
                                                    </button>
                                                    <div v-if="activeShareMenuId === file.id" class="absolute right-0 top-9 z-50 w-44 bg-white border border-gray-200 rounded-xl shadow-lg py-1 animate-in fade-in duration-100">
                                                        <button type="button" @click.stop="copyFileLink(file)" class="w-full flex items-center space-x-2.5 px-3 py-2 text-xs font-semibold text-[#0A3161] hover:bg-[#EAF1F8] transition-colors">
                                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                                            <span>Copy Link</span>
                                                        </button>
                                                        <button type="button" @click.stop="shareViaWhatsApp(file)" class="w-full flex items-center space-x-2.5 px-3 py-2 text-xs font-semibold text-[#0A3161] hover:bg-[#EAF1F8] transition-colors">
                                                            <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.885 3.786"/></svg>
                                                            <span>Share via WhatsApp</span>
                                                        </button>
                                                        <button type="button" @click.stop="shareViaEmail(file)" class="w-full flex items-center space-x-2.5 px-3 py-2 text-xs font-semibold text-[#0A3161] hover:bg-[#EAF1F8] transition-colors">
                                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect width="20" height="16" x="2" y="4" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="m22 7-8.97 5.7a1.94 1.94 0 01-2.06 0L2 7"/></svg>
                                                            <span>Share via Email</span>
                                                        </button>
                                                        <template v-if="isPdfFile(file)">
                                                        <div class="border-t border-gray-100 my-1"></div>
                                                        <button type="button" @click.stop="printFile(file)" class="w-full flex items-center space-x-2.5 px-3 py-2 text-xs font-semibold text-[#B31942] hover:bg-[#FDF0F3] transition-colors">
                                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                                            </svg>
                                                            <span>Print PDF</span>
                                                        </button>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bottom Row: Date & Size -->
                                    <div class="flex items-center justify-between text-xs text-gray-500 pt-3 border-t border-gray-100 mt-3">
                                        <div class="truncate">
                                            <span class="font-medium">Date: </span>
                                            <span class="font-semibold text-gray-700">{{ file.uploadedAt || '28/10/2026' }}</span>
                                        </div>
                                        <div class="flex items-center space-x-2 shrink-0">
                                            <span class="font-bold text-gray-700">{{ file.size || '5.9 KB' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Empty state if search returns nothing or user has 0 folders -->
                        <div
                            v-if="filteredFolders.length === 0 && matchingFilesList.length === 0"
                            class="bg-white rounded-2xl border border-dashed border-[#0A3161]/25 p-10 text-center space-y-3"
                        >
                            <div class="w-12 h-12 mx-auto rounded-full bg-[#EAF1F8] text-[#0A3161] flex items-center justify-center">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"></path>
                                </svg>
                            </div>
                            <div class="text-sm font-bold text-[#0A3161]">
                                {{ searchQuery ? `No folders, subfolders, or files matching "${searchQuery}"` : 'No folders created yet' }}
                            </div>
                            <p class="text-xs text-[#0A3161]/70 max-w-sm mx-auto">
                                {{ searchQuery ? 'Try searching for a different folder name, subfolder, or file name.' : 'This user currently has no folders. Click "Create folder" above to create one.' }}
                            </p>
                            <button
                                v-if="searchQuery"
                                @click="searchQuery = ''"
                                class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-all active:scale-95 cursor-pointer"
                            >
                                <span>Clear search</span>
                            </button>
                            <button
                                v-else
                                @click="openCreateFolderModal"
                                class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-all active:scale-95 cursor-pointer"
                            >
                                <span>Create folder</span>
                                <span class="text-sm">+</span>
                            </button>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- VIEW 2: OPENED FOLDER & FILES VIEW (Image 1 style) -->
                    <!-- ========================================== -->
                    <div v-else class="space-y-5 animate-in fade-in duration-200">
                        <!-- Navigation Bar: Back button, User & Folder Breadcrumb, Upload Button & Search -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/90 shadow-2xs">
                            <div class="flex items-center space-x-3.5 min-w-0">
                                <!-- Back Arrow to Folders Grid -->
                                <button
                                    @click="closeFolder"
                                    class="p-2 rounded-xl text-gray-600 hover:text-[#0A3161] hover:bg-gray-100 transition-colors cursor-pointer"
                                    title="Back to all folders"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                    </svg>
                                </button>

                                <!-- Folder Breadcrumb -->
                                <div class="min-w-0">
                                    <div class="flex items-center space-x-2">
                                        <span
                                            @click="closeFolder"
                                            class="text-sm font-semibold text-[#0A3161]/70 hover:text-[#0A3161] cursor-pointer transition-colors"
                                        >
                                            {{ currentUser.name }}
                                        </span>
                                        <span class="text-gray-400">/</span>
                                        <h2 class="text-lg sm:text-xl font-bold text-[#B31942] truncate">{{ activeFolder.name }}</h2>
                                    </div>
                                    <p class="text-xs text-[#0A3161]/70 font-medium">
                                        {{ currentFolderFiles.length }} file{{ currentFolderFiles.length === 1 ? '' : 's' }} in folder
                                    </p>
                                </div>
                            </div>

                            <!-- Actions: New Subfolder Button, Upload File Button & Search File Input -->
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                                <!-- + New Subfolder Button (No file name needed) -->
                                <button
                                    type="button"
                                    @click="openCreateSubFolderModal"
                                    class="inline-flex items-center space-x-1.5 bg-white hover:bg-[#EAF1F8] border border-[#0A3161]/30 text-[#0A3161] text-xs sm:text-sm font-bold px-3.5 py-2 rounded-full shadow-2xs transition-all active:scale-95 cursor-pointer shrink-0"
                                    title="Create a new subfolder in this folder"
                                >
                                    <svg class="w-4 h-4 text-[#0A3161]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"></path>
                                    </svg>
                                    <span>+ New Subfolder</span>
                                </button>

                                <!-- Upload File Button (Opens Add File Modal, Blue Branding => Positive, NO GREEN!) -->
                                <button
                                    @click="openAddFileModal"
                                    class="inline-flex items-center space-x-2 bg-[#0A3161] hover:bg-[#07244a] text-white text-xs sm:text-sm font-bold px-4 py-2 rounded-full shadow-xs transition-all active:scale-95 cursor-pointer shrink-0"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                                    </svg>
                                    <span>Upload file</span>
                                </button>

                                <!-- Search File Input -->
                                <div class="relative w-full sm:w-56">
                                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                                            <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                                        </svg>
                                    </span>
                                    <input
                                        v-model="fileSearchQuery"
                                        type="text"
                                        placeholder="Search subfolder, file..."
                                        class="w-full pl-9 pr-8 py-2 text-xs sm:text-sm bg-gray-50 border border-gray-200 rounded-full text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161] transition-all"
                                    >
                                    <button
                                        v-if="fileSearchQuery"
                                        @click="fileSearchQuery = ''"
                                        type="button"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600 cursor-pointer"
                                        title="Clear search"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Sub-Folder Navigation Chips (horizontally scrollable if many subfolders) -->
                        <div class="flex items-center space-x-2 overflow-x-auto pb-1.5 custom-scrollbar flex-nowrap">
                            <span class="text-xs font-bold text-gray-500 mr-1 shrink-0">Filter by subfolder:</span>
                            <button
                                @click="activeSubFolderFilter = 'all'"
                                :class="[
                                    'px-3 py-1 rounded-full text-xs font-semibold transition-all cursor-pointer shrink-0',
                                    activeSubFolderFilter === 'all'
                                        ? 'bg-[#0A3161] text-white shadow-xs font-bold'
                                        : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'
                                ]"
                            >
                                All ({{ currentFolderFiles.length }})
                            </button>
                            <button
                                v-for="sf in availableSubFolders"
                                :key="sf"
                                @click="activeSubFolderFilter = sf"
                                :class="[
                                    'px-3 py-1 rounded-full text-xs font-semibold transition-all cursor-pointer flex items-center space-x-1 shrink-0',
                                    activeSubFolderFilter === sf
                                        ? 'bg-[#0A3161] text-white shadow-xs font-bold'
                                        : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'
                                ]"
                            >
                                <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                </svg>
                                <span>{{ sf }} ({{ getSubFolderFileCount(sf) }})</span>
                            </button>
                        </div>

                        <!-- Files Grid / List matching Image 1 layout -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div
                                v-for="file in paginatedCurrentFolderFiles"
                                :key="file.id"
                                @click="openFileDetails(file)"
                                class="bg-white hover:bg-gray-50/70 border border-gray-200/90 hover:border-gray-300 rounded-2xl p-4 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between group relative cursor-pointer"
                            >
                                <div>
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-start space-x-3.5 min-w-0">
                                            <!-- File Icon Badge (Click to View) -->
                                            <div
                                                @click.stop="viewFileInNewTab(file)"
                                                :class="[
                                                    'w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 font-extrabold text-[11px] shadow-2xs cursor-pointer hover:opacity-85 transition-opacity',
                                                    getFileBadgeClass(file.type)
                                                ]"
                                                title="View file"
                                            >
                                                <svg v-if="file.type === 'pdf'" class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                                                    <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-9.5 8.5h-2v1h2c.55 0 1-.45 1-1s-.45-1-1-1zm6 3.5h-1.5v-1h1.5c.55 0 1-.45 1-1s-.45-1-1-1H14v5h1.5v-2zm-3-4.5h-1.5v5H12c.55 0 1-.45 1-1V11c0-.55-.45-1-1-1z"></path>
                                                </svg>
                                                <svg v-else-if="file.type === 'excel' || file.type === 'csv'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                </svg>
                                                <svg v-else-if="file.type === 'photo' || file.type === 'image'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                </svg>
                                                <svg v-else-if="file.type === 'video'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                                </svg>
                                                <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                </svg>
                                            </div>

                                            <!-- File Name & User Name (Image 1 style) -->
                                            <div class="min-w-0">
                                                <div class="text-[11px] text-[#0A3161]/70 font-semibold truncate">
                                                    {{ file.uploadedBy || currentUser.name }}
                                                </div>
                                                <div
                                                    @click.stop="viewFileInNewTab(file)"
                                                    class="text-sm sm:text-base font-bold text-[#B31942] hover:underline truncate cursor-pointer"
                                                    title="Click to view file"
                                                >
                                                    {{ file.name }}
                                                </div>
                                                <!-- Sequence: folder > sub folder -->
                                                <div class="text-[11px] text-[#0A3161] font-semibold mt-0.5 flex items-center space-x-1">
                                                    <span>{{ activeFolder.name }}</span>
                                                    <template v-if="file.subFolder">
                                                        <span class="text-gray-400">></span>
                                                        <span class="font-bold text-[#0A3161]">{{ file.subFolder }}</span>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Top Right Actions: View + Download + Share -->
                                        <div class="flex items-center space-x-1 shrink-0" @click.stop>
                                            <!-- View Button -->
                                            <button
                                                type="button"
                                                @click.stop="viewFileInNewTab(file)"
                                                class="inline-flex items-center space-x-1 px-2.5 py-1 text-xs font-bold text-[#0A3161] hover:text-white bg-[#EAF1F8] hover:bg-[#0A3161] border border-[#0A3161]/30 rounded-lg transition-all cursor-pointer shadow-2xs active:scale-95"
                                                title="View file"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <span>View</span>
                                            </button>

                                            <!-- Download Button -->
                                            <button
                                                type="button"
                                                @click.stop="downloadFile(file)"
                                                class="inline-flex items-center justify-center w-7 h-7 text-[#0A3161] hover:text-white bg-[#EAF1F8] hover:bg-[#0A3161] border border-[#0A3161]/30 rounded-lg transition-all cursor-pointer shadow-2xs active:scale-95"
                                                title="Download file"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                </svg>
                                            </button>

                                            <!-- Share Dropdown -->
                                            <div class="relative" @click.stop>
                                                <button
                                                    type="button"
                                                    @click.stop="toggleShareMenu(file.id)"
                                                    class="inline-flex items-center justify-center w-7 h-7 text-[#0A3161] hover:text-white bg-[#EAF1F8] hover:bg-[#0A3161] border border-[#0A3161]/30 rounded-lg transition-all cursor-pointer shadow-2xs active:scale-95"
                                                    title="Share file"
                                                >
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                                                    </svg>
                                                </button>
                                                <!-- Share Dropdown Menu -->
                                                <div
                                                    v-if="activeShareMenuId === file.id"
                                                    class="absolute right-0 top-9 z-50 w-44 bg-white border border-gray-200 rounded-xl shadow-lg py-1 animate-in fade-in duration-100"
                                                >
                                                    <button type="button" @click.stop="copyFileLink(file)" class="w-full flex items-center space-x-2.5 px-3 py-2 text-xs font-semibold text-[#0A3161] hover:bg-[#EAF1F8] transition-colors">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                                        <span>Copy Link</span>
                                                    </button>
                                                    <button type="button" @click.stop="shareViaWhatsApp(file)" class="w-full flex items-center space-x-2.5 px-3 py-2 text-xs font-semibold text-[#0A3161] hover:bg-[#EAF1F8] transition-colors">
                                                        <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.885 3.786"/></svg>
                                                        <span>Share via WhatsApp</span>
                                                    </button>
                                                    <button type="button" @click.stop="shareViaEmail(file)" class="w-full flex items-center space-x-2.5 px-3 py-2 text-xs font-semibold text-[#0A3161] hover:bg-[#EAF1F8] transition-colors">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect width="20" height="16" x="2" y="4" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="m22 7-8.97 5.7a1.94 1.94 0 01-2.06 0L2 7"/></svg>
                                                        <span>Share via Email</span>
                                                    </button>
                                                    <template v-if="isPdfFile(file)">
                                                    <div class="border-t border-gray-100 my-1"></div>
                                                    <button type="button" @click.stop="printFile(file)" class="w-full flex items-center space-x-2.5 px-3 py-2 text-xs font-semibold text-[#B31942] hover:bg-[#FDF0F3] transition-colors">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                                        </svg>
                                                        <span>Print PDF</span>
                                                    </button>
                                                    </template>
                                                </div>
                                            </div>

                                            <!-- Three dots options button -->
                                            <button
                                                type="button"
                                                @click.stop="openFileOptionsModal(file)"
                                                class="p-1.5 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors cursor-pointer shrink-0"
                                                title="Options"
                                            >
                                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Admin Note pill if attached -->
                                    <div
                                        v-if="file.adminNote"
                                        class="mt-3 p-2.5 bg-blue-50/70 border border-blue-200/70 rounded-xl flex items-start space-x-2 text-xs text-[#0A3161]"
                                    >
                                        <span class="font-bold shrink-0">📝 Note:</span>
                                        <span class="font-medium text-gray-700 flex-1">{{ file.adminNote }}</span>
                                    </div>
                                </div>

                                <!-- Bottom Row: Date & File Size & Direct View Link -->
                                <div class="mt-4 pt-2.5 border-t border-gray-100 flex items-center justify-between text-xs text-[#0A3161]/70 font-medium">
                                    <div>Date : <span class="font-semibold text-[#0A3161]">{{ file.uploadedAt }}</span></div>
                                    <div class="flex items-center space-x-3">
                                        <span v-if="file.size" class="text-[11px] font-semibold text-[#0A3161]/60">{{ file.size }}</span>
                                        <button
                                            type="button"
                                            @click.stop="viewFileInNewTab(file)"
                                            class="text-xs font-bold text-[#0A3161] hover:text-[#B31942] hover:underline cursor-pointer inline-flex items-center space-x-1"
                                            title="View file"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>View</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Empty Files State -->
                            <div
                                v-if="filteredCurrentFolderFiles.length === 0"
                                class="col-span-full bg-white rounded-2xl border border-dashed border-[#0A3161]/25 p-8 text-center space-y-3"
                            >
                                <div class="w-12 h-12 mx-auto rounded-full bg-[#EAF1F8] text-[#0A3161] flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z"></path>
                                    </svg>
                                </div>
                                <p class="text-sm font-bold text-[#0A3161]">
                                    {{ fileSearchQuery ? `No files matching "${fileSearchQuery}" in folder "${activeFolder.name}"` : `No files found in folder "${activeFolder.name}"` }}
                                </p>
                                <p class="text-xs text-[#0A3161]/70 max-w-sm mx-auto">
                                    {{ fileSearchQuery ? 'Try searching for a different file name, subfolder, or extension.' : 'Click "Upload file" to add documents to this folder.' }}
                                </p>
                                <button
                                    v-if="fileSearchQuery"
                                    @click="fileSearchQuery = ''"
                                    class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-all active:scale-95 cursor-pointer"
                                >
                                    <span>Clear file search</span>
                                </button>
                            </div>
                        </div>

                        <!-- Files Pagination Controls (When files exist) -->
                        <div
                            v-if="filteredCurrentFolderFiles.length > 0"
                            class="flex flex-col sm:flex-row items-center justify-between gap-3 bg-white p-3.5 sm:p-4 rounded-2xl border border-gray-200/90 shadow-2xs mt-4"
                        >
                            <div class="text-xs font-semibold text-[#0A3161]/80">
                                Showing <span class="font-bold text-[#0A3161]">{{ startFileIndex }}</span> to <span class="font-bold text-[#0A3161]">{{ endFileIndex }}</span> of <span class="font-bold text-[#B31942]">{{ totalFilesCount }}</span> files
                            </div>

                            <div class="flex items-center space-x-1.5 flex-wrap justify-center">
                                <button
                                    type="button"
                                    :disabled="filesCurrentPage === 1"
                                    @click="loadFolderFiles(filesCurrentPage - 1)"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center space-x-1"
                                    :class="filesCurrentPage === 1 ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200 cursor-pointer shadow-2xs'"
                                >
                                    <span>‹ Previous</span>
                                </button>

                                <template v-for="page in visibleFilePages" :key="page">
                                    <span v-if="page === '...'" class="px-2 text-xs text-gray-400 font-bold select-none">...</span>
                                    <button
                                        v-else
                                        type="button"
                                        @click="loadFolderFiles(page)"
                                        class="w-8 h-8 rounded-xl text-xs font-bold transition-all cursor-pointer flex items-center justify-center shadow-2xs"
                                        :class="filesCurrentPage === page ? 'bg-[#0A3161] text-white shadow-xs' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200'"
                                    >
                                        {{ page }}
                                    </button>
                                </template>

                                <button
                                    type="button"
                                    :disabled="filesCurrentPage === totalFilePages"
                                    @click="loadFolderFiles(filesCurrentPage + 1)"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center space-x-1"
                                    :class="filesCurrentPage === totalFilePages ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-[#0A3161] hover:bg-[#EAF1F8] border border-gray-200 cursor-pointer shadow-2xs'"
                                >
                                    <span>Next ›</span>
                                </button>
                            </div>

                            <div class="flex items-center space-x-2 text-xs font-semibold text-[#0A3161]/80">
                                <span>Per page:</span>
                                <select
                                    v-model="filesPerPage"
                                    @change="loadFolderFiles(1)"
                                    class="bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1 text-xs font-bold text-[#0A3161] focus:ring-1 focus:ring-[#0A3161] outline-none cursor-pointer"
                                >
                                    <option :value="8">8</option>
                                    <option :value="20">20</option>
                                    <option :value="50">50</option>
                                    <option :value="100">100</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: To-Do List Panel (Sticky & Scroll-Managed) -->
                <div class="xl:col-span-1 xl:sticky xl:top-6 self-start">
                    <div class="bg-[#EAF1F8] border border-[#0A3161]/20 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col max-h-[calc(100vh-6rem)]">
                        <!-- Panel Header: Title + Add Task Button -->
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-xl font-bold tracking-tight text-[#0A3161]">To-Do List</h3>
                            <button
                                @click="openAddTaskModal"
                                class="inline-flex items-center space-x-1 justify-center bg-[#0A3161] hover:bg-[#07244a] text-white font-bold text-xs px-3.5 py-1.5 rounded-xl shadow-xs transition-all active:scale-95 cursor-pointer"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                                </svg>
                                <span>Add Task</span>
                            </button>
                        </div>

                        <!-- Status Filter Tabs: All, Pending, In-Progress, Completed (Grid layout, NO wrapping) -->
                        <div class="grid grid-cols-4 gap-1.5 mb-4 bg-white p-1 rounded-xl border border-[#0A3161]/15 shadow-2xs">
                            <button
                                v-for="tab in [
                                    { id: 'all', label: 'All', count: folderTaskCounts.total },
                                    { id: 'pending', label: 'Pending', count: folderTaskCounts.pending },
                                    { id: 'in_progress', label: 'In-Progress', count: folderTaskCounts.in_progress },
                                    { id: 'completed', label: 'Completed', count: folderTaskCounts.completed }
                                ]"
                                :key="tab.id"
                                @click="setFolderTaskTab(tab.id)"
                                :class="[
                                    'py-1.5 px-1 rounded-lg text-xs font-extrabold transition-all flex items-center justify-center space-x-1 cursor-pointer whitespace-nowrap min-w-0',
                                    folderTaskTab === tab.id
                                        ? 'bg-[#0A3161] text-white shadow-xs'
                                        : 'text-[#0A3161] hover:text-[#B31942] hover:bg-[#EAF1F8]/60'
                                ]"
                                :title="`Filter by ${tab.label}`"
                            >
                                <span class="whitespace-nowrap">{{ tab.label }}</span>
                                <span
                                    :class="[
                                        'text-[10px] sm:text-[11px] px-1.5 py-0.2 rounded-full font-extrabold shrink-0 ml-0.5',
                                        folderTaskTab === tab.id
                                            ? 'bg-white/20 text-white'
                                            : 'bg-gray-100 text-[#0A3161]'
                                    ]"
                                >
                                    {{ tab.count }}
                                </span>
                            </button>
                        </div>

                        <!-- Task Items Container with Controlled Scroll -->
                        <div class="space-y-3 flex-1 overflow-y-auto pr-1.5 custom-scrollbar min-h-[220px] max-h-[calc(100vh-280px)]">
                            <div
                                v-for="(task, index) in filteredFolderTasks"
                                :key="task.id || index"
                                class="bg-white rounded-xl p-3.5 flex items-center justify-between text-sm font-medium text-[#0A3161] shadow-2xs transition-all border border-gray-200/70 group hover:border-[#0A3161]/40"
                                :class="updatingTaskIds.has(task.id) ? 'opacity-75' : ''"
                            >
                                <div class="flex items-center space-x-3 min-w-0 flex-1 mr-2">
                                    <!-- Checkbox with Active Spinner while API call is running -->
                                    <div
                                        v-if="updatingTaskIds.has(task.id)"
                                        class="w-5 h-5 flex items-center justify-center shrink-0"
                                        title="Updating task..."
                                    >
                                        <svg class="w-4 h-4 animate-spin text-[#0A3161]" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                        </svg>
                                    </div>
                                    <input
                                        v-else
                                        type="checkbox"
                                        :disabled="updatingTaskIds.has(task.id)"
                                        :checked="getTaskStatus(task) === 'completed'"
                                        @change="toggleTask(task)"
                                        class="w-5 h-5 text-[#0A3161] rounded-md focus:ring-[#0A3161] cursor-pointer shrink-0"
                                    >
                                    <div class="min-w-0 flex-1 flex items-center space-x-2">
                                        <div class="min-w-0">
                                            <div :class="[getTaskStatus(task) === 'completed' ? 'line-through text-[#0A3161]/40' : 'text-[#0A3161]', 'truncate text-sm sm:text-base font-bold']">
                                                {{ task.title }}
                                            </div>
                                            <p v-if="task.due_date" class="mt-1 text-[11px] font-semibold text-[#B31942]">
                                                Due {{ task.due_date }}
                                            </p>
                                            <TodoAttachmentsManager :todo="task" @updated="updateTodoAttachments" />
                                        </div>
                                        <!-- Mini updating badge -->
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
                                </div>

                                <div class="flex items-center space-x-2 shrink-0">
                                    <!-- Compact Space-Saving Status Dropdown with Loader -->
                                    <div class="relative shrink-0">
                                        <select
                                            :disabled="updatingTaskIds.has(task.id)"
                                            :value="getTaskStatus(task)"
                                            @change="onTaskStatusChange(task, $event.target.value)"
                                            class="appearance-none text-xs font-extrabold py-1 pl-2.5 pr-6 rounded-lg border transition-all shadow-2xs focus:outline-none focus:ring-1 focus:ring-[#0A3161]"
                                            :class="updatingTaskIds.has(task.id) ? 'opacity-75 cursor-wait bg-[#EAF1F8] text-[#0A3161]' : (getTaskStatusSelectClass(task) + ' cursor-pointer')"
                                            title="Change task status"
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
                                    <button
                                        :disabled="updatingTaskIds.has(task.id)"
                                        @click="deleteTask(task, index)"
                                        class="opacity-0 group-hover:opacity-100 text-[#B31942] hover:bg-[#FDF0F3] p-1.5 rounded-lg transition-all cursor-pointer shrink-0 disabled:opacity-30 disabled:cursor-not-allowed"
                                        title="Delete task"
                                    >
                                        <svg class="w-4 h-4 text-[#B31942]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Empty State: Red Icon and Larger Text -->
                            <div v-if="filteredFolderTasks.length === 0" class="text-center py-10 bg-white/90 rounded-2xl border-2 border-dashed border-[#B31942]/25 p-6 flex flex-col items-center justify-center space-y-3">
                                <div class="w-14 h-14 rounded-2xl bg-[#FDF0F3] border border-[#B31942]/30 text-[#B31942] flex items-center justify-center shadow-xs">
                                    <svg class="w-7 h-7 text-[#B31942]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm sm:text-base font-extrabold text-[#0A3161]">
                                        No {{ folderTaskTab === 'all' ? '' : folderTaskTab }} tasks found for this user
                                    </p>
                                    <p class="text-xs font-semibold text-gray-500 mt-1">
                                        Click <span class="font-bold text-[#B31942]">"+ Add Task"</span> to create one.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Scroll & Count Footer for Folders To-Do Panel -->
                        <div v-if="tasksPagination.total > 0" class="mt-3 pt-2 text-[11px] text-[#0A3161]/70 font-semibold border-t border-[#0A3161]/15 flex items-center justify-between shrink-0">
                            <span>Showing {{ tasksPagination.from }}-{{ tasksPagination.to }} of {{ tasksPagination.total }} tasks</span>
                            <div class="flex items-center gap-2">
                                <button type="button" :disabled="tasksPagination.current_page <= 1" @click="loadTasks(tasksPagination.current_page - 1)" class="px-2 py-1 rounded border disabled:opacity-40">Previous</button>
                                <span>{{ tasksPagination.current_page }} / {{ tasksPagination.last_page }}</span>
                                <button type="button" :disabled="tasksPagination.current_page >= tasksPagination.last_page" @click="loadTasks(tasksPagination.current_page + 1)" class="px-2 py-1 rounded border disabled:opacity-40">Next</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 1: CREATE FOLDER MODAL -->
        <!-- ========================================== -->
        <div
            v-if="showCreateFolderModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-[#0A3161]">Create New Folder</h3>
                    <button @click="showCreateFolderModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                        ✕
                    </button>
                </div>
                <form @submit.prevent="createFolderSubmit" novalidate>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Folder Name *</label>
                    <input
                        v-model="newFolderName"
                        type="text"
                        maxlength="30"
                        @input="validateCreateFolderName"
                        placeholder="Enter folder name"
                        :class="[
                            'w-full px-3.5 py-2.5 text-sm rounded-xl text-gray-900 focus:outline-none focus:ring-2 transition-all',
                            createFolderError
                                ? 'border-2 border-[#B31942] bg-[#FDF0F3]/40 focus:ring-[#B31942]/30 focus:border-[#B31942] mb-1.5'
                                : 'bg-gray-50 border border-gray-200 focus:ring-[#0A3161]/40 focus:border-[#0A3161] mb-5'
                        ]"
                        autofocus
                    >
                    <p v-if="createFolderError" class="text-xs font-bold text-[#B31942] mb-4 flex items-center space-x-1">
                        <span>{{ createFolderError }}</span>
                    </p>
                    <div class="flex justify-end space-x-2.5">
                        <button
                            type="button"
                            @click="showCreateFolderModal = false"
                            class="px-4 py-2 rounded-xl text-sm font-semibold text-gray-600 hover:bg-gray-100 transition-colors cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isCreatingFolder"
                            class="px-4 py-2 rounded-xl text-sm font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-colors cursor-pointer flex items-center space-x-2 disabled:opacity-70 disabled:cursor-not-allowed"
                        >
                            <svg v-if="isCreatingFolder" class="animate-spin -ml-1 mr-1.5 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ isCreatingFolder ? 'Creating...' : 'Create Folder' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 2: EDIT FOLDER MODAL -->
        <!-- ========================================== -->
        <div
            v-if="showEditFolderModal && folderToEdit"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-[#0A3161]">Edit Folder</h3>
                    <button @click="showEditFolderModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                        ✕
                    </button>
                </div>
                <form @submit.prevent="saveEditFolderSubmit" novalidate>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Folder Name *</label>
                    <input
                        v-model="editFolderName"
                        type="text"
                        maxlength="30"
                        @input="validateEditFolderName"
                        :class="[
                            'w-full px-3.5 py-2.5 text-sm rounded-xl text-gray-900 focus:outline-none focus:ring-2 transition-all',
                            editFolderError
                                ? 'border-2 border-[#B31942] bg-[#FDF0F3]/40 focus:ring-[#B31942]/30 focus:border-[#B31942] mb-1.5'
                                : 'bg-gray-50 border border-gray-200 focus:ring-[#0A3161]/40 focus:border-[#0A3161] mb-5'
                        ]"
                        autofocus
                    >
                    <p v-if="editFolderError" class="text-xs font-bold text-[#B31942] mb-4 flex items-center space-x-1">
                        <span>{{ editFolderError }}</span>
                    </p>
                    <div class="flex justify-end space-x-2.5">
                        <button
                            type="button"
                            @click="showEditFolderModal = false"
                            class="px-4 py-2 rounded-xl text-sm font-semibold text-gray-600 hover:bg-gray-100 transition-colors cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isSavingEditFolder"
                            class="px-4 py-2 rounded-xl text-sm font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-colors cursor-pointer flex items-center space-x-2 disabled:opacity-70 disabled:cursor-not-allowed"
                        >
                            <svg v-if="isSavingEditFolder" class="animate-spin -ml-1 mr-1.5 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ isSavingEditFolder ? 'Saving...' : 'Save Changes' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 3: DELETE FOLDER CONFIRMATION MODAL -->
        <!-- ========================================== -->
        <div
            v-if="showDeleteFolderModal && folderToDelete"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4 animate-in fade-in duration-200"
        >
            <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl border border-gray-100 text-center">
                <!-- Red Trash Danger Icon -->
                <div class="w-14 h-14 rounded-full bg-[#FDF0F3] text-[#B31942] flex items-center justify-center mx-auto mb-4 border border-[#B31942]/20 shadow-xs">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                </div>

                <h3 class="text-xl font-extrabold text-[#B31942] mb-2">Delete Folder Confirmation</h3>
                <p class="text-xs sm:text-sm text-[#0A3161] mb-6 leading-relaxed">
                    Are you sure you want to delete folder <span class="font-bold underline decoration-[#B31942]">"{{ folderToDelete.name }}"</span>?
                    <br><br>
                    <span class="text-[#B31942] font-bold">Warning:</span> If you delete this folder, all sub-folders if available and all files stored inside will be permanently deleted.
                </p>

                <div class="flex items-center justify-center space-x-3">
                    <button
                        type="button"
                        @click="showDeleteFolderModal = false"
                        class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border border-[#0A3161]/25 text-[#0A3161] hover:bg-[#EAF1F8] transition-colors cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="confirmDeleteFolderSubmit"
                        :disabled="isDeletingFolder"
                        class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#B31942] hover:bg-[#941334] text-white shadow-xs transition-colors cursor-pointer flex items-center space-x-2 disabled:opacity-70 disabled:cursor-not-allowed"
                    >
                        <svg v-if="isDeletingFolder" class="animate-spin -ml-1 mr-1.5 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ isDeletingFolder ? 'Deleting...' : 'Delete Folder' }}</span>
                    </button>
                </div>
            </div>
        </div>
        <!-- ========================================== -->
        <!-- MODAL 4: FILE OPTIONS POPUP (Image 2 style: Edit, Notes, Delete) -->
        <!-- ========================================== -->
        <div
            v-if="showFileOptionsModal && activeFileForOptions"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
            @click.self="showFileOptionsModal = false"
        >
            <div class="bg-white rounded-2xl max-w-sm w-full shadow-2xl border border-gray-100 overflow-hidden animate-in zoom-in-95 duration-150">
                <!-- Header -->
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100">
                    <h3 class="text-sm font-bold text-gray-800">Options</h3>
                    <button @click="showFileOptionsModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                        ✕
                    </button>
                </div>

                <!-- Action List (Image 2 style) -->
                <div class="divide-y divide-gray-100">
                    <!-- Option 1: Edit (Opens File Details) -->
                    <button
                        @click="triggerFileEdit"
                        class="w-full px-5 py-3.5 text-left text-sm font-semibold text-gray-800 hover:bg-gray-50 flex items-center space-x-3 transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                        </svg>
                        <span>Edit</span>
                    </button>

                    <!-- Option 2: Notes (Opens Admin Note Modal) -->
                    <button
                        @click="triggerFileNotes"
                        class="w-full px-5 py-3.5 text-left text-sm font-semibold text-gray-800 hover:bg-gray-50 flex items-center space-x-3 transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span>Notes</span>
                    </button>

                    <!-- Option 3: Delete (Negative => Red) -->
                    <button
                        @click="triggerFileDelete"
                        class="w-full px-5 py-3.5 text-left text-sm font-semibold text-[#B31942] hover:bg-rose-50 flex items-center space-x-3 transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4 text-[#B31942]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                        <span>Delete</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 5: FILE DETAILS MODAL (Image 3 style: Edit file details & View in new tab) -->
        <!-- ========================================== -->
        <div
            v-if="showFileDetailsModal && editingFile"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 animate-in fade-in duration-200"
            @click.self="showFileDetailsModal = false"
        >
            <div class="bg-white rounded-[28px] max-w-sm sm:max-w-md w-full p-6 sm:p-7 shadow-2xl border border-gray-200/80 max-h-[94vh] overflow-y-auto">
                <!-- Header -->
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-xl font-bold tracking-tight text-gray-900">File Details</h3>
                    <button @click="showFileDetailsModal = false" class="text-gray-600 hover:text-gray-900 text-lg cursor-pointer p-1">
                        ✕
                    </button>
                </div>

                <form @submit.prevent="saveFileDetailsSubmit" novalidate class="space-y-3.5">
                    <!-- 1. File Name Input with floating notched label -->
                    <div class="relative bg-white border border-slate-700/80 rounded-xl px-4 pt-3 pb-2.5">
                        <label class="absolute -top-2.5 left-3.5 bg-white px-1.5 text-xs text-gray-500 font-medium select-none">
                            File Name
                        </label>
                        <input
                            v-model="editingFile.name"
                            type="text"
                            maxlength="100"
                            @input="fileDetailsNameError = getNameValidationError(editingFile.name, 'File', 100)"
                            class="w-full bg-transparent text-base text-gray-900 font-normal focus:outline-none"
                            placeholder="Enter file name"
                        >
                        <p v-if="fileDetailsNameError" class="mt-1 text-xs font-semibold text-[#B31942]">{{ fileDetailsNameError }}</p>
                    </div>

                    <!-- 2. Start Date -->
                    <div class="relative bg-white border border-slate-700/80 rounded-xl px-4 py-3">
                        <input
                            v-model="editingFile.startDate"
                            type="text"
                            placeholder="Select start date"
                            onfocus="(this.type='date')"
                            onblur="if(!this.value) this.type='text'"
                            class="w-full bg-transparent text-sm text-gray-900 placeholder-gray-800 font-normal focus:outline-none cursor-pointer"
                        >
                    </div>

                    <!-- 3. End Date -->
                    <div class="relative bg-white border border-slate-700/80 rounded-xl px-4 py-3">
                        <input
                            v-model="editingFile.endDate"
                            type="text"
                            placeholder="Select end date"
                            onfocus="(this.type='date')"
                            onblur="if(!this.value) this.type='text'"
                            class="w-full bg-transparent text-sm text-gray-900 placeholder-gray-800 font-normal focus:outline-none cursor-pointer"
                        >
                    </div>

                    <!-- 4. Cancellation Date -->
                    <div class="relative bg-white border border-slate-700/80 rounded-xl px-4 py-3">
                        <input
                            v-model="editingFile.cancellationDate"
                            type="text"
                            placeholder="Select cancellation date"
                            onfocus="(this.type='date')"
                            onblur="if(!this.value) this.type='text'"
                            class="w-full bg-transparent text-sm text-gray-900 placeholder-gray-800 font-normal focus:outline-none cursor-pointer"
                        >
                    </div>

                    <!-- 5. Upload Date (Label on left, formatted date on right) -->
                    <div class="bg-white border border-slate-700/80 rounded-xl px-4 py-3 flex items-center justify-between text-sm text-gray-900">
                        <span class="font-normal text-gray-800">Upload Date</span>
                        <span class="font-normal text-gray-800">{{ formatDisplayDate(editingFile.uploadedAt) }}</span>
                    </div>

                    <!-- 6. File Type (Label on left, capitalized type on right) -->
                    <div class="bg-white border border-slate-700/80 rounded-xl px-4 py-3 flex items-center justify-between text-sm text-gray-900">
                        <span class="font-normal text-gray-800">File Type</span>
                        <span class="font-normal text-gray-800">{{ formatDisplayType(editingFile.type) }}</span>
                    </div>

                    <!-- 7. Uploaded by (Label on left, name on right) -->
                    <div class="bg-white border border-slate-700/80 rounded-xl px-4 py-3 flex items-center justify-between text-sm text-gray-900">
                        <span class="font-normal text-gray-800">Uploaded by</span>
                        <span class="font-normal text-gray-800 truncate max-w-[200px] text-right">{{ editingFile.uploadedBy || currentUser.name }}</span>
                    </div>

                    <!-- 8. Action Buttons: View and Save -->
                    <div class="grid grid-cols-2 gap-4 pt-3">
                        <button
                            type="button"
                            @click="viewFileInNewTab(editingFile)"
                            class="w-full py-3 rounded-xl text-base font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-colors cursor-pointer text-center"
                        >
                            View
                        </button>
                        <button
                            type="submit"
                            :disabled="isSavingFileDetails"
                            class="w-full py-3 rounded-xl text-base font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-colors cursor-pointer text-center flex items-center justify-center space-x-2 disabled:opacity-70 disabled:cursor-not-allowed"
                        >
                            <svg v-if="isSavingFileDetails" class="animate-spin -ml-1 mr-1.5 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ isSavingFileDetails ? 'Saving...' : 'Save' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 6: ADMIN NOTE MODAL (Image 4 style) -->
        <!-- ========================================== -->
        <div
            v-if="showAdminNoteModal && activeFileForNote"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
            @click.self="showAdminNoteModal = false"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                <div class="text-center mb-4">
                    <h3 class="text-lg font-bold text-[#0A3161]">Admin Note</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Attach a note to notify {{ currentUser.name }}</p>
                </div>

                <form @submit.prevent="saveAdminNoteSubmit" novalidate class="space-y-4">
                    <!-- Textarea with character counter (0/160) -->
                    <div class="relative">
                        <textarea
                            v-model="adminNoteText"
                            maxlength="160"
                            rows="4"
                            placeholder="Enter note for user"
                            class="w-full px-3.5 py-3 text-sm bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161] resize-none"
                            autofocus
                        ></textarea>
                        <div class="text-right text-[11px] text-gray-400 mt-1">
                            {{ adminNoteText.length }}/160
                        </div>
                    </div>

                    <!-- Notify User Toggle -->
                    <!-- <label class="flex items-center space-x-2 text-xs text-gray-700 cursor-pointer">
                        <input
                            type="checkbox"
                            v-model="notifyUserWithNote"
                            class="w-4 h-4 text-[#0A3161] rounded-sm focus:ring-[#0A3161]"
                        >
                        <span>Send notification alert to user</span>
                    </label> -->

                    <!-- Buttons: Cancel & Save (Image 4 style, Positive => Blue) -->
                    <div class="grid grid-cols-2 gap-3 pt-2">
                        <button
                            type="button"
                            @click="showAdminNoteModal = false"
                            class="w-full py-2.5 rounded-xl text-sm font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isSavingNote"
                            class="w-full py-2.5 rounded-xl text-sm font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-colors cursor-pointer flex items-center justify-center space-x-2 disabled:opacity-70 disabled:cursor-not-allowed"
                        >
                            <svg v-if="isSavingNote" class="animate-spin -ml-1 mr-1.5 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ isSavingNote ? 'Saving...' : 'Save' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 6.5: CREATE SUBFOLDER MODAL (No file name needed) -->
        <!-- ========================================== -->
        <div
            v-if="showCreateSubFolderModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
            @click.self="showCreateSubFolderModal = false"
        >
            <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl border border-gray-100">
                <div class="flex items-center justify-between pb-3.5 mb-4 border-b border-gray-100">
                    <div>
                        <h3 class="text-xl font-bold tracking-tight text-[#B31942]">Create New Subfolder</h3>
                        <p class="text-xs font-semibold text-[#0A3161]/70 mt-0.5">
                            In Folder: <span class="text-[#0A3161] font-bold">{{ activeFolder?.name || 'Folder' }}</span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showCreateSubFolderModal = false"
                        class="w-8 h-8 rounded-full bg-gray-100 hover:bg-[#FDF0F3] text-gray-400 hover:text-[#B31942] flex items-center justify-center text-sm transition-colors cursor-pointer"
                        title="Close"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="createSubFolderSubmit" novalidate class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Subfolder Name *</label>
                        <input
                            v-model="newSubFolderNameInput"
                            type="text"
                            maxlength="30"
                            @input="validateCreateSubFolderName"
                            placeholder="Enter subfolder name (e.g. Mold Boxes)"
                            :class="[
                                'w-full px-3.5 py-2.5 text-sm rounded-xl text-[#0A3161] placeholder-gray-400 focus:outline-none focus:ring-2 transition-all',
                                subFolderError
                                    ? 'border-2 border-[#B31942] bg-[#FDF0F3]/40 focus:ring-[#B31942]/30 focus:border-[#B31942]'
                                    : 'bg-gray-50 border border-gray-200 focus:ring-[#0A3161]/40 focus:border-[#0A3161]'
                            ]"
                            autofocus
                        >
                        <p v-if="subFolderError" class="text-xs font-bold text-[#B31942] mt-1.5 flex items-center space-x-1">
                            <span>{{ subFolderError }}</span>
                        </p>
                    </div>

                    <p class="text-xs text-[#0A3161]/70 leading-relaxed bg-[#EAF1F8]/50 p-3 rounded-xl border border-[#0A3161]/15">
                        📁 Subfolder will be created immediately inside <strong>"{{ activeFolder?.name }}"</strong>. You can upload files into it anytime.
                    </p>

                    <div class="grid grid-cols-2 gap-3 pt-2">
                        <button
                            type="button"
                            @click="showCreateSubFolderModal = false"
                            class="w-full py-2.5 rounded-xl text-sm font-bold border border-[#B31942]/30 text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isCreatingSubFolder"
                            class="w-full py-2.5 rounded-xl text-sm font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-colors cursor-pointer flex items-center justify-center space-x-2 disabled:opacity-70 disabled:cursor-not-allowed"
                        >
                            <svg v-if="isCreatingSubFolder" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ isCreatingSubFolder ? 'Creating...' : 'Create Subfolder' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 7: ADD FILE MODAL (Image 5 style: folder > subfolder > file sequence) -->
        <!-- ========================================== -->
        <div
            v-if="showAddFileModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
            @click.self="showAddFileModal = false"
        >
            <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-gray-100 max-h-[92vh] overflow-y-auto">
                <!-- Modal Header -->
                <div class="flex items-center justify-between pb-3.5 mb-4 border-b border-gray-100">
                    <div>
                        <h3 class="text-xl font-bold tracking-tight text-[#B31942]">Add File</h3>
                        <p class="text-xs font-semibold text-[#0A3161]/70 mt-0.5">
                            Folder: <span class="text-[#0A3161] font-bold">{{ activeFolder?.name || 'Folder' }}</span>
                            <span class="mx-1.5">•</span>
                            User: <span class="text-[#0A3161] font-bold">{{ currentUser.name }}</span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showAddFileModal = false"
                        class="w-8 h-8 rounded-full bg-gray-100 hover:bg-[#FDF0F3] text-gray-400 hover:text-[#B31942] flex items-center justify-center text-sm transition-colors cursor-pointer"
                        title="Close"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="saveNewFileSubmit" novalidate class="space-y-4">
                    <!-- Target Folder & Subfolder Selectors -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Target Folder -->
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Target Folder</label>
                            <div class="px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-[#0A3161] flex items-center space-x-2">
                                <svg class="w-4 h-4 text-[#0A3161] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                </svg>
                                <span class="truncate">{{ activeFolder?.name || 'Folder' }}</span>
                            </div>
                        </div>

                        <!-- Subfolder (Optional) Dropdown with current user's subfolders -->
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Subfolder (Optional)</label>
                            <select
                                v-model="newFileSubFolder"
                                class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                            >
                                <option value="">Root (No Subfolder)</option>
                                <option v-for="sf in availableSubFolders" :key="sf" :value="sf">{{ sf }}</option>
                                <option value="__new__">+ Create New Subfolder...</option>
                            </select>
                        </div>
                    </div>

                    <!-- Custom Subfolder Input (When '+ Create New Subfolder...' is selected) -->
                    <div v-if="newFileSubFolder === '__new__'" class="bg-[#EAF1F8]/60 p-3.5 rounded-xl border border-[#0A3161]/20 animate-in fade-in duration-150">
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">
                            New Subfolder Name <span class="text-[#B31942]">*</span>
                        </label>
                        <input
                            v-model="customSubFolderName"
                            type="text"
                            maxlength="30"
                            @input="fileFormErrors.subFolder = getNameValidationError(customSubFolderName, 'Subfolder', 30)"
                            placeholder="Enter subfolder name (e.g. Mold Boxes)"
                            :class="[
                                'w-full px-3.5 py-2 text-xs rounded-xl text-[#0A3161] focus:outline-none focus:ring-2 transition-all',
                                fileFormErrors.subFolder
                                    ? 'border-2 border-[#B31942] bg-[#FDF0F3]/40 focus:ring-[#B31942]/30 focus:border-[#B31942]'
                                    : 'bg-white border border-[#0A3161]/30 focus:ring-[#0A3161]/40 focus:border-[#0A3161]'
                            ]"
                        />
                        <p v-if="fileFormErrors.subFolder" class="text-xs font-bold text-[#B31942] mt-1">
                            {{ fileFormErrors.subFolder }}
                        </p>
                    </div>

                    <!-- File Name Input -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-[#0A3161]">
                                File Name <span v-if="selectedUploadFiles.length <= 1" class="text-[#B31942]">*</span>
                            </label>
                            <span v-if="selectedUploadFiles.length > 1" class="text-[10px] text-[#0A3161]/70 font-semibold">Original names will be kept</span>
                            <span v-else-if="selectedUploadFiles.length === 1" class="text-[10px] text-[#0A3161]/70 font-semibold">Auto-filled from file</span>
                        </div>
                        <input
                            v-model="newFileName"
                            type="text"
                            maxlength="100"
                            @input="fileFormErrors.name = getNameValidationError(newFileName, 'File', 100)"
                            placeholder="Enter file name"
                            :disabled="selectedUploadFiles.length > 1"
                            :class="[
                                'w-full px-3.5 py-2.5 text-sm rounded-xl text-[#0A3161] focus:outline-none focus:ring-2 transition-all',
                                fileFormErrors.name
                                    ? 'border-2 border-[#B31942] bg-[#FDF0F3]/40 focus:ring-[#B31942]/30 focus:border-[#B31942]'
                                    : 'bg-gray-50 border border-gray-200 focus:ring-[#0A3161]/40 focus:border-[#0A3161]'
                            ]"
                        >
                        <p v-if="fileFormErrors.name" class="text-xs font-bold text-[#B31942] mt-1.5 flex items-center space-x-1">
                            <span>{{ fileFormErrors.name }}</span>
                        </p>
                    </div>

                    <!-- Select File Section with Specific File / Image / Video Upload Buttons -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-[#0A3161]">
                                Select Files <span class="text-xs font-normal text-gray-500">(up to 10 files, images, and videos each; 50 MB max per file)</span>
                            </label>
                            <span v-if="selectedUploadFiles.length" class="text-[11px] font-bold text-[#0A3161]">
                                {{ selectedUploadFiles.length }} selected
                            </span>
                        </div>

                        <!-- Dropzone Box -->
                        <div
                            :class="[
                                'border-2 border-dashed rounded-2xl p-5 transition-all text-center',
                                fileFormErrors.file
                                    ? 'border-[#B31942] bg-[#FDF0F3]/30'
                                    : 'border-[#0A3161]/25 bg-[#EAF1F8]'
                            ]"
                        >
                            <!-- Case A: File Selected -->
                            <div v-if="selectedUploadFile" class="flex flex-col items-center justify-center space-y-3 py-1">
                                <div class="flex items-center space-x-3 px-4 py-2.5 bg-white rounded-xl border border-[#0A3161]/20 shadow-xs max-w-full">
                                    <div class="w-10 h-10 rounded-xl bg-[#0A3161] text-white flex items-center justify-center shrink-0 shadow-xs">
                                        <!-- Photo Icon -->
                                        <svg v-if="selectedFileType === 'photo'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                        <!-- Video Icon -->
                                        <svg v-else-if="selectedFileType === 'video'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                        </svg>
                                        <!-- Doc / File Icon -->
                                        <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                    </div>
                                    <div class="text-left min-w-0 pr-2">
                                        <p class="text-xs font-bold text-[#0A3161] truncate">{{ selectedUploadFile.name }}<span v-if="selectedUploadFiles.length > 1"> + {{ selectedUploadFiles.length - 1 }} more</span></p>
                                        <p class="text-[11px] text-gray-500">{{ formatFileSize(selectedUploadFile.size) }} • {{ selectedFileType?.toUpperCase() }}</p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="clearSelectedFile"
                                        class="text-xs font-bold text-[#B31942] hover:bg-[#FDF0F3] px-2 py-1 rounded-lg transition-colors cursor-pointer shrink-0"
                                        title="Change file"
                                    >
                                        ✕ Change
                                    </button>
                                </div>
                                <p class="text-[11px] text-[#0A3161]/70 font-medium">Click "Change" to choose a different file or type</p>
                            </div>

                            <!-- Case B: No File Selected Yet - Show 3 distinct type buttons! -->
                            <div class="py-2">
                                <p class="text-xs font-bold text-[#0A3161] mb-3">Add files by type (you can use more than one type):</p>
                                <div class="grid grid-cols-3 gap-3 max-w-sm mx-auto">
                                    <!-- 1. Document / File Button -->
                                    <button
                                        type="button"
                                        @click="triggerUploadType('file')"
                                        class="flex flex-col items-center justify-center p-3 rounded-2xl bg-white hover:bg-[#EAF1F8] border border-gray-200 hover:border-[#0A3161] shadow-2xs hover:shadow-xs transition-all cursor-pointer group/btn"
                                        title="Upload documents and engineering design files"
                                    >
                                        <div class="w-11 h-11 rounded-xl bg-[#0A3161] text-white flex items-center justify-center shadow-xs group-hover/btn:scale-105 transition-transform">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                        </div>
                                        <span class="text-xs font-bold text-[#0A3161] mt-2">File</span>
                                        <span class="text-[10px] text-gray-400 font-medium">Docs, CAD, 3D, AI, PSD</span>
                                    </button>

                                    <!-- 2. Image / Photo Button -->
                                    <button
                                        type="button"
                                        @click="triggerUploadType('image')"
                                        class="flex flex-col items-center justify-center p-3 rounded-2xl bg-white hover:bg-[#EAF1F8] border border-gray-200 hover:border-[#0A3161] shadow-2xs hover:shadow-xs transition-all cursor-pointer group/btn"
                                        title="Upload Photos or Images"
                                    >
                                        <div class="w-11 h-11 rounded-xl bg-[#0A3161] text-white flex items-center justify-center shadow-xs group-hover/btn:scale-105 transition-transform">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            </svg>
                                        </div>
                                        <span class="text-xs font-bold text-[#0A3161] mt-2">Image</span>
                                        <span class="text-[10px] text-gray-400 font-medium">PNG, JPG, SVG, GIF</span>
                                    </button>

                                    <!-- 3. Video Button -->
                                    <button
                                        type="button"
                                        @click="triggerUploadType('video')"
                                        class="flex flex-col items-center justify-center p-3 rounded-2xl bg-white hover:bg-[#EAF1F8] border border-gray-200 hover:border-[#0A3161] shadow-2xs hover:shadow-xs transition-all cursor-pointer group/btn"
                                        title="Upload Video files"
                                    >
                                        <div class="w-11 h-11 rounded-xl bg-[#0A3161] text-white flex items-center justify-center shadow-xs group-hover/btn:scale-105 transition-transform">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                            </svg>
                                        </div>
                                        <span class="text-xs font-bold text-[#0A3161] mt-2">Video</span>
                                        <span class="text-[10px] text-gray-400 font-medium">Up to 10 videos</span>
                                    </button>
                                </div>
                                <p class="text-[11px] text-gray-400 mt-2.5">Click any icon above to select that specific file type</p>
                            </div>
                        </div>

                        <!-- Error message for file selection -->
                        <p v-if="fileFormErrors.file" class="text-xs font-bold text-[#B31942] mt-1.5 flex items-center space-x-1">
                            <span>{{ fileFormErrors.file }}</span>
                        </p>

                        <!-- 3 Hidden Inputs for strict file type filtering -->
                        <input
                            ref="modalDocInputRef"
                            type="file"
                            multiple
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.rtf,.ppt,.pptx,.odt,.ods,.odp,.pages,.numbers,.keynote,.zip,.rar,.7z,.tar,.gz,.json,.xml,.yaml,.yml,.sql,.md,.ai,.psd,.psb,.eps,.indd,.sketch,.fig,.eml,.msg,.vcf,.ics,.mp3,.wav,.flac,.aac,.wma,.m4a,.dwg,.dxf,.dwt,.dws,.step,.stp,.iges,.igs,.stl,.obj,.3mf,.3ds,.fbx,.dae,.glb,.gltf,.sldprt,.sldasm,.slddrw,.slddrt,.sldblk,.sldlfp,.sldmat,.ipt,.iam,.idw,.ipn,.f3d,.f3z,.prt,.asm,.drw,.x_t,.x_b,.sat,.sab,.3dm,.skp,.jt,.3dxml,.bip,.ksp,.ifc,.rvt,.rfa,.nwd,.nwc,.stepz,.stpz,.catpart,.catproduct,.catdrawing,.par,.asmx,.dft,.u3d,.wrl"
                            @change="e => onSpecificFileSelected(e, 'file')"
                            class="hidden"
                        >
                        <input
                            ref="modalImageInputRef"
                            type="file"
                            multiple
                            accept="image/*,.png,.jpg,.jpeg,.webp,.gif,.svg,.bmp,.tiff,.heic"
                            @change="e => onSpecificFileSelected(e, 'image')"
                            class="hidden"
                        >
                        <input
                            ref="modalVideoInputRef"
                            type="file"
                            multiple
                            accept="video/*,.mp4,.webm,.ogg,.mov,.mkv,.avi,.3gp,.wmv,.flv,.m4v"
                            @change="e => onSpecificFileSelected(e, 'video')"
                            class="hidden"
                        >
                    </div>

                    <!-- Optional Note for User -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Optional Note for User</label>
                        <input
                            v-model="newFileNote"
                            type="text"
                            placeholder="Enter optional note for user"
                            class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-[#0A3161] focus:outline-none focus:ring-2 focus:ring-[#0A3161]/40 focus:border-[#0A3161]"
                        >
                    </div>

                    <!-- Action Buttons: Cancel (Red outline) & Save (Branding Blue) with Spinner Loader -->
                    <div class="grid grid-cols-2 gap-3 pt-3">
                        <button
                            type="button"
                            @click="showAddFileModal = false"
                            class="w-full py-2.5 rounded-xl text-sm font-bold border border-[#B31942]/30 text-[#B31942] hover:bg-[#FDF0F3] transition-colors cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isUploadingFile"
                            class="w-full py-2.5 rounded-xl text-sm font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-colors cursor-pointer flex items-center justify-center space-x-2 disabled:opacity-70 disabled:cursor-not-allowed"
                        >
                            <svg v-if="isUploadingFile" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ isUploadingFile ? 'Uploading file...' : 'Save' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 8: ADD TASK MODAL -->
        <!-- ========================================== -->
        <div
            v-if="showAddTaskModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4 animate-in fade-in duration-200"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-[#0A3161]">Add New Task</h3>
                    <button @click="showAddTaskModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                        ✕
                    </button>
                </div>
                <form @submit.prevent="addTaskSubmit" novalidate>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Task Description *</label>
                    <input
                        v-model="newTaskTitle"
                        type="text"
                        placeholder="Enter task description"
                        :class="[
                            'w-full px-3.5 py-2.5 text-sm rounded-xl text-gray-900 focus:outline-none focus:ring-2 transition-all mb-1.5',
                            taskFormError
                                ? 'border-2 border-[#B31942] bg-[#FDF0F3]/40 focus:ring-[#B31942]/30 focus:border-[#B31942]'
                                : 'bg-gray-50 border border-gray-200 focus:ring-[#0A3161]/40 focus:border-[#0A3161]'
                        ]"
                        autofocus
                    >
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5 mt-3">Due Date</label>
                    <input
                        v-model="newTaskDueDate"
                        type="date"
                        class="w-full px-3.5 py-2.5 text-sm bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                    >
                    <p class="mt-1 text-[11px] text-gray-500">The task will be marked complete after this date.</p>
                    <TodoAttachmentPicker v-model="newTaskFiles" :disabled="isSubmittingTask" />
                    <p v-if="taskFormError" class="text-xs font-bold text-[#B31942] mb-3 flex items-center space-x-1">
                        <span>{{ taskFormError }}</span>
                    </p>
                    <div class="flex justify-end space-x-2.5 pt-2">
                        <button
                            type="button"
                            @click="showAddTaskModal = false"
                            class="px-4 py-2 rounded-xl text-sm font-semibold text-gray-600 hover:bg-gray-100 transition-colors cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isSubmittingTask"
                            class="px-4 py-2 rounded-xl text-sm font-bold bg-[#0A3161] hover:bg-[#07244a] text-white shadow-xs transition-colors cursor-pointer flex items-center space-x-2 disabled:opacity-70 disabled:cursor-not-allowed"
                        >
                            <svg v-if="isSubmittingTask" class="animate-spin -ml-1 mr-1.5 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ isSubmittingTask ? 'Adding Task...' : 'Save Task' }}</span>
                        </button>
                    </div>
                </form>
            </div>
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

const layoutRef = ref(null);

function getNameValidationError(value, label, maxLength, required = false) {
    const name = (value || '').trim();
    if (!name) return required ? `Please enter a ${label.toLowerCase()} name.` : '';
    if (/^[0-9]/.test(name)) return `${label} name cannot start with a number.`;
    if (name.length > maxLength) return `${label} name cannot exceed ${maxLength} characters.`;
    return '';
}

const props = defineProps({
    user: {
        type: Object,
        default: null
    },
    client: {
        type: Object,
        default: null
    },
    initialFolders: {
        type: Array,
        default: () => []
    },
    initialFilesMap: {
        type: Object,
        default: () => ({})
    },
    initialTodos: {
        type: Array,
        default: () => []
    },
    foldersPagination: {
        type: Object,
        default: () => ({ current_page: 1, last_page: 1, per_page: 6, total: 0, from: null, to: null })
    },
    todosPagination: {
        type: Object,
        default: () => ({ current_page: 1, last_page: 1, per_page: 20, total: 0, from: null, to: null })
    },
    initialSubFolders: {
        type: Array,
        default: () => []
    },
    isUserView: {
        type: Boolean,
        default: false
    }
});

const currentUser = ref(props.user || props.client || null);
const foldersPagination = ref({ ...props.foldersPagination });
const filesPagination = ref({ current_page: 1, last_page: 1, per_page: 8, total: 0, from: null, to: null });
const folders = ref(Array.isArray(props.initialFolders) ? [...props.initialFolders] : []);
const folderFilesMap = ref(props.initialFilesMap && Object.keys(props.initialFilesMap).length > 0
    ? { ...props.initialFilesMap }
    : {}
);
const isLoadingFiles = ref(false);

function filesMapByFolderId(folderList, filesMap) {
    if (Array.isArray(filesMap)) {
        return folderList.reduce((mappedFiles, folder, index) => {
            mappedFiles[folder.id] = Array.isArray(filesMap[index]) ? filesMap[index] : [];
            return mappedFiles;
        }, {});
    }

    return filesMap && typeof filesMap === 'object' ? { ...filesMap } : {};
}

async function loadFoldersAndFilesFromDb({ folderPage = 1, folderId = null, filePage = 1 } = {}) {
    if (!currentUser.value?.id) return;
    isLoadingFiles.value = true;
    try {
        const params = {
            page: folderPage,
            per_page: foldersPerPage.value,
            file_page: filePage,
            file_per_page: filesPerPage.value,
            folder_search: folderId ? '' : searchQuery.value.trim(),
        };
        if (folderId) {
            params.folder_id = folderId;
            params.sub_folder = activeSubFolderFilter.value;
            params.search = fileSearchQuery.value.trim();
        }
        const foldersEndpoint = props.isUserView
            ? '/api/v1/me/folders-files'
            : `/api/v1/admin/users/${currentUser.value.id}/folders-files`;
        const res = await axios.get(foldersEndpoint, { params });
        if (res.data?.status === 'success') {
            if (Array.isArray(res.data.folders)) {
                folders.value = res.data.folders;
                foldersPagination.value = res.data.foldersPagination;
                foldersCurrentPage.value = res.data.foldersPagination.current_page;
            }
            if (res.data.filesMap) {
                const mappedFiles = filesMapByFolderId(
                    Array.isArray(res.data.folders) ? res.data.folders : folders.value,
                    res.data.filesMap
                );
                if (folderId) {
                    folderFilesMap.value = {
                        ...folderFilesMap.value,
                        [folderId]: mappedFiles[folderId] || [],
                    };
                } else {
                    folderFilesMap.value = { ...folderFilesMap.value, ...mappedFiles };
                }
            }
            if (folderId && res.data.filesPagination) {
                filesPagination.value = res.data.filesPagination;
                filesCurrentPage.value = res.data.filesPagination.current_page;
            }
            if (folderId && Number(activeFolder.value?.id) === Number(folderId) && Array.isArray(res.data.subFolders)) {
                customSubFolders.value = [...res.data.subFolders];
            }
            if (!folderId) {
                globalMatchingFiles.value = Array.isArray(res.data.matchingFiles) ? res.data.matchingFiles : [];
                globalMatchingSubfolders.value = Array.isArray(res.data.matchingSubfolders) ? res.data.matchingSubfolders : [];
            }
        }
    } catch (e) {
        console.error('Failed to load folders & files from DB:', e);
    } finally {
        isLoadingFiles.value = false;
    }
}

function loadFolderFiles(page = 1) {
    if (!activeFolder.value?.id) return;
    return loadFoldersAndFilesFromDb({
        folderPage: foldersCurrentPage.value,
        folderId: activeFolder.value.id,
        filePage: page,
    });
}

onMounted(async () => {
    if (!currentUser.value) {
        try {
            const res = await axios.get('/api/v1/users', { params: { per_page: 1 } });
            if (res.data?.data && res.data.data.length > 0) {
                currentUser.value = res.data.data[0];
            }
        } catch (e) {
            console.error('Failed to fetch user from DB:', e);
        }
    }
    await loadFoldersAndFilesFromDb();
    await loadTasks(1);
});

const searchQuery = ref('');
const fileSearchQuery = ref('');
const activeFolder = ref(null);
const globalMatchingFiles = ref([]);
const globalMatchingSubfolders = ref([]);
const activeMenuFolderId = ref(null);
const activeSubFolderFilter = ref('all');

// Helper to safely get all files for a given folder object
function getFilesForFolder(folder) {
    if (!folder || !folderFilesMap.value) return [];
    return folderFilesMap.value[folder.id]
        || folderFilesMap.value[String(folder.id)]
        || folderFilesMap.value[Number(folder.id)]
        || [];
}

function getFolderFileCount(folder) {
    if (!folder) return 0;
    const files = getFilesForFolder(folder);
    return files.length || folder.fileCount || 0;
}

// Checks if an individual file matches the search query across:
// file name, subfolder name, file type, uploadedBy, and adminNote
function fileMatchesQuery(file, q) {
    if (!file || !q) return false;
    const lowerQ = q.toLowerCase().trim();
    if (!lowerQ) return false;

    const nameMatch = file.name && file.name.toLowerCase().includes(lowerQ);
    const subFolderMatch = file.subFolder && file.subFolder.toLowerCase().includes(lowerQ);
    const typeMatch = file.type && file.type.toLowerCase().includes(lowerQ);
    const uploadedByMatch = file.uploadedBy && file.uploadedBy.toLowerCase().includes(lowerQ);
    const noteMatch = file.adminNote && file.adminNote.toLowerCase().includes(lowerQ);

    return Boolean(nameMatch || subFolderMatch || typeMatch || uploadedByMatch || noteMatch);
}

// Checks if a folder matches the search query:
// - folder's own name matches query
// - OR any file or subfolder inside this folder matches query
function folderMatchesQuery(folder, q) {
    if (!folder) return false;
    if (!q || !q.trim()) return true;
    const lowerQ = q.toLowerCase().trim();

    // 1. Folder name match
    if (folder.name && folder.name.toLowerCase().includes(lowerQ)) {
        return true;
    }

    // 2. Any file or subfolder inside this folder matches
    const files = getFilesForFolder(folder);
    return files.some(file => fileMatchesQuery(file, lowerQ));
}

// Returns the count of matching files in a folder for the query
function getFolderMatchingCount(folder, q = searchQuery.value) {
    if (!folder || !q || !q.trim()) return 0;
    return globalMatchingFiles.value.filter(file =>
        Number(file.folder_id) === Number(folder.id)
        && fileMatchesQuery(file, q.trim())
    ).length;
}

// Returns matching subfolder names in a folder for the query
function getFolderMatchingSubfolders(folder, q = searchQuery.value) {
    if (!folder || !q || !q.trim()) return [];
    const lowerQ = q.toLowerCase().trim();
    return globalMatchingSubfolders.value
        .filter(subfolder => Number(subfolder.folder_id) === Number(folder.id))
        .map(subfolder => subfolder.name);
}

// Computed: Filtered folders list based on folder name, subfolder name, or file name
const filteredFolders = computed(() => {
    return folders.value;
});

// Computed: All matching files across all folders for the search query
const matchingFilesList = computed(() => {
    if (!searchQuery.value.trim()) return [];
    const q = searchQuery.value.toLowerCase().trim();
    return globalMatchingFiles.value.filter(file => fileMatchesQuery(file, q));
});

const currentFolderFiles = computed(() => {
    if (!activeFolder.value) return [];
    return getFilesForFolder(activeFolder.value);
});

// Custom subfolders are stored by the API, including empty subfolders.
const customSubFolders = ref([]);

async function createSubFolder(subName) {
    const trimmed = (subName || '').trim();
    if (!trimmed || !activeFolder.value?.id) return false;

    try {
        const response = await axios.post(`/api/v1/folders/${activeFolder.value.id}/subfolders`, {
            name: trimmed,
        });
        const createdSubFolder = response.data?.data?.name || trimmed;
        if (!customSubFolders.value.includes(createdSubFolder)) {
            customSubFolders.value.push(createdSubFolder);
        }
        activeSubFolderFilter.value = createdSubFolder;
        newFileSubFolder.value = createdSubFolder;
        layoutRef.value?.triggerToast(`Subfolder "${createdSubFolder}" created!`);
        return true;
    } catch (error) {
        console.error('Failed to create subfolder:', error);
        const message = error.response?.data?.message || 'Failed to create subfolder.';
        layoutRef.value?.triggerToast(message);
        return false;
    }
}

const showCreateSubFolderModal = ref(false);
const newSubFolderNameInput = ref('');
const subFolderError = ref('');
const isCreatingSubFolder = ref(false);

function openCreateSubFolderModal() {
    newSubFolderNameInput.value = '';
    subFolderError.value = '';
    showCreateSubFolderModal.value = true;
}

function validateCreateSubFolderName() {
    subFolderError.value = getNameValidationError(newSubFolderNameInput.value, 'Subfolder', 30);
}

async function createSubFolderSubmit() {
    const name = newSubFolderNameInput.value.trim();
    subFolderError.value = getNameValidationError(name, 'Subfolder', 30, true);
    if (subFolderError.value) return;
    isCreatingSubFolder.value = true;
    try {
        if (await createSubFolder(name)) {
            showCreateSubFolderModal.value = false;
        }
    } finally {
        isCreatingSubFolder.value = false;
    }
}

// Only show subfolders belonging to the currently open folder.
const availableSubFolders = computed(() => {
    const subs = new Set();
    
    currentFolderFiles.value.forEach(f => {
        const sf = (f.subFolder || f.sub_folder || '').trim();
        if (sf) subs.add(sf);
    });

    customSubFolders.value.forEach(s => {
        if (s && s.trim()) subs.add(s.trim());
    });

    const query = fileSearchQuery.value.trim().toLowerCase();
    if (!query) return Array.from(subs);

    return Array.from(subs).filter(subfolder => subfolder.toLowerCase().includes(query)
        || currentFolderFiles.value.some(file =>
            (file.subFolder || file.sub_folder || '').trim().toLowerCase() === subfolder.toLowerCase()
            && fileMatchesQuery(file, query)
        ));
});

function getSubFolderFileCount(subName) {
    if (!activeFolder.value) return 0;
    const files = getFilesForFolder(activeFolder.value);
    const target = (subName || '').trim().toLowerCase();
    return files.filter(f => (f.subFolder || f.sub_folder || '').trim().toLowerCase() === target).length;
}

const filteredCurrentFolderFiles = computed(() => {
    let list = currentFolderFiles.value;

    if (activeSubFolderFilter.value !== 'all') {
        const target = activeSubFolderFilter.value.trim().toLowerCase();
        list = list.filter(f => {
            const sf = (f.subFolder || f.sub_folder || '').trim().toLowerCase();
            return sf === target;
        });
    }

    if (fileSearchQuery.value.trim()) {
        const q = fileSearchQuery.value.toLowerCase().trim();
        list = list.filter(f =>
            (f.name && f.name.toLowerCase().includes(q)) ||
            (f.subFolder && f.subFolder.toLowerCase().includes(q)) ||
            (f.type && f.type.toLowerCase().includes(q)) ||
            (f.uploadedBy && f.uploadedBy.toLowerCase().includes(q)) ||
            (f.adminNote && f.adminNote.toLowerCase().includes(q))
        );
    }

    return list;
});

// -------------------------------------------------------------
// FOLDERS PAGINATION
// -------------------------------------------------------------
const foldersCurrentPage = ref(foldersPagination.value.current_page || 1);
const foldersPerPage = ref(foldersPagination.value.per_page || 6); // 2 cols x 3 rows

const totalFoldersCount = computed(() => foldersPagination.value.total || 0);
const totalFolderPages = computed(() => {
    return foldersPagination.value.last_page || 1;
});

const paginatedFolders = computed(() => {
    return filteredFolders.value;
});

const startFolderIndex = computed(() => {
    return foldersPagination.value.from || 0;
});

const endFolderIndex = computed(() => {
    return foldersPagination.value.to || 0;
});

const visibleFolderPages = computed(() => {
    const total = totalFolderPages.value;
    const current = foldersCurrentPage.value;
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

let folderSearchDebounceTimer = null;
watch(searchQuery, () => {
    foldersCurrentPage.value = 1;
    clearTimeout(folderSearchDebounceTimer);
    folderSearchDebounceTimer = setTimeout(() => {
        if (!activeFolder.value) {
            loadFoldersAndFilesFromDb({ folderPage: 1 });
        }
    }, 300);
});

// -------------------------------------------------------------
// FILES PAGINATION (Inside Folder)
// -------------------------------------------------------------
const filesCurrentPage = ref(filesPagination.value.current_page || 1);
const filesPerPage = ref(filesPagination.value.per_page || 8); // 2 cols x 4 rows

const totalFilesCount = computed(() => filesPagination.value.total || 0);
const totalFilePages = computed(() => {
    return filesPagination.value.last_page || 1;
});

const paginatedCurrentFolderFiles = computed(() => {
    return filteredCurrentFolderFiles.value;
});

const startFileIndex = computed(() => {
    return filesPagination.value.from || 0;
});

const endFileIndex = computed(() => {
    return filesPagination.value.to || 0;
});

const visibleFilePages = computed(() => {
    const total = totalFilePages.value;
    const current = filesCurrentPage.value;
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

let fileSearchDebounceTimer = null;
let skipNextFileSearchWatch = false;
let skipNextSubfolderFilterWatch = false;
watch(fileSearchQuery, () => {
    if (skipNextFileSearchWatch) {
        skipNextFileSearchWatch = false;
        return;
    }

    filesCurrentPage.value = 1;
    clearTimeout(fileSearchDebounceTimer);
    fileSearchDebounceTimer = setTimeout(() => {
        if (activeFolder.value?.id) loadFolderFiles(1);
    }, 300);
});

watch(activeSubFolderFilter, () => {
    if (skipNextSubfolderFilterWatch) {
        skipNextSubfolderFilterWatch = false;
        return;
    }

    filesCurrentPage.value = 1;
    clearTimeout(fileSearchDebounceTimer);
    if (activeFolder.value?.id) loadFolderFiles(1);
});

function toggleFolderMenu(folderId) {
    activeMenuFolderId.value = activeMenuFolderId.value === folderId ? null : folderId;
}

function openFolder(folder) {
    activeMenuFolderId.value = null;
    activeFolder.value = folder;
    // Pass search query into opened folder view to pre-filter matching files
    clearTimeout(fileSearchDebounceTimer);
    skipNextFileSearchWatch = fileSearchQuery.value !== searchQuery.value;
    fileSearchQuery.value = searchQuery.value;
    skipNextSubfolderFilterWatch = activeSubFolderFilter.value !== 'all';
    activeSubFolderFilter.value = 'all';
    customSubFolders.value = [];
    if (!folderFilesMap.value[folder.id]) {
        folderFilesMap.value[folder.id] = [];
    }
    filesCurrentPage.value = 1;
    loadFolderFiles(1);
}

function openFolderById(folderId) {
    const target = folders.value.find(f => String(f.id) === String(folderId));
    if (target) {
        openFolder(target);
    }
}

function openMatchingFile(file) {
    const parentFolder = folders.value.find(f => String(f.id) === String(file.folderId));
    if (parentFolder) {
        activeFolder.value = parentFolder;
        fileSearchQuery.value = searchQuery.value;
        if (file.subFolder) {
            activeSubFolderFilter.value = file.subFolder;
        }
    }
    editingFile.value = { ...file };
    fileDetailsNameError.value = '';
    showFileDetailsModal.value = true;
}

function closeFolder() {
    activeFolder.value = null;
    fileSearchQuery.value = '';
    activeSubFolderFilter.value = 'all';
}

// -------------------------------------------------------------
// EDIT FOLDER FUNCTIONALITY
// -------------------------------------------------------------
const showEditFolderModal = ref(false);
const folderToEdit = ref(null);
const editFolderName = ref('');
const editFolderError = ref('');
const isSavingEditFolder = ref(false);

function openEditFolderModal(folder) {
    activeMenuFolderId.value = null;
    folderToEdit.value = folder;
    editFolderName.value = folder.name;
    editFolderError.value = '';
    showEditFolderModal.value = true;
}

function validateEditFolderName() {
    editFolderError.value = getNameValidationError(editFolderName.value, 'Folder', 30);
}

async function saveEditFolderSubmit() {
    const newName = editFolderName.value.trim();
    editFolderError.value = getNameValidationError(newName, 'Folder', 30, true);
    if (editFolderError.value) return;
    if (!folderToEdit.value) return;
    const folder = folderToEdit.value;
    editFolderError.value = '';
    isSavingEditFolder.value = true;

    try {
        const res = await axios.put(`/api/v1/folders/${folder.id}`, { name: newName });
        if (res.data?.status === 'success') {
            folder.name = newName;
            showEditFolderModal.value = false;
            layoutRef.value?.triggerToast(`Folder renamed to "${newName}"`);
        }
    } catch (err) {
        console.error('Error updating folder in DB:', err);
        const message = err.response?.data?.message || Object.values(err.response?.data?.errors || {}).flat()[0];
        layoutRef.value?.triggerToast(message || 'Failed to rename folder in database');
    } finally {
        isSavingEditFolder.value = false;
    }
}

// -------------------------------------------------------------
// DELETE FOLDER FUNCTIONALITY
// -------------------------------------------------------------
const showDeleteFolderModal = ref(false);
const folderToDelete = ref(null);
const isDeletingFolder = ref(false);

function openDeleteFolderModal(folder) {
    activeMenuFolderId.value = null;
    folderToDelete.value = folder;
    showDeleteFolderModal.value = true;
}

async function confirmDeleteFolderSubmit() {
    if (!folderToDelete.value) return;
    const deletedName = folderToDelete.value.name;
    const folderId = folderToDelete.value.id;
    isDeletingFolder.value = true;

    try {
        await axios.delete(`/api/v1/folders/${folderId}`);
        folders.value = folders.value.filter(f => f.id !== folderId);
        delete folderFilesMap.value[folderId];

        if (activeFolder.value && activeFolder.value.id === folderId) {
            activeFolder.value = null;
        }

        showDeleteFolderModal.value = false;
        layoutRef.value?.triggerToast(`Folder "${deletedName}" deleted`);
    } catch (err) {
        console.error('Error deleting folder from DB:', err);
        layoutRef.value?.triggerToast('Failed to delete folder from database');
    } finally {
        isDeletingFolder.value = false;
        folderToDelete.value = null;
    }
}

// -------------------------------------------------------------
// CREATE FOLDER FUNCTIONALITY
// -------------------------------------------------------------
const showCreateFolderModal = ref(false);
const newFolderName = ref('');
const createFolderError = ref('');
const isCreatingFolder = ref(false);

function openCreateFolderModal() {
    newFolderName.value = '';
    createFolderError.value = '';
    showCreateFolderModal.value = true;
}

function validateCreateFolderName() {
    createFolderError.value = getNameValidationError(newFolderName.value, 'Folder', 30);
}

async function createFolderSubmit() {
    const name = newFolderName.value.trim();
    createFolderError.value = getNameValidationError(name, 'Folder', 30, true);
    if (createFolderError.value) return;
    if (!currentUser.value?.id) return;
    createFolderError.value = '';
    isCreatingFolder.value = true;

    try {
        const res = await axios.post('/api/v1/folders', {
            user_id: currentUser.value.id,
            name: name
        });
        if (res.data?.status === 'success' && res.data.data) {
            const created = res.data.data;
            folders.value.push(created);
            folderFilesMap.value[created.id] = [];
            showCreateFolderModal.value = false;
            layoutRef.value?.triggerToast(`Folder "${created.name}" created!`);
        }
    } catch (err) {
        console.error('Error creating folder in DB:', err);
        const message = err.response?.data?.message || Object.values(err.response?.data?.errors || {}).flat()[0];
        layoutRef.value?.triggerToast(message || 'Failed to create folder in database');
    } finally {
        isCreatingFolder.value = false;
    }
}

// -------------------------------------------------------------
// FILE OPTIONS MODAL (Image 2 style: Edit, Notes, Delete)
// -------------------------------------------------------------
const showFileOptionsModal = ref(false);
const activeFileForOptions = ref(null);

function openFileOptionsModal(file) {
    activeFileForOptions.value = file;
    showFileOptionsModal.value = true;
}

function triggerFileEdit() {
    showFileOptionsModal.value = false;
    if (activeFileForOptions.value) {
        editingFile.value = { ...activeFileForOptions.value };
        fileDetailsNameError.value = '';
        showFileDetailsModal.value = true;
    }
}

function triggerFileNotes() {
    showFileOptionsModal.value = false;
    if (activeFileForOptions.value) {
        activeFileForNote.value = activeFileForOptions.value;
        adminNoteText.value = activeFileForOptions.value.adminNote || '';
        notifyUserWithNote.value = true;
        showAdminNoteModal.value = true;
    }
}

function triggerFileDelete() {
    showFileOptionsModal.value = false;
    if (activeFileForOptions.value) {
        deleteFile(activeFileForOptions.value);
    }
}

// -------------------------------------------------------------
// FILE DETAILS MODAL (Image 3 style)
// -------------------------------------------------------------
const showFileDetailsModal = ref(false);
const editingFile = ref(null);
const fileDetailsNameError = ref('');
const isSavingFileDetails = ref(false);

function openFileDetails(file) {
    editingFile.value = { ...file };
    fileDetailsNameError.value = '';
    showFileDetailsModal.value = true;
}

function formatDisplayDate(dateStr) {
    if (!dateStr) return '28-Oct-2026';
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const isoMatch = dateStr.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
    if (isoMatch) {
        const y = isoMatch[1];
        const m = months[parseInt(isoMatch[2], 10) - 1];
        const d = String(parseInt(isoMatch[3], 10)).padStart(2, '0');
        return `${d}-${m}-${y}`;
    }
    const dmyMatch = dateStr.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})/);
    if (dmyMatch) {
        const d = String(parseInt(dmyMatch[1], 10)).padStart(2, '0');
        const m = months[parseInt(dmyMatch[2], 10) - 1];
        const y = dmyMatch[3];
        return `${d}-${m}-${y}`;
    }
    return dateStr;
}

function formatDisplayType(type) {
    if (!type) return 'Document';
    const t = type.toLowerCase();
    if (t === 'doc' || t === 'docx') return 'Document';
    if (t === 'pdf') return 'PDF';
    if (t === 'excel' || t === 'csv') return 'Excel';
    if (t === 'photo' || t === 'image') return 'Photo';
    if (t === 'video') return 'Video';
    return type.charAt(0).toUpperCase() + type.slice(1);
}

async function saveFileDetailsSubmit() {
    if (!editingFile.value) return;
    const file = editingFile.value;
    const fileName = (file.name || '').trim();
    fileDetailsNameError.value = getNameValidationError(fileName, 'File', 100, true);
    if (fileDetailsNameError.value) return;
    file.name = fileName;
    const folderId = activeFolder.value?.id || file.folder_id || file.folderId;
    isSavingFileDetails.value = true;

    try {
        const res = await axios.put(`/api/v1/files/${file.id}`, {
            name: file.name,
            start_date: file.startDate,
            end_date: file.endDate,
            cancellation_date: file.cancellationDate,
            admin_note: file.adminNote,
        });

        if (res.data?.status === 'success') {
            const list = folderFilesMap.value[folderId] || [];
            const index = list.findIndex(f => f.id === file.id);
            if (index !== -1) {
                list[index].name = file.name;
                list[index].startDate = file.startDate;
                list[index].endDate = file.endDate;
                list[index].cancellationDate = file.cancellationDate;
                list[index].adminNote = file.adminNote;
            }
            showFileDetailsModal.value = false;
            layoutRef.value?.triggerToast(`File details for "${file.name}" updated!`);
        }
    } catch (err) {
        console.error('Error updating file in DB:', err);
        const message = err.response?.data?.message || Object.values(err.response?.data?.errors || {}).flat()[0];
        layoutRef.value?.triggerToast(message || 'Failed to update file in database');
    } finally {
        isSavingFileDetails.value = false;
    }
}

// -------------------------------------------------------------
// ADMIN NOTE MODAL (Image 4 style: put notes if we want to notify to user)
// -------------------------------------------------------------
const showAdminNoteModal = ref(false);
const activeFileForNote = ref(null);
const adminNoteText = ref('');
const notifyUserWithNote = ref(true);
const isSavingNote = ref(false);

async function saveAdminNoteSubmit() {
    if (!activeFileForNote.value || !activeFolder.value) return;
    const file = activeFileForNote.value;
    const folderId = activeFolder.value.id;
    const noteText = adminNoteText.value.trim();
    isSavingNote.value = true;

    try {
        const res = await axios.patch(`/api/v1/files/${file.id}/note`, {
            admin_note: noteText,
        });

        if (res.data?.status === 'success') {
            const list = folderFilesMap.value[folderId] || [];
            const target = list.find(f => f.id === file.id);
            if (target) {
                target.adminNote = noteText;
            }
            showAdminNoteModal.value = false;
            if (notifyUserWithNote.value && noteText) {
                layoutRef.value?.triggerToast(`Admin note saved and notification sent to ${currentUser.value?.name || 'User'}!`);
            } else {
                layoutRef.value?.triggerToast('Admin note saved!');
            }
        }
    } catch (err) {
        console.error('Error saving admin note in DB:', err);
        layoutRef.value?.triggerToast('Failed to save admin note in database');
    } finally {
        isSavingNote.value = false;
    }
}

// -------------------------------------------------------------
// ADD FILE MODAL (Strictly Typed Uploads & Subfolder Selector)
// -------------------------------------------------------------
const showAddFileModal = ref(false);
const newFileName = ref('');
const newFileSubFolder = ref('');
const customSubFolderName = ref('');
const newFileNote = ref('');
const selectedUploadFile = ref(null);
const selectedUploadFiles = ref([]);
const selectedFileType = ref(null);
const modalDocInputRef = ref(null);
const modalImageInputRef = ref(null);
const modalVideoInputRef = ref(null);
const fileFormErrors = ref({ name: '', file: '', subFolder: '' });
const isUploadingFile = ref(false);

function openAddFileModal() {
    newFileName.value = '';
    newFileNote.value = '';
    customSubFolderName.value = '';
    selectedUploadFiles.value = [];
    selectedUploadFile.value = null;
    selectedFileType.value = null;
    fileFormErrors.value = { name: '', file: '', subFolder: '' };
    isUploadingFile.value = false;

    // If currently filtered into a subfolder outside, pre-select it in the dropdown!
    if (activeSubFolderFilter.value && activeSubFolderFilter.value !== 'all') {
        newFileSubFolder.value = activeSubFolderFilter.value;
    } else {
        newFileSubFolder.value = '';
    }

    showAddFileModal.value = true;
}

function triggerUploadType(type) {
    fileFormErrors.value.file = '';
    if (type === 'image') {
        modalImageInputRef.value?.click();
    } else if (type === 'video') {
        modalVideoInputRef.value?.click();
    } else {
        modalDocInputRef.value?.click();
    }
}

function clearSelectedFiles() {
    selectedUploadFiles.value = [];
    selectedUploadFile.value = null;
    selectedFileType.value = null;
    newFileName.value = '';
    fileFormErrors.value.file = '';
    if (modalDocInputRef.value) modalDocInputRef.value.value = '';
    if (modalImageInputRef.value) modalImageInputRef.value.value = '';
    if (modalVideoInputRef.value) modalVideoInputRef.value.value = '';
}

function clearSelectedFile() {
    clearSelectedFiles();
}

function onSpecificFileSelected(e, expectedType) {
    const BLOCKED_EXTENSIONS = [
        'exe','bat','cmd','com','msi','vbs','vbe','js','jse','ws','wsf','wsc','wsh',
        'ps1','ps2','psc1','psc2','msh','msh1','msh2','inf','reg','scf','lnk','pif',
        'application','gadget','jar','jnlp','app','deb','rpm','dmg','pkg','run',
        'sh','bash','zsh','fish','csh','ksh','php','php3','php4','php5','php7','phtml',
        'php8','phar','asp','aspx','cshtml','vbhtml','jsp','cfm','pl','py','rb','lua',
        'tcl','cgi','htaccess','htpasswd',
        'dll','sys','drv','cpl','ocx','ax','acm',
        'hta','scr','sct','shb','shs','xbap','xnk',
        'action','workflow','command',
    ];
    const IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'bmp', 'tiff', 'heic'];
    const VIDEO_EXTENSIONS = ['mp4', 'webm', 'ogg', 'mov', 'mkv', 'avi', '3gp', 'wmv', 'flv', 'm4v'];
    const FILE_ONLY_EXTENSIONS = [
        'ai', 'psd', 'psb', 'eps', 'indd', 'sketch', 'fig',
        'dwg', 'dxf', 'dwt', 'dws', 'step', 'stp', 'iges', 'igs', 'stl', 'obj', '3mf', '3ds',
        'fbx', 'dae', 'glb', 'gltf', 'sldprt', 'sldasm', 'slddrw', 'slddrt', 'sldblk', 'sldlfp',
        'sldmat', 'ipt', 'iam', 'idw', 'ipn', 'f3d', 'f3z', 'prt', 'asm', 'drw', 'x_t', 'x_b',
        'sat', 'sab', '3dm', 'skp', 'jt', '3dxml', 'bip', 'ksp', 'ifc', 'rvt', 'rfa', 'nwd',
        'nwc', 'stepz', 'stpz', 'catpart', 'catproduct', 'catdrawing', 'par', 'asmx', 'dft',
        'u3d', 'wrl',
    ];
    const MAX_FILES_PER_TYPE = 10;
    const MAX_FILE_SIZE = 50 * 1024 * 1024;
    const pickedFiles = Array.from(e.target.files || []);
    if (!pickedFiles.length) return;

    const additions = [];
    const selectedCounts = selectedUploadFiles.value.reduce((counts, item) => {
        counts[item.category] += 1;
        return counts;
    }, { file: 0, image: 0, video: 0 });

    for (const file of pickedFiles) {
        const ext = file.name.split('.').pop()?.toLowerCase() || '';
        const mime = file.type || '';
        const category = FILE_ONLY_EXTENSIONS.includes(ext)
            ? 'file'
            : mime.startsWith('image/') || IMAGE_EXTENSIONS.includes(ext)
                ? 'image'
                : mime.startsWith('video/') || VIDEO_EXTENSIONS.includes(ext)
                    ? 'video'
                    : 'file';

        if (category !== expectedType) {
            fileFormErrors.value.file = `Please select valid ${expectedType === 'image' ? 'image' : expectedType === 'video' ? 'video' : 'document'} files.`;
            e.target.value = '';
            return;
        }
        if (BLOCKED_EXTENSIONS.includes(ext)) {
            fileFormErrors.value.file = `File type ".${ext}" is not allowed for security reasons.`;
            e.target.value = '';
            return;
        }
        if (file.size > MAX_FILE_SIZE) {
            fileFormErrors.value.file = `${file.name} exceeds the 50 MB maximum file size.`;
            e.target.value = '';
            return;
        }
        if (selectedCounts[category] + additions.filter(item => item.category === category).length >= MAX_FILES_PER_TYPE) {
            fileFormErrors.value.file = `You can upload a maximum of 10 ${category === 'image' ? 'images' : category === 'video' ? 'videos' : 'files'} at a time.`;
            e.target.value = '';
            return;
        }

        const type = category === 'image' ? 'photo'
            : category === 'video' ? 'video'
                : ['xls', 'xlsx', 'csv'].includes(ext) ? 'excel'
                    : ext === 'pdf' ? 'pdf' : 'doc';
        additions.push({ file, category, type, key: `${file.name}-${file.lastModified}-${Math.random()}` });
    }

    selectedUploadFiles.value.push(...additions);
    selectedUploadFile.value = selectedUploadFiles.value[0]?.file || null;
    selectedFileType.value = selectedUploadFiles.value[0]?.type || null;
    fileFormErrors.value.file = '';

    if (selectedUploadFiles.value.length === 1 && !newFileName.value.trim()) {
        newFileName.value = selectedUploadFile.value.name.replace(/\.[^/.]+$/, '');
        fileFormErrors.value.name = '';
    }
    e.target.value = '';
}

function formatFileSize(bytes) {
    if (!bytes || bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

async function saveNewFileSubmit() {
    if (!activeFolder.value || !currentUser.value?.id) return;
    const folderId = activeFolder.value.id;
    if (!folderFilesMap.value[folderId]) {
        folderFilesMap.value[folderId] = [];
    }

    fileFormErrors.value = { name: '', file: '', subFolder: '' };

    // Determine target subfolder
    let targetSubFolder = null;
    if (newFileSubFolder.value === '__new__') {
        targetSubFolder = customSubFolderName.value.trim();
        if (!targetSubFolder) {
            fileFormErrors.value.subFolder = 'Please enter a subfolder name.';
            return;
        }
    } else if (newFileSubFolder.value) {
        targetSubFolder = newFileSubFolder.value.trim();
    }

    if (targetSubFolder && /^\d/.test(targetSubFolder)) {
        fileFormErrors.value.subFolder = 'Subfolder name cannot start with a number.';
        return;
    }
    if (targetSubFolder && targetSubFolder.length > 30) {
        fileFormErrors.value.subFolder = 'Subfolder name cannot exceed 30 characters.';
        return;
    }

    // Case 1: User chose "+ Create New Subfolder...", typed a name, and didn't select a file.
    // They just wanted to create the subfolder!
    if (newFileSubFolder.value === '__new__' && targetSubFolder && !selectedUploadFiles.value.length) {
        if (await createSubFolder(targetSubFolder)) {
            showAddFileModal.value = false;
        }
        return;
    }

    // Case 2: Uploading a file
    let hasError = false;
    if (!selectedUploadFiles.value.length) {
        fileFormErrors.value.file = 'Please select a file to upload or enter a new subfolder name.';
        hasError = true;
    }
    if (selectedUploadFiles.value.length === 1 && !newFileName.value.trim()) {
        fileFormErrors.value.name = 'Please enter a file name.';
        hasError = true;
    }
    if (selectedUploadFiles.value.length === 1) {
        const baseName = newFileName.value.trim();
        const extension = selectedUploadFile.value.name.includes('.')
            ? `.${selectedUploadFile.value.name.split('.').pop()}`
            : '';
        if (/^\d/.test(baseName)) {
            fileFormErrors.value.name = 'File name cannot start with a number.';
            hasError = true;
        } else if (baseName.length + extension.length > 100) {
            fileFormErrors.value.name = 'File name cannot exceed 100 characters, including its extension.';
            hasError = true;
        }
    } else {
        const invalidName = selectedUploadFiles.value.find(({ file }) => {
            const name = file.name.trim();
            return /^\d/.test(name) || name.length > 100;
        });
        if (invalidName) {
            fileFormErrors.value.file = /^\d/.test(invalidName.file.name.trim())
                ? `${invalidName.file.name} cannot start with a number. Rename the file before uploading.`
                : `${invalidName.file.name} exceeds the 100-character file name limit.`;
            hasError = true;
        }
    }

    if (hasError) return;

    const formData = new FormData();
    formData.append('folder_id', folderId);
    formData.append('user_id', currentUser.value.id);
    formData.append('file_count', selectedUploadFiles.value.length);
    if (targetSubFolder) formData.append('sub_folder', targetSubFolder);
    formData.append('uploaded_by', currentUser.value.name || 'User');
    if (newFileNote.value.trim()) formData.append('admin_note', newFileNote.value.trim());
    selectedUploadFiles.value.forEach((item) => {
        const extension = item.file.name.includes('.') ? `.${item.file.name.split('.').pop()}` : '';
        const name = selectedUploadFiles.value.length === 1
            ? `${newFileName.value.trim()}${extension}`
            : item.file.name;
        formData.append('files[]', item.file);
        formData.append('names[]', name);
    });

    isUploadingFile.value = true;

    try {
        const res = await axios.post('/api/v1/files/batch', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });

        if (res.data?.status === 'success' && Array.isArray(res.data.data)) {
            const createdFiles = res.data.data;
            if (targetSubFolder) {
                createdFiles.forEach((createdFile) => {
                    createdFile.subFolder = targetSubFolder;
                    createdFile.sub_folder = targetSubFolder;
                });
                if (!customSubFolders.value.includes(targetSubFolder)) {
                    customSubFolders.value.push(targetSubFolder);
                }
                activeSubFolderFilter.value = targetSubFolder;
            }
            folderFilesMap.value[folderId].unshift(...createdFiles);
            activeFolder.value.fileCount = folderFilesMap.value[folderId].length;
            showAddFileModal.value = false;
            layoutRef.value?.triggerToast(`${createdFiles.length} file(s) uploaded successfully!`);
        } else {
            layoutRef.value?.triggerToast(res.data?.message || 'Failed to upload files.');
        }
    } catch (err) {
        console.error('Error saving file in DB:', err);
        const message = err.response?.data?.message || Object.values(err.response?.data?.errors || {}).flat()[0];
        layoutRef.value?.triggerToast(message || 'Failed to upload files. Each file must be 50 MB or smaller.');
    } finally {
        isUploadingFile.value = false;
    }
}

// -------------------------------------------------------------
// RAW DEMO FILE GENERATORS (No HTML Design Wrappers - Native Direct Files)
// -------------------------------------------------------------
function createDemoPdfBlob(name) {
    const cleanName = (name || 'Document.pdf').replace(/[()\\]/g, '');
    const streamContent = `BT\n/F1 22 Tf\n50 720 Td\n(${cleanName}) Tj\nET\nBT\n/F1 12 Tf\n50 680 Td\n(Employee Relationship Management - Official Record) Tj\nET`;
    const pdf = `%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n4 0 obj\n<< /Length ${streamContent.length} >>\nstream\n${streamContent}\nendstream\nendobj\n5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\nxref\n0 6\n0000000000 65535 f \n0000000010 00000 n \n0000000060 00000 n \n0000000117 00000 n \n0000000234 00000 n \n0000000350 00000 n \ntrailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n430\n%%EOF`;
    return new Blob([pdf], { type: 'application/pdf' });
}

function createDemoPhotoBlob(name) {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="1280" height="720" viewBox="0 0 1280 720">
    <rect width="100%" height="100%" fill="#0A3161"/>
    <circle cx="640" cy="300" r="130" fill="#ffffff" fill-opacity="0.12"/>
    <path d="M640 220l-60 80h120z M580 300l-50 70h220z" fill="#EAF1F8" opacity="0.6"/>
    <text x="640" y="430" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="34" font-weight="bold" fill="#ffffff" text-anchor="middle">${name}</text>
    <text x="640" y="480" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="18" fill="#EAF1F8" text-anchor="middle">Employee Relationship Management • Logistics Photo</text>
</svg>`;
    return new Blob([svg], { type: 'image/svg+xml' });
}

function createDemoVideoBlob(name) {
    try {
        const canvas = document.createElement('canvas');
        canvas.width = 640;
        canvas.height = 360;
        const ctx = canvas.getContext('2d');
        const stream = canvas.captureStream(25);
        const recorder = new MediaRecorder(stream, { mimeType: 'video/webm' });
        const chunks = [];
        recorder.ondataavailable = e => chunks.push(e.data);
        recorder.start();
        let frame = 0;
        return new Promise(resolve => {
            const timer = setInterval(() => {
                frame++;
                if (ctx) {
                    ctx.fillStyle = '#0A3161';
                    ctx.fillRect(0, 0, 640, 360);
                    ctx.fillStyle = '#ffffff';
                    ctx.font = 'bold 22px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText(name, 320, 150);
                    ctx.font = '16px sans-serif';
                    ctx.fillStyle = '#EAF1F8';
                    ctx.fillText('Employee Relationship Management • Video Playback', 320, 190);
                    ctx.fillStyle = '#EAF1F8';
                    ctx.font = '13px sans-serif';
                    ctx.fillText(`Frame ${frame} / 25`, 320, 230);
                }
                if (frame >= 25) {
                    clearInterval(timer);
                    recorder.stop();
                }
            }, 30);
            recorder.onstop = () => {
                resolve(new Blob(chunks, { type: 'video/webm' }));
            };
        });
    } catch (e) {
        return Promise.resolve(new Blob([`Video Playback: ${name}`], { type: 'text/plain' }));
    }
}

function createDemoExcelBlob(file) {
    let csv = '';
    if (file.data?.headers && file.data?.rows) {
        csv = file.data.headers.join(',') + '\r\n' + file.data.rows.map(r => r.join(',')).join('\r\n');
    } else {
        csv = 'Transaction ID,Description,Category,Date,Amount,Status\r\nTX-8801,Logistics Freight Payment,Operations,20/10/2026,$14250.00,Completed\r\nTX-8802,Foundry Material Sourcing,Raw Materials,21/10/2026,$32100.00,Completed\r\nTX-8803,Consultant Retainer Fee,Consulting,22/10/2026,$4500.00,Pending\r\nTX-8804,Customs Clearance Import,Customs,23/10/2026,$8750.00,Completed\r\nTX-8805,Insurance Coverage Premium,Insurance,24/10/2026,$6200.00,Completed';
    }
    return new Blob([csv], { type: 'text/plain;charset=utf-8' });
}

function createDemoDocBlob(file) {
    let text = `${file.name.toUpperCase()}\n`;
    text += `${'='.repeat(Math.max(file.name.length, 30))}\n\n`;
    if (file.data?.sections) {
        file.data.sections.forEach(s => {
            text += `${s.heading}\n${'-'.repeat(s.heading.length)}\n${s.body}\n\n`;
        });
    } else if (file.data?.content) {
        text += `${file.data.content}\n\n`;
    } else {
        text += `Uploaded by: ${file.uploadedBy || 'User'}\n`;
        text += `Upload Date: ${file.uploadedAt || '28/10/2026'}\n`;
        text += `File Status: Active Document Record\n\n`;
        text += `Official document stored securely in Employee Relationship Management cloud system.\n`;
    }
    return new Blob([text], { type: 'text/plain;charset=utf-8' });
}

// -------------------------------------------------------------
// FILE SHARE / DOWNLOAD ACTIONS
// -------------------------------------------------------------
const activeShareMenuId = ref(null);

function toggleShareMenu(fileId) {
    activeShareMenuId.value = activeShareMenuId.value === fileId ? null : fileId;
}

// Close share menu when clicking outside
if (typeof document !== 'undefined') {
    document.addEventListener('click', () => { activeShareMenuId.value = null; });
}

function getFileViewUrl(file) {
    if (file.id && !file.rawFile) return `${window.location.origin}/files/${file.id}/view`;
    if (file.url) return file.url;
    return window.location.href;
}

async function downloadFile(file) {
    activeShareMenuId.value = null;
    if (!file) return;

    // For server-stored files: fetch the actual file content as a blob and download it as-is
    if (file.id && !file.rawFile) {
        try {
            layoutRef.value?.triggerToast('Preparing download…');
            const res = await fetch(`/files/${file.id}/download`);
            if (!res.ok) throw new Error('Server error');
            const blob = await res.blob();
            const ext = (file.name || '').split('.').pop();
            const downloadName = file.name || `file.${ext}`;
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = downloadName;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            setTimeout(() => URL.revokeObjectURL(url), 10000);
        } catch (err) {
            layoutRef.value?.triggerToast('Download failed. Please try again.');
        }
        return;
    }

    // For files already loaded as blob URL or rawFile
    if (file.rawFile) {
        const url = URL.createObjectURL(file.rawFile);
        const a = document.createElement('a');
        a.href = url;
        a.download = file.name || 'file';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(() => URL.revokeObjectURL(url), 10000);
        return;
    }

    if (file.url) {
        const a = document.createElement('a');
        a.href = file.url;
        a.download = file.name || 'file';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        return;
    }

    layoutRef.value?.triggerToast('Download not available for this file.');
}

function isPdfFile(file) {
    const extension = (file?.name || '').split('.').pop()?.toLowerCase();
    return (file?.type || '').toLowerCase() === 'pdf' || extension === 'pdf';
}

// ── PRINT PDF ─────────────────────────────────────────────────────────
async function printFile(file) {
    activeShareMenuId.value = null;
    if (!isPdfFile(file)) return;

    const viewUrl = (file.id && !file.rawFile) ? `/files/${file.id}/view` : (file.url || null);
    if (!viewUrl) {
        layoutRef.value?.triggerToast('Cannot open this PDF.');
        return;
    }

    const printWin = window.open(viewUrl, '_blank');
    if (printWin) {
        printWin.addEventListener('load', () => {
            try { printWin.focus(); printWin.print(); } catch (e) { /* cross-origin — user can print from tab */ }
        });
    }
}

async function copyFileLink(file) {
    activeShareMenuId.value = null;
    const url = getFileViewUrl(file);
    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(url);
        } else {
            throw new Error('Clipboard API is unavailable in this context.');
        }
        layoutRef.value?.triggerToast('Link copied to clipboard!');
    } catch (clipboardError) {
        const textArea = document.createElement('textarea');
        textArea.value = url;
        textArea.setAttribute('readonly', '');
        textArea.style.position = 'fixed';
        textArea.style.opacity = '0';
        document.body.appendChild(textArea);
        textArea.select();

        let copied = false;
        try {
            copied = document.execCommand('copy');
        } finally {
            document.body.removeChild(textArea);
        }

        if (copied) {
            layoutRef.value?.triggerToast('Link copied to clipboard!');
            return;
        }
        console.error('Failed to copy file link:', clipboardError);
        layoutRef.value?.triggerToast('Could not copy link — please copy manually: ' + url);
    }
}

function shareViaWhatsApp(file) {
    activeShareMenuId.value = null;
    const url = getFileViewUrl(file);
    const text = encodeURIComponent(`Check out this file "${file.name}": ${url}`);
    window.open(`https://wa.me/?text=${text}`, '_blank');
}

function shareViaEmail(file) {
    activeShareMenuId.value = null;
    const url = getFileViewUrl(file);
    const subject = encodeURIComponent(`Shared file: ${file.name}`);
    const body = encodeURIComponent(`Hello,\n\nI'd like to share the following file with you:\n\n"${file.name}"\n\nView it here: ${url}\n\nRegards`);
    window.open(`mailto:?subject=${subject}&body=${body}`);
}

// -------------------------------------------------------------
// VIEW FILE IN NEW TAB (Direct raw opening - No HTML wrapper design)
// -------------------------------------------------------------
async function viewFileInNewTab(file) {
    if (!file) return;

    // 1. If file has database ID, open via dedicated server endpoint
    if (file.id && !file.rawFile) {
        window.open(`/files/${file.id}/view`, '_blank');
        return;
    }

    // 2. Direct raw uploaded file URL
    if (file.url) {
        window.open(file.url, '_blank');
        return;
    }
    if (file.rawFile) {
        const url = URL.createObjectURL(file.rawFile);
        file.url = url;
        window.open(url, '_blank');
        return;
    }

    // 2. Direct raw file open per format without any design wrapper
    const type = (file.type || '').toLowerCase();
    const ext = (file.name || '').split('.').pop().toLowerCase();

    let blob;
    if (type === 'pdf' || ext === 'pdf') {
        blob = createDemoPdfBlob(file.name);
    } else if (type === 'excel' || type === 'csv' || ['xls', 'xlsx', 'csv'].includes(ext)) {
        blob = createDemoExcelBlob(file);
    } else if (type === 'photo' || type === 'image' || ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'].includes(ext)) {
        blob = createDemoPhotoBlob(file.name);
    } else if (type === 'video' || ['mp4', 'webm', 'ogg', 'mov', 'mkv', 'avi'].includes(ext)) {
        blob = await createDemoVideoBlob(file.name);
    } else {
        blob = createDemoDocBlob(file);
    }

    const blobUrl = URL.createObjectURL(blob);
    window.open(blobUrl, '_blank');
}

async function deleteFile(file) {
    if (!activeFolder.value || !file?.id) return;
    const folderId = activeFolder.value.id;

    try {
        await axios.delete(`/api/v1/files/${file.id}`);
        folderFilesMap.value[folderId] = (folderFilesMap.value[folderId] || []).filter(f => f.id !== file.id);
        activeFolder.value.fileCount = folderFilesMap.value[folderId].length;
        layoutRef.value?.triggerToast(`File "${file.name}" deleted`);
    } catch (err) {
        console.error('Error deleting file from DB:', err);
        layoutRef.value?.triggerToast('Failed to delete file from database');
    }
}

function getFileBadgeClass(type) {
    switch (type) {
        case 'pdf':
            return 'bg-rose-50 text-[#B31942] border border-rose-200';
        case 'excel':
        case 'csv':
            return 'bg-blue-50 text-[#0A3161] border border-blue-200';
        case 'photo':
        case 'image':
            return 'bg-purple-50 text-[#0A3161] border border-purple-200';
        case 'video':
            return 'bg-sky-50 text-[#0A3161] border border-sky-200';
        case 'doc':
        case 'docx':
        default:
            return 'bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20';
    }
}

// -------------------------------------------------------------
// TO-DO LIST STATE (Database backed via /api/v1/todos for currentUser)
// -------------------------------------------------------------
const tasks = ref(Array.isArray(props.initialTodos) ? [...props.initialTodos] : []);
const tasksPagination = ref({ ...props.todosPagination });
const folderTaskCounts = ref({
    total: tasksPagination.value.total || tasks.value.length,
    pending: 0,
    in_progress: 0,
    completed: 0,
});
const updatingTaskIds = ref(new Set());

watch(() => props.initialTodos, (newTodos) => {
    if (Array.isArray(newTodos)) {
        tasks.value = [...newTodos];
    }
}, { deep: true });

function getTaskStatus(task) {
    if (!task) return 'pending';
    if (task.completed || task.status === 'completed') return 'completed';
    const s = String(task.status || '').toLowerCase();
    if (s === 'in_progress' || s === 'inprogress') return 'in_progress';
    return 'pending';
}

function getTaskStatusSelectClass(task) {
    const s = getTaskStatus(task);
    if (s === 'completed') {
        return 'bg-[#0A3161] text-white border-[#0A3161] hover:bg-[#06254A]';
    }
    if (s === 'in_progress') {
        return 'bg-[#EAF1F8] text-[#0A3161] border-[#0A3161]/35 hover:border-[#0A3161]';
    }
    return 'bg-[#FDF0F3] text-[#B31942] border-[#B31942]/35 hover:border-[#B31942]';
}

const folderTaskTab = ref('all');
function setFolderTaskTab(tab) {
    folderTaskTab.value = tab;
    loadTasks(1);
}

async function loadTasks(page = 1) {
    if (!currentUser.value?.id) return;
    try {
        const res = await axios.get('/api/v1/todos', {
            params: {
                user_id: currentUser.value.id,
                status: folderTaskTab.value,
                page,
                per_page: tasksPagination.value.per_page || 20,
            },
        });
        if (res.data?.status === 'success') {
            tasks.value = res.data.data;
            tasksPagination.value = res.data.pagination;
            folderTaskCounts.value = res.data.counts;
        }
    } catch (error) {
        console.error('Failed to load user tasks:', error);
    }
}

const filteredFolderTasks = computed(() => {
    if (folderTaskTab.value === 'pending') {
        return tasks.value.filter(t => getTaskStatus(t) === 'pending');
    }
    if (folderTaskTab.value === 'in_progress') {
        return tasks.value.filter(t => getTaskStatus(t) === 'in_progress');
    }
    if (folderTaskTab.value === 'completed') {
        return tasks.value.filter(t => getTaskStatus(t) === 'completed');
    }
    return tasks.value;
});

const showAddTaskModal = ref(false);
const newTaskTitle = ref('');
const newTaskDueDate = ref('');
const newTaskFiles = ref([]);
const taskFormError = ref('');
const isSubmittingTask = ref(false);

function openAddTaskModal() {
    newTaskTitle.value = '';
    newTaskDueDate.value = '';
    newTaskFiles.value = [];
    taskFormError.value = '';
    showAddTaskModal.value = true;
}

async function addTaskSubmit() {
    taskFormError.value = '';
    const title = newTaskTitle.value.trim();
    if (!title) {
        taskFormError.value = 'Please enter a task description.';
        return;
    }
    isSubmittingTask.value = true;
    try {
        const payload = new FormData();
        payload.append('title', title);
        if (newTaskDueDate.value) payload.append('due_date', newTaskDueDate.value);
        if (currentUser.value?.id) payload.append('user_id', currentUser.value.id);
        newTaskFiles.value.forEach((file) => payload.append('attachments[]', file));
        const res = await axios.post('/api/v1/todos', payload);
        if (res.data?.status === 'success' && res.data.data) {
            tasks.value.unshift(res.data.data);
            showAddTaskModal.value = false;
            newTaskFiles.value = [];
            layoutRef.value?.triggerToast(`Task "${res.data.data.title}" saved!`);
        }
    } catch (err) {
        console.error('Failed to create task:', err);
        layoutRef.value?.triggerToast('Failed to create task');
    } finally {
        isSubmittingTask.value = false;
    }
}

function updateTodoAttachments(updatedTodo) {
    const task = tasks.value.find((item) => Number(item.id) === Number(updatedTodo.id));
    if (task) task.attachments = updatedTodo.attachments || [];
}

async function onTaskStatusChange(task, newStatus) {
    if (!task || updatingTaskIds.value.has(task.id)) return;
    updatingTaskIds.value.add(task.id);
    const oldStatus = task.status;
    const oldCompleted = task.completed;
    const isComp = (newStatus === 'completed');

    task.status = newStatus;
    task.completed = isComp;

    try {
        const payload = {
            status: newStatus,
            completed: isComp,
            _method: 'PATCH',
        };
        if (currentUser.value?.id) {
            payload.user_id = currentUser.value.id;
        }

        const res = await axios.post(`/api/v1/todos/${task.id}/toggle`, payload);
        if (res.data?.status === 'success') {
            const labelMap = { 'pending': 'Pending', 'in_progress': 'In-Progress', 'completed': 'Completed' };
            layoutRef.value?.triggerToast(`Task updated to ${labelMap[newStatus] || newStatus}`);
        }
    } catch (err) {
        task.status = oldStatus;
        task.completed = oldCompleted;
        console.error('Failed to update task status:', err);
        layoutRef.value?.triggerToast('Failed to update task status');
    } finally {
        updatingTaskIds.value.delete(task.id);
    }
}

async function toggleTask(task) {
    if (!task || updatingTaskIds.value.has(task.id)) return;
    const current = getTaskStatus(task);
    const nextStatus = (current === 'completed') ? 'pending' : 'completed';
    await onTaskStatusChange(task, nextStatus);
}

async function deleteTask(task, index) {
    if (!task || updatingTaskIds.value.has(task.id)) return;
    updatingTaskIds.value.add(task.id);
    try {
        if (task && task.id) {
            const uid = currentUser.value?.id ? Number(currentUser.value.id) : null;
            const url = uid ? `/api/v1/todos/${task.id}?user_id=${uid}` : `/api/v1/todos/${task.id}`;
            await axios.delete(url);
        }
        tasks.value.splice(index, 1);
        layoutRef.value?.triggerToast('Task deleted');
    } catch (err) {
        console.error('Failed to delete task:', err);
        layoutRef.value?.triggerToast('Failed to delete task');
    } finally {
        updatingTaskIds.value.delete(task.id);
    }
}
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: rgba(179, 25, 66, 0.1);
    border-radius: 9999px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(179, 25, 66, 0.6);
    border-radius: 9999px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: rgba(179, 25, 66, 0.9);
}
</style>
