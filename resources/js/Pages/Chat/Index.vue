<template>
    <AppLayout>
        <div class="mx-auto space-y-4 text-[#0A3161]">
            <header class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#0A3161]/15 bg-white p-5 shadow-[0_1px_2px_0_rgba(10,49,97,0.08)]">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-[#B31942]">Chat</h1>
                    <p class="mt-1 text-sm text-[#0A3161]/70">Private messages and group conversations</p>
                </div>
                <button
                    type="button"
                    :disabled="sending"
                    @click="newChatOpen = !newChatOpen"
                    class="rounded-xl bg-[#0A3161] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#0A3161] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ newChatOpen ? 'Close' : '+ New chat' }}
                </button>
            </header>

            <p v-if="errorMessage" role="alert" class="rounded-xl border border-[#B31942]/30 bg-[#FDF0F3] px-4 py-3 text-sm font-semibold text-[#B31942]">
                {{ errorMessage }}
            </p>
            <p v-if="realtimeMessage" role="status" class="rounded-xl border border-[#0A3161]/15 bg-white px-4 py-2 text-xs font-semibold text-[#0A3161]/70">
                {{ realtimeMessage }}
            </p>

            <div class="grid min-h-[min(70vh,720px)] grid-cols-1 overflow-hidden rounded-2xl border border-[#0A3161]/15 bg-white shadow-[0_1px_2px_0_rgba(10,49,97,0.08)] lg:h-[min(70vh,720px)] lg:min-h-[420px] lg:grid-cols-[320px_minmax(0,1fr)]">
                <aside class="flex min-h-[260px] min-w-0 flex-col border-b border-[#0A3161]/15 lg:min-h-0 lg:border-b-0 lg:border-r">
                    <div v-if="newChatOpen" class="space-y-3 border-b border-[#0A3161]/10 p-4">
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="chatType = 'direct'; selectedUserIds = []; selectedPeople = []"
                                :class="chatType === 'direct' ? activeTabClass : tabClass"
                            >Direct</button>
                            <button
                                type="button"
                                @click="chatType = 'group'; selectedUserIds = []; selectedPeople = []"
                                :class="chatType === 'group' ? activeTabClass : tabClass"
                            >Group</button>
                        </div>
                        <input
                            v-if="chatType === 'group'"
                            v-model="groupTitle"
                            maxlength="100"
                            aria-label="Group name (required)"
                            placeholder="Group name (required)"
                            class="w-full rounded-xl border border-[#0A3161]/20 px-3 py-2 text-sm outline-none focus:border-[#0A3161]"
                        >
                        <input
                            v-model="userSearch"
                            type="search"
                            placeholder="Search people..."
                            @input="scheduleUserSearch"
                            @keydown.enter.prevent="searchUsers"
                            class="w-full rounded-xl border border-[#0A3161]/20 px-3 py-2 text-sm outline-none focus:border-[#0A3161]"
                        >
                        <div v-if="chatType === 'group' && selectedPeople.length" class="flex flex-wrap gap-1.5">
                            <button
                                v-for="person in selectedPeople"
                                :key="person.id"
                                type="button"
                                @click="choosePerson(person)"
                                class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-[#EAF1F8] px-2.5 py-1 text-[11px] font-semibold text-[#0A3161] hover:bg-[#FDF0F3] hover:text-[#B31942]"
                                :aria-label="`Remove ${person.name} from group`"
                            >
                                <span class="max-w-40 truncate">{{ person.name }}</span>
                                <span aria-hidden="true">×</span>
                            </button>
                        </div>
                        <div
                            ref="usersList"
                            @scroll.passive="loadMoreUsersOnScroll"
                            class="max-h-44 space-y-1 overflow-y-auto"
                            aria-label="People results"
                        >
                            <p v-if="usersLoading && !users.length" class="px-2 py-4 text-center text-xs text-[#0A3161]/60">Loading people...</p>
                            <button
                                v-for="person in users"
                                :key="person.id"
                                type="button"
                                @click="choosePerson(person)"
                                :disabled="creating || sending"
                                class="flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left hover:bg-[#EAF1F8] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <img :src="person.profile_photo_url || '/user-placeholder.svg'" alt="" class="h-9 w-9 rounded-full border border-[#0A3161]/15 object-cover">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-bold text-[#0A3161]">{{ person.name }}</span>
                                    <span class="block truncate text-xs text-[#0A3161]/60">{{ person.email }}</span>
                                </span>
                                <span v-if="chatType === 'group'" class="text-xs font-bold text-[#B31942]">
                                    {{ selectedUserIds.includes(person.id) ? 'Selected' : 'Add' }}
                                </span>
                            </button>
                            <p v-if="!users.length && !usersLoading" class="px-2 py-3 text-sm text-[#0A3161]/60">
                                {{ userSearch ? 'No people match your search.' : 'No active users found.' }}
                            </p>
                            <p v-if="usersLoading && users.length" role="status" class="px-2 py-2 text-center text-[10px] text-[#0A3161]/50">Loading people...</p>
                        </div>
                        <div v-if="usersPagination.total" class="flex items-center justify-between gap-2">
                            <span class="text-[10px] text-[#0A3161]/55" role="status">
                                Showing {{ users.length }} of {{ usersPagination.total }} people
                            </span>
                            <span v-if="usersPagination.current_page < usersPagination.last_page" class="text-[10px] text-[#0A3161]/55">
                                Scroll to load more
                            </span>
                            <span v-else class="text-[10px] text-[#0A3161]/55">All loaded</span>
                        </div>
                        <button
                            v-if="chatType === 'group'"
                            type="button"
                            :disabled="selectedUserIds.length < 2 || !groupTitle.trim() || creating || sending"
                            @click="createGroup"
                            class="w-full rounded-xl bg-[#0A3161] px-3 py-2.5 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            {{ creating ? 'Creating...' : `Create group (${selectedUserIds.length} selected)` }}
                        </button>
                        <p v-if="chatType === 'group' && selectedUserIds.length < 2" class="text-xs text-[#0A3161]/60">
                            Select at least two other people.
                        </p>
                        <p v-else-if="chatType === 'group' && !groupTitle.trim()" class="text-xs font-medium text-[#B31942]" role="status">
                            Enter a group name above to enable creation.
                        </p>
                        <p v-else-if="chatType === 'group'" class="text-xs text-[#0A3161]/60" role="status">
                            Ready to create a group with you and {{ selectedUserIds.length }} selected people.
                        </p>
                    </div>

                    <div class="space-y-3 border-b border-[#0A3161]/10 px-4 py-3">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-extrabold text-[#B31942]">Conversations</h2>
                            <span class="rounded-full bg-[#EAF1F8] px-2 py-0.5 text-[10px] font-bold text-[#0A3161]">
                                {{ conversationPagination.total }}
                            </span>
                        </div>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#0A3161]/45" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"/>
                                <path stroke-linecap="round" d="m16 16 4 4"/>
                            </svg>
                            <input
                                v-model="conversationSearch"
                                type="search"
                                aria-label="Search conversations"
                                placeholder="Search conversations..."
                                @input="scheduleConversationSearch"
                                @keydown.enter.prevent="searchConversations"
                                class="w-full rounded-xl border border-[#0A3161]/15 bg-[#EAF1F8] py-2 pl-9 pr-9 text-sm text-[#0A3161] outline-none transition placeholder:text-[#0A3161]/40 focus:border-[#0A3161] focus:bg-white"
                            >
                            <button
                                v-if="conversationSearch"
                                type="button"
                                @click="clearConversationSearch"
                                class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md p-1 text-[#0A3161]/50 hover:bg-[#0A3161]/5 hover:text-[#0A3161]"
                                aria-label="Clear conversation search"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="flex-1 overflow-y-auto">
                        <p v-if="conversationsLoading && !conversations.length" class="p-5 text-center text-sm text-[#0A3161]/60">
                            Loading conversations...
                        </p>
                        <button
                            v-for="conversation in conversations"
                            :key="conversation.id"
                            type="button"
                            :disabled="sending"
                            @click="selectConversation(conversation)"
                            :class="[
                                selectedConversation?.id === conversation.id
                                    ? (conversation.type === 'group'
                                        ? 'bg-[#DCE8F4] hover:bg-[#DCE8F4]'
                                        : 'bg-[#EAF1F8] hover:bg-[#EAF1F8]')
                                    : 'hover:bg-[#EAF1F8]',
                                'w-full border-b border-[#0A3161]/5 px-4 py-3 text-left',
                                Number(conversation.unread_count) > 0
                                    ? (selectedConversation?.id === conversation.id
                                        ? 'border-l-4 border-l-[#0A3161]'
                                        : 'border-l-4 border-l-[#B31942] bg-[#FDF0F3]/50')
                                    : '',
                                sending ? 'cursor-not-allowed opacity-60' : ''
                            ]"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm font-bold" :class="Number(conversation.unread_count) ? 'text-[#B31942]' : 'text-[#0A3161]'">{{ conversation.name }}</span>
                                <span class="flex shrink-0 items-center gap-2">
                                    <time
                                        v-if="conversation.last_message?.created_at || conversation.last_message_at"
                                        class="text-[10px] font-medium text-[#0A3161]/55"
                                        :datetime="conversation.last_message?.created_at || conversation.last_message_at"
                                    >{{ formatConversationTime(conversation.last_message?.created_at || conversation.last_message_at) }}</time>
                                    <span v-if="conversation.type === 'group'" class="rounded-full bg-[#EAF1F8] px-2 py-0.5 text-[10px] font-bold text-[#0A3161]">GROUP</span>
                                </span>
                            </div>
                            <div class="mt-1 flex items-center justify-between gap-2">
                                <p class="truncate text-xs" :class="Number(conversation.unread_count) ? 'font-bold text-[#0A3161]' : 'text-[#0A3161]/60'">
                                    {{ conversation.last_message?.body || (conversation.last_message?.attachments?.length ? 'Attachment' : `${conversation.participants.length} participants`) }}
                                </p>
                                <span
                                    v-if="Number(conversation.unread_count) > 0"
                                    class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#B31942] px-1.5 text-[10px] font-extrabold text-white"
                                    :aria-label="`${conversation.unread_count} unread messages`"
                                >{{ conversation.unread_count > 99 ? '99+' : conversation.unread_count }}</span>
                            </div>
                        </button>
                        <p v-if="conversationsLoading && conversations.length" role="status" class="px-4 py-2 text-center text-xs text-[#0A3161]/50">
                            Updating conversations...
                        </p>
                        <p v-else-if="!conversations.length && !loading" class="p-5 text-center text-sm text-[#0A3161]/60">
                            {{ conversationSearch ? `No conversations match "${conversationSearch}".` : 'No conversations yet. Start a chat above.' }}
                        </p>
                    </div>
                    <footer v-if="conversationPagination.total" class="flex items-center justify-between gap-2 border-t border-[#0A3161]/10 px-3 py-2.5">
                        <span class="text-[11px] font-medium text-[#0A3161]/60">
                            {{ conversationPagination.from }}–{{ conversationPagination.to }} of {{ conversationPagination.total }}
                        </span>
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                :disabled="conversationPagination.current_page <= 1 || conversationsLoading"
                                @click="loadConversations(conversationPagination.current_page - 1)"
                                class="rounded-lg border border-[#0A3161]/15 px-2.5 py-1.5 text-xs font-bold text-[#0A3161] transition hover:bg-[#EAF1F8] disabled:cursor-not-allowed disabled:opacity-40"
                            >Previous</button>
                            <span class="min-w-10 text-center text-[11px] font-semibold text-[#0A3161]/60">
                                {{ conversationPagination.current_page }}/{{ conversationPagination.last_page }}
                            </span>
                            <button
                                type="button"
                                :disabled="conversationPagination.current_page >= conversationPagination.last_page || conversationsLoading"
                                @click="loadConversations(conversationPagination.current_page + 1)"
                                class="rounded-lg border border-[#0A3161]/15 px-2.5 py-1.5 text-xs font-bold text-[#0A3161] transition hover:bg-[#EAF1F8] disabled:cursor-not-allowed disabled:opacity-40"
                            >Next</button>
                        </div>
                    </footer>
                </aside>

                <section class="flex min-h-[420px] min-w-0 flex-col lg:min-h-0">
                    <template v-if="selectedConversation">
                        <header class="flex items-start justify-between gap-3 border-b border-[#0A3161]/10 px-5 py-4">
                            <button
                                type="button"
                                @click="openConversationDetails"
                                class="flex min-w-0 flex-1 items-center gap-3 rounded-xl text-left outline-none transition hover:bg-[#EAF1F8] focus-visible:ring-2 focus-visible:ring-[#0A3161]/30"
                                :aria-label="selectedConversation.type === 'group' ? `View ${selectedConversation.participants.length} group members` : `View ${directConversationParticipant?.name || 'contact'} details`"
                            >
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full border border-[#0A3161]/15 bg-[#EAF1F8] text-[#0A3161]">
                                    <img
                                        v-if="selectedConversation.type === 'direct'"
                                        :src="directConversationParticipant?.profile_photo_url || '/user-placeholder.svg'"
                                        :alt="`${directConversationParticipant?.name || 'Contact'} profile`"
                                        class="h-full w-full object-cover"
                                    >
                                    <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m6-10a4 4 0 100-8 4 4 0 000 8zm7-3a4 4 0 010 8m5 5v-2a4 4 0 00-3-3.87"/>
                                    </svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate font-extrabold text-[#B31942]">{{ selectedConversation.name }}</span>
                                    <span class="mt-1 block truncate text-xs text-[#0A3161]/60">
                                        {{ selectedConversation.type === 'group'
                                            ? `${selectedConversation.participants.length} members · View members`
                                            : (directConversationParticipant?.email || 'View contact details') }}
                                    </span>
                                </span>
                            </button>
                            <div class="flex shrink-0 items-center gap-1">
                                <button
                                    v-if="canManageSelectedGroup"
                                    type="button"
                                    @click="openGroupManagement"
                                    class="rounded-lg p-2 text-[#0A3161]/60 transition hover:bg-[#EAF1F8] hover:text-[#0A3161]"
                                    title="Manage group"
                                    aria-label="Manage group members and name"
                                >
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.1 6.2 3.7 3.7M4 20l4.3-.9L19 8.4a2.1 2.1 0 0 0-3-3L5.3 16.1 4 20Z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 20h7"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    :disabled="deletingConversation"
                                    @click="requestDeleteConversation"
                                    class="rounded-lg p-2 text-[#0A3161]/50 transition hover:bg-[#FDF0F3] hover:text-[#B31942] disabled:opacity-50"
                                    title="Delete conversation for me"
                                    aria-label="Delete conversation for me"
                                >
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 6V4h8v2m-9 0 1 14h8l1-14M10 10v6m4-6v6"/>
                                    </svg>
                                </button>
                            </div>
                        </header>

                        <div class="flex flex-wrap items-center gap-2 border-b border-[#0A3161]/10 px-3 py-2.5 sm:px-4">
                            <div class="relative min-w-[160px] flex-1">
                                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#0A3161]/45" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"/>
                                    <path stroke-linecap="round" d="m16 16 4 4"/>
                                </svg>
                                <input
                                    v-model="messageSearch"
                                    type="search"
                                    aria-label="Search messages"
                                    placeholder="Search messages..."
                                    @input="scheduleMessageSearch"
                                    @keydown.enter.prevent="searchMessages"
                                    class="w-full rounded-lg border border-[#0A3161]/15 bg-[#EAF1F8] py-2 pl-9 pr-9 text-xs text-[#0A3161] outline-none transition placeholder:text-[#0A3161]/40 focus:border-[#0A3161] focus:bg-white"
                                >
                                <button
                                    v-if="messageSearch"
                                    type="button"
                                    @click="clearMessageSearch"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md p-1 text-[#0A3161]/50 hover:bg-[#0A3161]/5 hover:text-[#0A3161]"
                                    aria-label="Clear message search"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/>
                                    </svg>
                                </button>
                            </div>
                            <span class="min-w-16 text-center text-[10px] font-medium text-[#0A3161]/55" role="status">
                                {{ messagesLoading ? 'Loading...' : `${messagePagination.total} messages` }}
                            </span>
                            <template v-if="messagePagination.last_page > 1">
                                <button
                                    type="button"
                                    :disabled="messagePagination.current_page <= 1 || messagesLoading"
                                    @click="loadMessages(selectedConversation, messagePagination.current_page - 1)"
                                    class="rounded-lg border border-[#0A3161]/15 px-2.5 py-2 text-[10px] font-bold text-[#0A3161] transition hover:bg-[#EAF1F8] disabled:cursor-not-allowed disabled:opacity-40"
                                    title="Show newer messages"
                                >Newer</button>
                                <span class="min-w-8 text-center text-[10px] font-semibold text-[#0A3161]/55" aria-label="Message page">
                                    {{ messagePagination.current_page }}/{{ messagePagination.last_page }}
                                </span>
                                <button
                                    type="button"
                                    :disabled="messagePagination.current_page >= messagePagination.last_page || messagesLoading"
                                    @click="loadMessages(selectedConversation, messagePagination.current_page + 1)"
                                    class="rounded-lg border border-[#0A3161]/15 px-2.5 py-2 text-[10px] font-bold text-[#0A3161] transition hover:bg-[#EAF1F8] disabled:cursor-not-allowed disabled:opacity-40"
                                    title="Show older messages"
                                >Older</button>
                            </template>
                        </div>

                        <div ref="messageList" @scroll="updateScrollPosition" @click="openMessageMenuId = null" class="min-h-0 max-h-[55vh] flex-1 space-y-3 overflow-y-auto bg-[#EAF1F8] p-4 sm:p-6 lg:max-h-none">
                            <p v-if="messagesLoading && !messages.length" class="py-12 text-center text-sm text-[#0A3161]/60">Loading messages...</p>
                            <p v-else-if="!messages.length" class="py-12 text-center text-sm text-[#0A3161]/60">
                                {{ messageSearch ? `No messages match "${messageSearch}".` : 'Send the first message.' }}
                            </p>
                            <template v-for="(message, index) in messages" :key="message.id">
                                <div v-if="shouldShowDateDivider(index)" class="flex justify-center py-2">
                                    <span class="rounded-full border border-[#0A3161]/10 bg-white px-3 py-1 text-xs font-semibold text-[#0A3161]/70 shadow-[0_1px_2px_0_rgba(10,49,97,0.08)]">
                                        {{ formatDateDivider(message.created_at) }}
                                    </span>
                                </div>
                                <div :class="message.sender.id === currentUserId ? 'flex justify-end' : 'flex justify-start'">
                                    <article
                                        :class="[
                                            'group relative max-w-[85%] rounded-2xl px-4 py-3 shadow-[0_1px_2px_0_rgba(10,49,97,0.08)] sm:max-w-[70%]',
                                            message.sender.id === currentUserId ? 'rounded-br-sm bg-[#0A3161] pr-10 text-white' : 'rounded-bl-sm border border-[#0A3161]/10 bg-white text-[#0A3161]'
                                        ]"
                                    >
                                        <template v-if="message.sender.id === currentUserId && !message.deleted_at && editingMessageId !== message.id">
                                            <button
                                                type="button"
                                                :disabled="savingMessageId === message.id"
                                                @click.stop="toggleMessageMenu(message.id)"
                                                class="absolute right-1.5 top-1.5 rounded-lg p-1 text-white/70 transition hover:bg-white/15 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white disabled:opacity-40"
                                                :aria-expanded="openMessageMenuId === message.id"
                                                aria-label="Message options"
                                                title="Message options"
                                            >
                                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <circle cx="5" cy="12" r="1.8"/>
                                                    <circle cx="12" cy="12" r="1.8"/>
                                                    <circle cx="19" cy="12" r="1.8"/>
                                                </svg>
                                            </button>
                                            <div v-if="openMessageMenuId === message.id" @click.stop class="absolute right-1 top-10 z-30 w-48 overflow-hidden rounded-xl border border-[#0A3161]/15 bg-white p-1.5 text-[#0A3161] shadow-[0_12px_30px_-8px_rgba(10,49,97,0.22)]">
                                                <button
                                                    type="button"
                                                    :disabled="savingMessageId === message.id"
                                                    @click="openMessageMenuId = null; beginEdit(message)"
                                                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-semibold transition hover:bg-[#EAF1F8] disabled:opacity-50"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L8 18l-4 1 1-4 11.5-11.5z"/>
                                                    </svg>
                                                    Edit message
                                                </button>
                                                <button
                                                    type="button"
                                                    :disabled="savingMessageId === message.id"
                                                    @click="requestDeleteMessage(message)"
                                                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-semibold text-[#B31942] transition hover:bg-[#FDF0F3] disabled:opacity-50"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 6V4h8v2m-9 0 1 14h8l1-14M10 10v6m4-6v6"/>
                                                    </svg>
                                                    Delete message
                                                </button>
                                            </div>
                                        </template>
                                        <p v-if="message.sender.id !== currentUserId" class="mb-1 text-xs font-extrabold text-[#B31942]">{{ message.sender.name }}</p>
                                        <div v-if="editingMessageId === message.id" class="space-y-2">
                                            <textarea
                                                v-model="editDraft"
                                                rows="2"
                                                maxlength="4000"
                                                aria-label="Edit message"
                                                class="w-full min-w-48 resize-y rounded-lg border border-white/30 bg-white/10 px-2 py-1.5 text-sm text-inherit outline-none focus:border-white"
                                            ></textarea>
                                            <div class="flex justify-end gap-2">
                                                <button type="button" @click="cancelEdit" class="rounded px-2 py-1 text-xs font-bold hover:bg-white/10">Cancel</button>
                                                <button
                                                    type="button"
                                                    :disabled="!editDraft.trim() || savingMessageId === message.id"
                                                    @click="saveEdit(message)"
                                                    class="rounded bg-white/15 px-2 py-1 text-xs font-bold hover:bg-white/25 disabled:opacity-50"
                                                >Save</button>
                                            </div>
                                        </div>
                                        <p v-else-if="message.body" class="whitespace-pre-wrap break-words text-sm">{{ message.body }}</p>
                                        <div v-if="message.attachments?.length" class="mt-2 space-y-2">
                                            <div v-for="attachment in message.attachments" :key="attachment.id">
                                                <a
                                                    v-if="attachment.is_image"
                                                    :href="attachment.url"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="block overflow-hidden rounded-xl"
                                                    :aria-label="`Open image ${attachment.name}`"
                                                >
                                                    <img :src="attachment.url" :alt="attachment.name" class="max-h-60 max-w-full rounded-xl object-cover">
                                                </a>
                                                <a
                                                    v-else
                                                    :href="attachment.download_url"
                                                    class="flex min-w-48 items-center gap-3 rounded-xl px-3 py-2.5 transition"
                                                    :class="message.sender.id === currentUserId ? 'bg-white/10 text-white hover:bg-white/15' : 'bg-[#EAF1F8] text-[#0A3161] hover:bg-[#EAF1F8]'"
                                                >
                                                    <svg class="h-8 w-8 shrink-0 opacity-80" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h7l4.25 4.5v12A.75.75 0 0117.5 21h-10a.75.75 0 01-.75-.75v-15A1.5 1.5 0 018.25 3.75z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 4v5h4M9 14h6m-6 3h6"/>
                                                    </svg>
                                                    <span class="min-w-0 flex-1">
                                                        <span class="block truncate text-xs font-bold">{{ attachment.name }}</span>
                                                        <span class="mt-0.5 block text-[10px] opacity-70">{{ formatFileSize(attachment.size) }} · Download</span>
                                                    </span>
                                                </a>
                                            </div>
                                        </div>
                                        <div class="mt-1 flex items-center justify-end gap-1.5 text-[10px]">
                                            <span v-if="message.edited_at && !message.deleted_at" class="opacity-70">Edited</span>
                                            <time class="opacity-70">{{ formatTime(message.created_at) }}</time>
                                            <button
                                                v-if="Number(message.sender.id) === Number(currentUserId) && !message.deleted_at && messageReceiptDetails(message).recipients.length"
                                                type="button"
                                                @click.stop="openMessageReadDetails(message)"
                                                class="inline-flex max-w-48 items-center gap-1 text-white transition"
                                                :aria-label="messageReceiptLabel(message)"
                                                :title="messageReceiptLabel(message)"
                                            >
                                                <svg
                                                    class="h-4 w-4 shrink-0"
                                                    :class="messageReceiptDetails(message).seen.length === messageReceiptDetails(message).recipients.length ? 'receipt-tick--read' : 'receipt-tick--unread'"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    viewBox="0 0 16 16"
                                                    aria-hidden="true"
                                                >
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m2 8 4 4L14 3"/>
                                                </svg>
                                                <span class="truncate text-[9px] font-bold text-white">
                                                    {{ messageReceiptLabel(message) }}
                                                </span>
                                            </button>
                                        </div>
                                    </article>
                                </div>
                            </template>
                        </div>

                        <form @submit.prevent="sendMessage" class="space-y-2 border-t border-[#0A3161]/10 p-3 sm:p-4">
                            <div v-if="selectedAttachments.length" class="flex gap-2 overflow-x-auto pb-1">
                                <div
                                    v-for="(item, index) in selectedAttachments"
                                    :key="`${item.file.name}-${item.file.lastModified}-${index}`"
                                    class="relative w-28 shrink-0 overflow-hidden rounded-xl border border-[#0A3161]/10 bg-[#EAF1F8]"
                                >
                                    <img v-if="item.previewUrl" :src="item.previewUrl" :alt="item.file.name" class="h-20 w-full object-cover">
                                    <div v-else class="flex h-20 items-center justify-center bg-[#EAF1F8] text-[#0A3161]/70">
                                        <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h7l4.25 4.5v12A.75.75 0 0117.5 21h-10a.75.75 0 01-.75-.75v-15A1.5 1.5 0 018.25 3.75z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 4v5h4M9 14h6m-6 3h6"/>
                                        </svg>
                                    </div>
                                    <button
                                        type="button"
                                        :disabled="sending"
                                        @click="removeSelectedAttachment(index)"
                                        class="absolute right-1 top-1 rounded-full bg-[#0A3161]/70 p-1 text-white hover:bg-[#B31942] disabled:opacity-50"
                                        :aria-label="`Remove ${item.file.name}`"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/>
                                        </svg>
                                    </button>
                                    <div class="px-2 py-1.5">
                                        <p class="truncate text-[10px] font-semibold text-[#0A3161]" :title="item.file.name">{{ item.file.name }}</p>
                                        <p class="text-[10px] text-[#0A3161]/55">{{ formatFileSize(item.file.size) }}</p>
                                    </div>
                                </div>
                            </div>
                            <p v-if="attachmentError" role="alert" class="text-xs font-semibold text-[#B31942]">{{ attachmentError }}</p>
                            <div class="flex items-end gap-2">
                                <input
                                    ref="attachmentsInput"
                                    type="file"
                                    multiple
                                    class="hidden"
                                    @change="handleAttachmentSelection"
                                >
                                <button
                                    type="button"
                                    :disabled="sending || selectedAttachments.length >= 10"
                                    @click="openAttachmentPicker"
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#0A3161]/15 text-[#0A3161]/70 transition hover:bg-[#EAF1F8] hover:text-[#0A3161] disabled:cursor-not-allowed disabled:opacity-40"
                                    aria-label="Attach files"
                                    title="Attach up to 10 files, 10 MB each"
                                >
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21.44 11.05-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.82-2.82l8.48-8.48"/>
                                    </svg>
                                </button>
                                <textarea
                                    v-model="draft"
                                    rows="1"
                                    maxlength="4000"
                                    placeholder="Write a message..."
                                    aria-label="Message"
                                    :disabled="sending"
                                    @keydown.enter.exact.prevent="sendMessage"
                                    class="max-h-36 min-h-11 flex-1 resize-y rounded-xl border border-[#0A3161]/20 px-3 py-2.5 text-sm text-[#0A3161] outline-none focus:border-[#0A3161] disabled:bg-[#EAF1F8]"
                                ></textarea>
                                <button
                                    type="submit"
                                    :disabled="(!draft.trim() && !selectedAttachments.length) || sending"
                                    class="h-11 shrink-0 rounded-xl bg-[#0A3161] px-5 text-sm font-bold text-white transition hover:bg-[#0A3161] disabled:cursor-not-allowed disabled:opacity-40"
                                >
                                    {{ sending ? 'Sending...' : 'Send' }}
                                </button>
                            </div>
                            <p class="text-right text-[10px] text-[#0A3161]/50">Up to 10 files · 10 MB each</p>
                        </form>
                    </template>
                    <div v-else class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                        <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-[#EAF1F8] text-[#0A3161]">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.4 8.4 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.4 8.4 0 01-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 01-.9-3.8A8.5 8.5 0 018.7 3.9a8.4 8.4 0 013.8-.9h.5a8.5 8.5 0 018 8v.5z"></path>
                            </svg>
                        </div>
                        <h2 class="text-lg font-extrabold text-[#B31942]">Your conversations</h2>
                        <p class="mt-1 max-w-sm text-sm text-[#0A3161]/60">Select a chat or start a direct message or group conversation.</p>
                    </div>
                </section>
            </div>
        </div>
        <Teleport to="body">
            <div
                v-if="messageReadDetails"
                class="fixed inset-0 z-[90] flex items-center justify-center bg-[#0A3161]/55 p-4 backdrop-blur-[2px]"
                @click.self="messageReadDetails = null"
                @keydown.esc.stop.prevent="messageReadDetails = null"
                tabindex="-1"
            >
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="message-read-details-title"
                    class="w-full max-w-md overflow-hidden rounded-2xl border border-[#0A3161]/15 bg-white shadow-[0_24px_80px_-20px_rgba(10,49,97,0.32)]"
                >
                    <header class="flex items-start justify-between gap-4 border-b border-[#0A3161]/10 bg-[#EAF1F8]/60 px-5 py-4">
                        <div>
                            <h2 id="message-read-details-title" class="text-lg font-extrabold text-[#B31942]">Message info</h2>
                            <p class="mt-1 text-xs text-[#0A3161]/65">Read status for conversation members</p>
                        </div>
                        <button
                            type="button"
                            @click="messageReadDetails = null"
                            class="rounded-lg p-2 text-[#0A3161]/60 hover:bg-white hover:text-[#0A3161]"
                            aria-label="Close message info"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/>
                            </svg>
                        </button>
                    </header>
                    <ul class="max-h-80 divide-y divide-[#0A3161]/10 overflow-y-auto px-5">
                        <li
                            v-for="member in messageReceiptDetails(messageReadDetails).recipients"
                            :key="member.id"
                            class="flex items-center gap-3 py-3"
                        >
                            <img :src="member.profile_photo_url || '/user-placeholder.svg'" :alt="`${member.name} profile`" class="h-10 w-10 rounded-full border border-[#0A3161]/10 object-cover">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-bold text-[#0A3161]">{{ member.name }}</span>
                                <span class="block truncate text-xs text-[#0A3161]/55">{{ member.email }}</span>
                            </span>
                            <span
                                class="text-xs font-bold"
                                :class="Number(member.last_read_message_id || 0) >= Number(messageReadDetails.id) ? 'text-[#0A3161]' : 'text-[#B31942]'"
                            >
                                {{ Number(member.last_read_message_id || 0) >= Number(messageReadDetails.id) ? 'Seen' : 'Not seen' }}
                            </span>
                        </li>
                    </ul>
                </section>
            </div>
        </Teleport>

        <Teleport to="body">
            <div
                v-if="conversationDetailsOpen"
                class="fixed inset-0 z-[90] flex items-center justify-center bg-[#0A3161]/55 p-4 backdrop-blur-[2px]"
                @click.self="closeConversationDetails"
                @keydown.esc.stop.prevent="closeConversationDetails"
                tabindex="-1"
            >
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="conversation-details-title"
                    class="w-full max-w-2xl overflow-hidden rounded-2xl border border-[#0A3161]/15 bg-white shadow-[0_24px_80px_-20px_rgba(10,49,97,0.32)]"
                >
                    <header class="flex items-start justify-between gap-4 border-b border-[#0A3161]/10 bg-[#EAF1F8]/60 px-5 py-4 sm:px-6">
                        <div>
                            <h2 id="conversation-details-title" class="text-lg font-extrabold text-[#B31942]">
                                {{ selectedConversation?.type === 'group' ? 'Group members' : 'Contact details' }}
                            </h2>
                            <p v-if="selectedConversation?.type === 'group'" class="mt-1 text-xs text-[#0A3161]/65">
                                {{ selectedConversation.participants.length }} total members
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="closeConversationDetails"
                            class="rounded-lg p-2 text-[#0A3161]/60 hover:bg-white hover:text-[#0A3161]"
                            aria-label="Close conversation details"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/>
                            </svg>
                        </button>
                    </header>
                    <div class="grid gap-4 p-5 sm:p-6" :class="selectedConversation?.type === 'group' ? 'sm:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]' : ''">
                        <ul
                            v-if="selectedConversation?.type === 'group'"
                            class="max-h-80 space-y-1 overflow-y-auto rounded-xl border border-[#0A3161]/10 p-1"
                            aria-label="Group members"
                        >
                            <li v-for="member in selectedConversation.participants" :key="member.id">
                                <button
                                    type="button"
                                    @click="selectConversationProfile(member)"
                                    class="flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-left transition hover:bg-[#EAF1F8]"
                                    :class="Number(selectedProfileUser?.id) === Number(member.id) ? 'bg-[#EAF1F8]' : ''"
                                >
                                    <img :src="member.profile_photo_url || '/user-placeholder.svg'" :alt="`${member.name} profile`" class="h-10 w-10 rounded-full border border-[#0A3161]/10 object-cover">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-bold text-[#0A3161]">
                                            {{ member.name }}{{ Number(member.id) === Number(currentUserId) ? ' (you)' : '' }}
                                        </span>
                                        <span class="block truncate text-xs text-[#0A3161]/60">{{ member.email }}</span>
                                    </span>
                                </button>
                            </li>
                        </ul>
                        <section
                            v-if="selectedProfileUser"
                            class="flex min-h-56 flex-col items-center justify-center rounded-xl border border-[#0A3161]/10 bg-white p-5 text-center"
                        >
                            <img
                                :src="selectedProfileUser.profile_photo_url || '/user-placeholder.svg'"
                                :alt="`${selectedProfileUser.name} profile`"
                                class="h-24 w-24 rounded-full border-2 border-[#0A3161]/15 object-cover"
                            >
                            <h3 class="mt-4 text-lg font-extrabold text-[#0A3161]">{{ selectedProfileUser.name }}</h3>
                            <a
                                :href="`mailto:${selectedProfileUser.email}`"
                                class="mt-1 break-all text-sm font-medium text-[#0A3161]/70 hover:text-[#B31942]"
                            >{{ selectedProfileUser.email }}</a>
                            <span v-if="selectedProfileUser.role" class="mt-3 rounded-full bg-[#EAF1F8] px-3 py-1 text-xs font-bold capitalize text-[#0A3161]">
                                {{ selectedProfileUser.role }}
                            </span>
                        </section>
                        <p v-else class="rounded-xl border border-dashed border-[#0A3161]/20 px-4 py-8 text-center text-sm text-[#0A3161]/60">
                            Contact details are unavailable.
                        </p>
                    </div>
                </section>
            </div>
        </Teleport>

        <Teleport to="body">
            <div
                v-if="groupManagementOpen"
                class="fixed inset-0 z-[80] flex items-center justify-center bg-[#0A3161]/55 p-4 backdrop-blur-[2px]"
                @click.self="closeGroupManagement"
                @keydown.esc.stop.prevent="closeGroupManagement"
                tabindex="-1"
            >
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="group-management-title"
                    class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl border border-[#0A3161]/15 bg-white shadow-[0_24px_80px_-20px_rgba(10,49,97,0.32)]"
                >
                    <header class="flex items-start justify-between gap-4 border-b border-[#0A3161]/10 bg-[#EAF1F8]/60 px-5 py-4 sm:px-6">
                        <div>
                            <h2 id="group-management-title" class="text-lg font-extrabold text-[#B31942]">Manage group</h2>
                            <p class="mt-1 text-xs text-[#0A3161]/65">Rename the group, add members, or remove people.</p>
                        </div>
                        <button
                            type="button"
                            @click="closeGroupManagement"
                            class="rounded-lg p-2 text-[#0A3161]/60 hover:bg-white hover:text-[#0A3161]"
                            aria-label="Close group management"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/>
                            </svg>
                        </button>
                    </header>

                    <div class="space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                        <p v-if="groupManagementError" class="rounded-xl bg-[#FDF0F3] px-3 py-2 text-sm font-medium text-[#B31942]" role="alert">
                            {{ groupManagementError }}
                        </p>

                        <form @submit.prevent="renameSelectedGroup" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                            <label class="min-w-0 flex-1 text-xs font-bold text-[#0A3161]">
                                Group name
                                <input
                                    v-model="groupTitleDraft"
                                    type="text"
                                    maxlength="100"
                                    class="mt-1.5 w-full rounded-xl border border-[#0A3161]/20 px-3 py-2.5 text-sm font-medium outline-none focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/10"
                                >
                            </label>
                            <button
                                type="submit"
                                :disabled="groupManagementSaving || !groupTitleDraft.trim() || groupTitleDraft.trim() === selectedConversation?.title"
                                class="rounded-xl bg-[#0A3161] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#0A3161] disabled:cursor-not-allowed disabled:opacity-45"
                            >
                                {{ groupManagementSaving ? 'Saving...' : 'Save name' }}
                            </button>
                        </form>

                        <section>
                            <h3 class="mb-2 text-sm font-extrabold text-[#B31942]">
                                Members <span class="font-semibold text-[#0A3161]/55">({{ selectedConversation?.participants.length || 0 }})</span>
                            </h3>
                            <ul class="max-h-48 divide-y divide-[#0A3161]/10 overflow-y-auto rounded-xl border border-[#0A3161]/10">
                                <li
                                    v-for="member in selectedConversation?.participants || []"
                                    :key="member.id"
                                    class="flex items-center gap-3 px-3 py-2.5"
                                >
                                    <button
                                        type="button"
                                        @click="openUserProfile(member)"
                                        class="flex min-w-0 flex-1 items-center gap-3 rounded-lg text-left hover:bg-[#EAF1F8]"
                                    >
                                        <img :src="member.profile_photo_url || '/user-placeholder.svg'" :alt="`${member.name} profile`" class="h-9 w-9 rounded-full border border-[#0A3161]/10 object-cover">
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-bold text-[#0A3161]">
                                                {{ member.name }}{{ Number(member.id) === Number(currentUserId) ? ' (you)' : '' }}
                                            </span>
                                            <span class="block truncate text-xs text-[#0A3161]/55">{{ member.email }}</span>
                                        </span>
                                    </button>
                                    <button
                                        v-if="Number(member.id) !== Number(currentUserId)"
                                        type="button"
                                        :disabled="groupManagementSaving"
                                        @click="requestRemoveGroupMember(member)"
                                        class="rounded-lg border border-[#B31942]/20 px-2.5 py-1.5 text-xs font-bold text-[#B31942] hover:bg-[#FDF0F3] disabled:opacity-45"
                                    >
                                        Remove
                                    </button>
                                </li>
                            </ul>
                        </section>

                        <section>
                            <label for="group-member-search" class="mb-1.5 block text-sm font-extrabold text-[#0A3161]">Add a member</label>
                            <input
                                id="group-member-search"
                                v-model="groupMemberSearch"
                                type="search"
                                placeholder="Search active people..."
                                @input="scheduleGroupMemberSearch"
                                @keydown.enter.prevent="searchGroupMemberCandidates"
                                class="mb-2 w-full rounded-xl border border-[#0A3161]/20 px-3 py-2.5 text-sm outline-none focus:border-[#0A3161]"
                            >
                            <div
                                ref="groupCandidatesList"
                                @scroll.passive="loadMoreGroupCandidatesOnScroll"
                                class="max-h-48 space-y-1 overflow-y-auto rounded-xl border border-[#0A3161]/10 p-1"
                                aria-label="People available to add"
                            >
                                <p v-if="groupCandidatesLoading && !groupCandidates.length" class="px-3 py-4 text-center text-xs text-[#0A3161]/60">Loading people...</p>
                                <div
                                    v-for="person in groupCandidates"
                                    :key="person.id"
                                    class="flex items-center gap-3 rounded-lg px-2 py-2"
                                >
                                    <img :src="person.profile_photo_url || '/user-placeholder.svg'" alt="" class="h-8 w-8 rounded-full border border-[#0A3161]/10 object-cover">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-xs font-bold text-[#0A3161]">{{ person.name }}</span>
                                        <span class="block truncate text-[11px] text-[#0A3161]/55">{{ person.email }}</span>
                                    </span>
                                    <button
                                        type="button"
                                        :disabled="groupManagementSaving || isGroupMember(person.id)"
                                        @click="addGroupMember(person)"
                                        class="rounded-lg px-2.5 py-1.5 text-xs font-bold transition"
                                        :class="isGroupMember(person.id) ? 'bg-[#EAF1F8] text-[#0A3161]/50' : 'bg-[#0A3161] text-white hover:bg-[#0A3161] disabled:opacity-45'"
                                    >
                                        {{ isGroupMember(person.id) ? 'Added' : 'Add' }}
                                    </button>
                                </div>
                                <p v-if="!groupCandidates.length && !groupCandidatesLoading" class="px-3 py-4 text-center text-xs text-[#0A3161]/60">
                                    {{ groupMemberSearch ? 'No people match your search.' : 'No active people available.' }}
                                </p>
                                <p v-if="groupCandidatesLoading && groupCandidates.length" class="px-3 py-2 text-center text-[11px] text-[#0A3161]/55" role="status">Loading people...</p>
                            </div>
                            <p v-if="groupCandidatePagination.total" class="mt-1.5 text-[11px] text-[#0A3161]/55" role="status">
                                Showing {{ groupCandidates.length }} of {{ groupCandidatePagination.total }} people<span v-if="groupCandidatePagination.current_page < groupCandidatePagination.last_page"> · Scroll to load more</span>
                            </p>
                        </section>
                    </div>
                </section>
            </div>
        </Teleport>

        <Teleport to="body">
            <div
                v-if="deleteConfirmation"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-[#0A3161]/55 p-4 backdrop-blur-[2px]"
                @click.self="closeDeleteConfirmation"
                @keydown.esc.stop.prevent="closeDeleteConfirmation"
                tabindex="-1"
            >
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="chat-delete-title"
                    class="w-full max-w-md overflow-hidden rounded-2xl border border-[#0A3161]/15 bg-white shadow-[0_24px_80px_-20px_rgba(10,49,97,0.32)]"
                >
                    <header class="flex items-start gap-4 border-b border-[#0A3161]/10 bg-gradient-to-r from-[#FDF0F3] to-white px-5 py-5 sm:px-6">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#B31942]/10 text-[#B31942]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 6V4h8v2m-9 0 1 14h8l1-14M10 10v6m4-6v6"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 id="chat-delete-title" class="text-base font-extrabold text-[#B31942]">
                                {{ deleteConfirmation.type === 'message'
                                    ? 'Delete this message?'
                                    : deleteConfirmation.type === 'groupMember'
                                        ? 'Remove this group member?'
                                        : 'Delete this conversation for you?' }}
                            </h2>
                            <p class="mt-1 text-sm leading-5 text-[#0A3161]/80">
                                {{ deleteConfirmation.type === 'message'
                                    ? 'This message will be deleted for everyone in this conversation.'
                                    : deleteConfirmation.type === 'groupMember'
                                        ? `${deleteConfirmation.member.name} will no longer be able to access this group.`
                                        : 'It will be removed only from your conversation list. Other participants will keep their conversation and messages.' }}
                            </p>
                        </div>
                    </header>
                    <footer class="flex flex-col-reverse gap-2 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button
                            type="button"
                            id="chat-delete-cancel"
                            :disabled="confirmingDelete"
                            @click="closeDeleteConfirmation"
                            class="rounded-xl border border-[#0A3161]/20 px-4 py-2.5 text-sm font-bold text-[#0A3161] transition hover:bg-[#EAF1F8] disabled:opacity-50"
                        >Cancel</button>
                        <button
                            type="button"
                            :disabled="confirmingDelete"
                            @click="confirmDelete"
                            class="rounded-xl bg-[#B31942] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#B31942] disabled:cursor-not-allowed disabled:opacity-60"
                        >{{ confirmingDelete
                            ? 'Working...'
                            : deleteConfirmation.type === 'message'
                                ? 'Delete for everyone'
                                : deleteConfirmation.type === 'groupMember'
                                    ? 'Remove member'
                                    : 'Delete for me' }}</button>
                    </footer>
                </section>
            </div>
        </Teleport>
    </AppLayout>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '../../Layouts/AppLayout.vue';

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);
const currentUserRole = computed(() => String(page.props.auth?.user?.role || '').toLowerCase());
const conversations = ref([]);
const users = ref([]);
const usersPagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 20,
    total: 0,
    from: null,
    to: null,
});
const usersLoading = ref(false);
const selectedConversation = ref(null);
const directConversationParticipant = computed(() => selectedConversation.value?.type === 'direct'
    ? selectedConversation.value.participants?.find((participant) => Number(participant.id) !== Number(currentUserId.value))
        || selectedConversation.value.participants?.[0]
        || null
    : null);
const canManageSelectedGroup = computed(() => selectedConversation.value?.type === 'group'
    && (Number(selectedConversation.value.created_by) === Number(currentUserId.value) || currentUserRole.value === 'admin'));
const conversationDetailsOpen = ref(false);
const selectedProfileUser = ref(null);
const pendingReadIds = new Map();
const messages = ref([]);
const usersList = ref(null);
const groupCandidatesList = ref(null);
const groupManagementOpen = ref(false);
const groupManagementSaving = ref(false);
const groupManagementError = ref('');
const groupTitleDraft = ref('');
const groupMemberSearch = ref('');
const groupCandidates = ref([]);
const groupCandidatesLoading = ref(false);
const groupCandidatePagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 20,
    total: 0,
});
const messageSearch = ref('');
const messagePagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 50,
    total: 0,
    from: null,
    to: null,
});
const messagesLoading = ref(false);
const draft = ref('');
const attachmentsInput = ref(null);
const selectedAttachments = ref([]);
const attachmentError = ref('');
const userSearch = ref('');
const groupTitle = ref('');
const selectedUserIds = ref([]);
const selectedPeople = ref([]);
const chatType = ref('direct');
const newChatOpen = ref(false);
const conversationSearch = ref('');
const conversationPagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 20,
    total: 0,
    from: null,
    to: null,
});
const loading = ref(true);
const conversationsLoading = ref(false);
const creating = ref(false);
const sending = ref(false);
const deletingConversation = ref(false);
const deleteConfirmation = ref(null);
const messageReadDetails = ref(null);
const confirmingDelete = ref(false);
const errorMessage = ref('');
const realtimeMessage = ref('');
const messageList = ref(null);
const editingMessageId = ref(null);
const editDraft = ref('');
const savingMessageId = ref(null);
const openMessageMenuId = ref(null);
const shouldStickToBottom = ref(true);
const tabClass = 'flex-1 rounded-lg px-3 py-2 text-xs font-bold text-[#0A3161] hover:bg-[#EAF1F8]';
const activeTabClass = `${tabClass} bg-[#0A3161] text-white hover:bg-[#0A3161]`;
const maximumAttachmentCount = 10;
const maximumAttachmentSize = 10 * 1024 * 1024;
let currentRequest = 0;
let conversationLoadRequest = 0;
let usersLoadRequest = 0;
let groupCandidatesRequest = 0;
let userSearchTimer = null;
let groupMemberSearchTimer = null;
let conversationSearchTimer = null;
let messageSearchTimer = null;
let hasRealtimeConnected = false;
let initialLoadFinished = false;
let recoverAfterInitialLoad = false;
let connectionStateHandler = null;

function errorText(error) {
    return error.response?.data?.message || 'Unable to complete that chat request. Please try again.';
}

function openAttachmentPicker() {
    if (!sending.value && selectedAttachments.value.length < maximumAttachmentCount) {
        attachmentsInput.value?.click();
    }
}

function handleAttachmentSelection(event) {
    const files = Array.from(event.target.files || []);
    event.target.value = '';
    if (!files.length) return;

    const accepted = [];
    const errors = [];
    let hitCountLimit = false;
    for (const file of files) {
        if (file.size > maximumAttachmentSize) {
            errors.push(`${file.name} is larger than 10 MB.`);
            continue;
        }
        if (selectedAttachments.value.length + accepted.length >= maximumAttachmentCount) {
            hitCountLimit = true;
            continue;
        }
        const isImage = file.type.startsWith('image/') && file.type !== 'image/svg+xml';
        accepted.push({
            file,
            previewUrl: isImage ? URL.createObjectURL(file) : null,
        });
    }
    if (hitCountLimit) errors.push('A message can contain up to 10 files.');
    selectedAttachments.value = [...selectedAttachments.value, ...accepted];
    attachmentError.value = errors.join(' ');
}

function removeSelectedAttachment(index) {
    const [removed] = selectedAttachments.value.splice(index, 1);
    if (removed?.previewUrl) URL.revokeObjectURL(removed.previewUrl);
    attachmentError.value = '';
}

function clearSelectedAttachments() {
    selectedAttachments.value.forEach((item) => {
        if (item.previewUrl) URL.revokeObjectURL(item.previewUrl);
    });
    selectedAttachments.value = [];
    attachmentError.value = '';
}

function formatFileSize(size) {
    if (size < 1024) return `${size} B`;
    if (size < 1024 * 1024) return `${Math.round(size / 1024)} KB`;
    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
}

function scheduleUserSearch() {
    clearTimeout(userSearchTimer);
    userSearchTimer = setTimeout(() => loadUsers(1), 300);
}

function searchUsers() {
    clearTimeout(userSearchTimer);
    loadUsers(1);
}

async function loadUsers(pageNumber = 1) {
    if (pageNumber > 1 && usersLoading.value) return;

    const requestId = ++usersLoadRequest;
    usersLoading.value = true;
    try {
        const response = await axios.get('/api/v1/chat/users', {
            params: {
                page: pageNumber,
                per_page: usersPagination.value.per_page,
                ...(userSearch.value.trim() ? { search: userSearch.value.trim() } : {}),
            },
        });
        if (requestId !== usersLoadRequest) return;
        const pageUsers = response.data.data || [];
        if (pageNumber === 1) {
            users.value = pageUsers;
            if (usersList.value) usersList.value.scrollTop = 0;
        } else {
            const existingIds = new Set(users.value.map((person) => Number(person.id)));
            users.value = [
                ...users.value,
                ...pageUsers.filter((person) => !existingIds.has(Number(person.id))),
            ];
        }
        usersPagination.value = response.data.pagination;
    } catch (error) {
        if (requestId === usersLoadRequest) errorMessage.value = errorText(error);
    } finally {
        if (requestId === usersLoadRequest) usersLoading.value = false;
    }
}

function loadMoreUsersOnScroll(event) {
    const list = event.currentTarget;
    const isNearBottom = list.scrollHeight - list.scrollTop - list.clientHeight <= 40;
    if (
        isNearBottom
        && !usersLoading.value
        && usersPagination.value.current_page < usersPagination.value.last_page
    ) {
        loadUsers(usersPagination.value.current_page + 1);
    }
}

function openGroupManagement() {
    if (!canManageSelectedGroup.value || !selectedConversation.value) return;
    groupManagementError.value = '';
    groupTitleDraft.value = selectedConversation.value.title || '';
    groupMemberSearch.value = '';
    groupCandidates.value = [];
    groupCandidatePagination.value = {
        current_page: 1,
        last_page: 1,
        per_page: 20,
        total: 0,
    };
    groupManagementOpen.value = true;
    loadGroupCandidates(1);
}

function openConversationDetails() {
    const conversation = selectedConversation.value;
    if (!conversation) return;

    const participants = conversation.participants || [];
    selectedProfileUser.value = participants.find(
        (participant) => Number(participant.id) !== Number(currentUserId.value)
    ) || participants[0] || null;
    conversationDetailsOpen.value = true;
}

function selectConversationProfile(participant) {
    selectedProfileUser.value = participant;
}

function openUserProfile(participant) {
    selectedProfileUser.value = participant;
    conversationDetailsOpen.value = true;
}

function closeConversationDetails() {
    conversationDetailsOpen.value = false;
}

function closeGroupManagement() {
    if (groupManagementSaving.value) return;
    clearTimeout(groupMemberSearchTimer);
    groupCandidatesRequest++;
    groupManagementOpen.value = false;
}

function scheduleGroupMemberSearch() {
    clearTimeout(groupMemberSearchTimer);
    groupMemberSearchTimer = setTimeout(() => loadGroupCandidates(1), 300);
}

function searchGroupMemberCandidates() {
    clearTimeout(groupMemberSearchTimer);
    loadGroupCandidates(1);
}

async function loadGroupCandidates(pageNumber = 1) {
    if (pageNumber > 1 && groupCandidatesLoading.value) return;

    const requestId = ++groupCandidatesRequest;
    groupCandidatesLoading.value = true;
    groupManagementError.value = '';
    try {
        const response = await axios.get('/api/v1/chat/users', {
            params: {
                page: pageNumber,
                per_page: groupCandidatePagination.value.per_page,
                ...(groupMemberSearch.value.trim() ? { search: groupMemberSearch.value.trim() } : {}),
            },
        });
        if (requestId !== groupCandidatesRequest) return;
        const pageUsers = response.data.data || [];
        if (pageNumber === 1) {
            groupCandidates.value = pageUsers;
            if (groupCandidatesList.value) groupCandidatesList.value.scrollTop = 0;
        } else {
            const existingIds = new Set(groupCandidates.value.map((person) => Number(person.id)));
            groupCandidates.value = [
                ...groupCandidates.value,
                ...pageUsers.filter((person) => !existingIds.has(Number(person.id))),
            ];
        }
        groupCandidatePagination.value = response.data.pagination;
    } catch (error) {
        if (requestId === groupCandidatesRequest) groupManagementError.value = errorText(error);
    } finally {
        if (requestId === groupCandidatesRequest) groupCandidatesLoading.value = false;
    }
}

function loadMoreGroupCandidatesOnScroll(event) {
    const list = event.currentTarget;
    const isNearBottom = list.scrollHeight - list.scrollTop - list.clientHeight <= 40;
    if (
        isNearBottom
        && !groupCandidatesLoading.value
        && groupCandidatePagination.value.current_page < groupCandidatePagination.value.last_page
    ) {
        loadGroupCandidates(groupCandidatePagination.value.current_page + 1);
    }
}

function isGroupMember(userId) {
    return selectedConversation.value?.participants.some(
        (member) => Number(member.id) === Number(userId)
    ) || false;
}

function replaceSelectedConversation(conversation) {
    selectedConversation.value = conversation;
    const index = conversations.value.findIndex((item) => Number(item.id) === Number(conversation.id));
    if (index >= 0) {
        const updated = [...conversations.value];
        updated[index] = conversation;
        conversations.value = updated;
    }
}

async function renameSelectedGroup() {
    const conversation = selectedConversation.value;
    const title = groupTitleDraft.value.trim();
    if (!canManageSelectedGroup.value || !conversation || !title || groupManagementSaving.value) return;

    groupManagementSaving.value = true;
    groupManagementError.value = '';
    try {
        const response = await axios.patch(`/api/v1/chat/conversations/${conversation.id}`, { title });
        replaceSelectedConversation(response.data.data);
        groupTitleDraft.value = response.data.data.title;
        await loadConversations(conversationPagination.value.current_page);
    } catch (error) {
        groupManagementError.value = errorText(error);
    } finally {
        groupManagementSaving.value = false;
    }
}

async function addGroupMember(person) {
    const conversation = selectedConversation.value;
    if (!canManageSelectedGroup.value || !conversation || groupManagementSaving.value || isGroupMember(person.id)) return;

    groupManagementSaving.value = true;
    groupManagementError.value = '';
    try {
        const response = await axios.post(`/api/v1/chat/conversations/${conversation.id}/participants`, {
            user_id: person.id,
        });
        replaceSelectedConversation(response.data.data);
        await loadConversations(conversationPagination.value.current_page);
    } catch (error) {
        groupManagementError.value = errorText(error);
    } finally {
        groupManagementSaving.value = false;
    }
}

function requestRemoveGroupMember(member) {
    const conversation = selectedConversation.value;
    if (!canManageSelectedGroup.value || !conversation || groupManagementSaving.value) return;
    deleteConfirmation.value = {
        type: 'groupMember',
        conversationId: conversation.id,
        member,
    };
    focusDeleteConfirmation();
}

async function removeGroupMember(conversationId, member) {
    if (groupManagementSaving.value) return;
    groupManagementSaving.value = true;
    groupManagementError.value = '';
    try {
        const response = await axios.delete(
            `/api/v1/chat/conversations/${conversationId}/participants/${member.id}`
        );
        if (Number(member.id) === Number(currentUserId.value)) {
            groupManagementOpen.value = false;
            removeConversation(conversationId);
        } else {
            replaceSelectedConversation(response.data.data);
        }
        await loadConversations(conversationPagination.value.current_page);
    } catch (error) {
        groupManagementError.value = errorText(error);
    } finally {
        groupManagementSaving.value = false;
    }
}

function scheduleConversationSearch() {
    clearTimeout(conversationSearchTimer);
    conversationSearchTimer = setTimeout(() => loadConversations(1), 300);
}

function searchConversations() {
    clearTimeout(conversationSearchTimer);
    loadConversations(1);
}

function clearConversationSearch() {
    clearTimeout(conversationSearchTimer);
    conversationSearch.value = '';
    loadConversations(1);
}

async function loadConversations(pageNumber = 1) {
    const requestId = ++conversationLoadRequest;
    conversationsLoading.value = true;
    try {
        const response = await axios.get('/api/v1/chat/conversations', {
            params: {
                page: pageNumber,
                per_page: conversationPagination.value.per_page,
                ...(conversationSearch.value.trim() ? { search: conversationSearch.value.trim() } : {}),
            },
        });
        if (requestId !== conversationLoadRequest) return;
        conversations.value = response.data.data;
        conversationPagination.value = response.data.pagination;
        if (selectedConversation.value) {
            const refreshed = conversations.value.find((conversation) => conversation.id === selectedConversation.value.id);
            if (refreshed) {
                selectedConversation.value = refreshed;
            }
        }
    } catch (error) {
        if (requestId === conversationLoadRequest) errorMessage.value = errorText(error);
    } finally {
        if (requestId === conversationLoadRequest) {
            loading.value = false;
            conversationsLoading.value = false;
        }
    }
}

async function selectConversation(conversation) {
    if (!sending.value && selectedConversation.value?.id !== conversation.id) {
        clearSelectedAttachments();
    }
    clearTimeout(messageSearchTimer);
    selectedConversation.value = conversation;
    messages.value = [];
    messageSearch.value = '';
    messagePagination.value = {
        current_page: 1,
        last_page: 1,
        per_page: 50,
        total: 0,
        from: null,
        to: null,
    };
    openMessageMenuId.value = null;
    editingMessageId.value = null;
    editDraft.value = '';
    await loadMessages(conversation, 1);
}

function scheduleMessageSearch() {
    clearTimeout(messageSearchTimer);
    messageSearchTimer = setTimeout(() => loadMessages(selectedConversation.value, 1), 300);
}

function searchMessages() {
    clearTimeout(messageSearchTimer);
    loadMessages(selectedConversation.value, 1);
}

function clearMessageSearch() {
    clearTimeout(messageSearchTimer);
    messageSearch.value = '';
    loadMessages(selectedConversation.value, 1);
}

async function loadMessages(conversation, pageNumber = 1) {
    if (!conversation) return;
    const requestId = ++currentRequest;
    messagesLoading.value = true;
    try {
        const response = await axios.get(`/api/v1/chat/conversations/${conversation.id}/messages`, {
            params: {
                page: pageNumber,
                per_page: messagePagination.value.per_page,
                ...(messageSearch.value.trim() ? { search: messageSearch.value.trim() } : {}),
            },
        });
        if (requestId !== currentRequest) return;
        messages.value = response.data.data;
        messagePagination.value = response.data.pagination;
        await scrollToLatest();
        const latestMessage = messages.value[messages.value.length - 1];
        if (
            pageNumber === 1
            && !messageSearch.value.trim()
            && document.visibilityState === 'visible'
            && latestMessage
        ) {
            markConversationRead(conversation.id, latestMessage.id);
        }
    } catch (error) {
        if (requestId === currentRequest) errorMessage.value = errorText(error);
    } finally {
        if (requestId === currentRequest) messagesLoading.value = false;
    }
}

async function scrollToLatest() {
    await nextTick();
    if (messageList.value) {
        messageList.value.scrollTop = messageList.value.scrollHeight;
        shouldStickToBottom.value = true;
    }
}

function isNearBottom() {
    if (!messageList.value) return true;
    const { scrollHeight, scrollTop, clientHeight } = messageList.value;
    return scrollHeight - scrollTop - clientHeight <= 80;
}

function updateScrollPosition() {
    shouldStickToBottom.value = isNearBottom();
    if (
        shouldStickToBottom.value
        && document.visibilityState === 'visible'
        && messagePagination.value.current_page === 1
        && !messageSearch.value.trim()
        && selectedConversation.value
    ) {
        const latestMessage = messages.value[messages.value.length - 1];
        if (latestMessage) markConversationRead(selectedConversation.value.id, latestMessage.id);
    }
}

function localDateKey(value) {
    const date = new Date(value);
    return `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}`;
}

function shouldShowDateDivider(index) {
    return index === 0 || localDateKey(messages.value[index - 1].created_at) !== localDateKey(messages.value[index].created_at);
}

function formatDateDivider(value) {
    const date = new Date(value);
    const today = new Date();
    const dateDay = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    const todayDay = new Date(today.getFullYear(), today.getMonth(), today.getDate());
    const daysAgo = Math.round((todayDay - dateDay) / 86400000);
    if (daysAgo === 0) return 'Today';
    if (daysAgo === 1) return 'Yesterday';
    return new Intl.DateTimeFormat(undefined, {
        month: 'long',
        day: 'numeric',
        ...(date.getFullYear() !== today.getFullYear() ? { year: 'numeric' } : {}),
    }).format(date);
}

function beginEdit(message) {
    editingMessageId.value = message.id;
    editDraft.value = message.body;
}

function toggleMessageMenu(messageId) {
    openMessageMenuId.value = openMessageMenuId.value === messageId ? null : messageId;
}

function requestDeleteMessage(message) {
    const conversation = selectedConversation.value;
    if (!conversation || savingMessageId.value) return;
    openMessageMenuId.value = null;
    deleteConfirmation.value = {
        type: 'message',
        conversationId: conversation.id,
        message,
    };
    focusDeleteConfirmation();
}

function requestDeleteConversation() {
    const conversation = selectedConversation.value;
    if (!conversation || deletingConversation.value) return;
    deleteConfirmation.value = { type: 'conversation', conversation };
    focusDeleteConfirmation();
}

function focusDeleteConfirmation() {
    nextTick(() => document.getElementById('chat-delete-cancel')?.focus());
}

function closeDeleteConfirmation() {
    if (!confirmingDelete.value) deleteConfirmation.value = null;
}

async function confirmDelete() {
    const pending = deleteConfirmation.value;
    if (!pending || confirmingDelete.value) return;
    confirmingDelete.value = true;
    try {
        if (pending.type === 'message') {
            await deleteMessage(pending.message, pending.conversationId);
        } else if (pending.type === 'groupMember') {
            await removeGroupMember(pending.conversationId, pending.member);
        } else {
            await deleteConversation(pending.conversation);
        }
    } finally {
        deleteConfirmation.value = null;
        confirmingDelete.value = false;
    }
}

function cancelEdit() {
    editingMessageId.value = null;
    editDraft.value = '';
}

function replaceMessage(updatedMessage) {
    mergeMessages([updatedMessage]);
}

function mergeMessages(updatedMessages) {
    const byId = new Map(messages.value.map((message) => [message.id, message]));
    updatedMessages.forEach((message) => byId.set(message.id, message));
    messages.value = [...byId.values()].sort((left, right) => left.id - right.id);
}

function updateConversationPreview(conversationId, message, moveToTop = false) {
    const conversation = conversations.value.find((item) => item.id === Number(conversationId));
    if (!conversation) return false;

    const isCurrentPreview = !conversation.last_message
        || conversation.last_message.id === message.id
        || new Date(message.created_at) >= new Date(conversation.last_message.created_at);
    if (isCurrentPreview) {
        conversation.last_message = message;
        if (moveToTop) conversation.last_message_at = message.created_at;
    }

    if (moveToTop) {
        conversations.value = [
            conversation,
            ...conversations.value.filter((item) => item.id !== conversation.id),
        ];
    }
    return true;
}

function findConversation(conversationId) {
    return conversations.value.find((item) => Number(item.id) === Number(conversationId))
        || (Number(selectedConversation.value?.id) === Number(conversationId) ? selectedConversation.value : null);
}

function updateConversationReadState(conversationId, data) {
    const conversation = findConversation(conversationId);
    if (!conversation) return;

    conversation.last_read_message_id = Math.max(
        Number(conversation.last_read_message_id || 0),
        Number(data.last_read_message_id || 0),
    );
    if (Number(data.user_id) === Number(currentUserId.value)) {
        conversation.unread_count = Number(data.unread_count || 0);
    }

    if (Number(selectedConversation.value?.id) === Number(conversationId)
        && selectedConversation.value !== conversation) {
        selectedConversation.value.last_read_message_id = Math.max(
            Number(selectedConversation.value.last_read_message_id || 0),
            Number(data.last_read_message_id || 0),
        );
        if (Number(data.user_id) === Number(currentUserId.value)) {
            selectedConversation.value.unread_count = Number(data.unread_count || 0);
        }
    }
}

async function markConversationRead(conversationId, messageId) {
    const conversation = findConversation(conversationId);
    const pendingReadId = Number(pendingReadIds.get(Number(conversationId)) || 0);
    if (
        !conversation
        || Number(messageId) <= Number(conversation.last_read_message_id || 0)
        || Number(messageId) <= pendingReadId
    ) return;

    pendingReadIds.set(Number(conversationId), Number(messageId));
    try {
        const response = await axios.patch(`/api/v1/chat/conversations/${conversationId}/read`, {
            message_id: messageId,
        });
        updateConversationReadState(conversationId, response.data.data);
    } catch (error) {
        errorMessage.value = errorText(error);
    } finally {
        if (pendingReadIds.get(Number(conversationId)) === Number(messageId)) {
            pendingReadIds.delete(Number(conversationId));
        }
    }
}

function receiveMessageReadEvent(event) {
    const conversation = findConversation(event.conversation_id);
    const participant = conversation?.participants?.find(
        (member) => Number(member.id) === Number(event.user_id)
    );
    if (participant) {
        participant.last_read_message_id = Math.max(
            Number(participant.last_read_message_id || 0),
            Number(event.last_read_message_id || 0),
        );
        participant.last_read_at = event.read_at;
    }

    if (Number(event.user_id) === Number(currentUserId.value)) {
        updateConversationReadState(event.conversation_id, {
            ...event,
            unread_count: 0,
        });
    }
}

function messageReceiptDetails(message) {
    const recipients = (selectedConversation.value?.participants || [])
        .filter((member) => Number(member.id) !== Number(currentUserId.value));
    const seen = recipients.filter(
        (member) => Number(member.last_read_message_id || 0) >= Number(message.id)
    );

    return {
        recipients,
        seen,
    };
}

function messageReceiptLabel(message) {
    const seenNames = messageReceiptDetails(message).seen
        .map((member) => member.name)
        .filter(Boolean);

    return seenNames.length ? `Seen by ${seenNames.join(', ')}` : 'Not seen yet';
}

function openMessageReadDetails(message) {
    messageReadDetails.value = message;
}

function receiveMessageEvent(event, isSent = false) {
    conversationLoadRequest++;
    const conversation = findConversation(event.conversation_id);
    const previousMessageId = Number(conversation?.last_message?.id || 0);
    const isNewIncomingMessage = isSent
        && Number(event.message.sender?.id) !== Number(currentUserId.value)
        && Number(event.message.id) > previousMessageId;
    const isCurrentConversation = Number(selectedConversation.value?.id) === Number(event.conversation_id);
    const canMarkAsRead = isCurrentConversation
        && !messageSearch.value.trim()
        && messagePagination.value.current_page === 1
        && document.visibilityState === 'visible'
        && (shouldStickToBottom.value || isNearBottom());

    if (!updateConversationPreview(event.conversation_id, event.message, isSent)) {
        loadConversations();
    }
    if (isNewIncomingMessage && conversation) {
        if (canMarkAsRead) {
            markConversationRead(event.conversation_id, event.message.id);
        } else {
            conversation.unread_count = Number(conversation.unread_count || 0) + 1;
        }
    }
    if (Number(selectedConversation.value?.id) !== Number(event.conversation_id)) return;

    if (messageSearch.value.trim()) {
        loadMessages(selectedConversation.value, messagePagination.value.current_page);
        return;
    }

    const alreadyVisible = messages.value.some((message) => message.id === event.message.id);
    if (isSent) {
        if (alreadyVisible) return;
        if (messagePagination.value.current_page !== 1) {
            setMessagePaginationTotal(messagePagination.value.total + 1);
            return;
        }
        const followLatest = shouldStickToBottom.value || isNearBottom();
        addLatestMessage(event.message);
        if (!alreadyVisible && followLatest) scrollToLatest();
        return;
    }
    if (alreadyVisible) mergeMessages([event.message]);
}

function addLatestMessage(message) {
    if (messages.value.some((item) => item.id === message.id)) return;
    mergeMessages([message]);
    while (messages.value.length > messagePagination.value.per_page) {
        messages.value.shift();
    }
    setMessagePaginationTotal(messagePagination.value.total + 1);
}

function setMessagePaginationTotal(total) {
    const perPage = messagePagination.value.per_page;
    const currentPage = messagePagination.value.current_page;
    messagePagination.value = {
        ...messagePagination.value,
        total,
        last_page: Math.max(1, Math.ceil(total / messagePagination.value.per_page)),
        from: total ? ((currentPage - 1) * perPage) + 1 : null,
        to: total ? Math.min(total, currentPage * perPage) : null,
    };
}

function clearSelectedConversation() {
    selectedConversation.value = null;
    messages.value = [];
    messageSearch.value = '';
    messagePagination.value = {
        current_page: 1,
        last_page: 1,
        per_page: 50,
        total: 0,
        from: null,
        to: null,
    };
    messagesLoading.value = false;
    editingMessageId.value = null;
    editDraft.value = '';
    openMessageMenuId.value = null;
    currentRequest++;
}

function removeConversation(conversationId) {
    const wasListed = conversations.value.some((item) => item.id === Number(conversationId));
    const isSelected = Number(selectedConversation.value?.id) === Number(conversationId);
    if (!wasListed && !isSelected) {
        loadConversations(conversationPagination.value.current_page);
        return;
    }

    conversationLoadRequest++;
    conversationsLoading.value = false;
    conversations.value = conversations.value.filter((item) => item.id !== Number(conversationId));
    if (wasListed) {
        const total = Math.max(0, conversationPagination.value.total - 1);
        const lastPage = Math.max(1, Math.ceil(total / conversationPagination.value.per_page));
        conversationPagination.value = {
            ...conversationPagination.value,
            total,
            last_page: lastPage,
            from: total ? (conversationPagination.value.current_page - 1) * conversationPagination.value.per_page + 1 : null,
            to: total ? (conversationPagination.value.current_page - 1) * conversationPagination.value.per_page + conversations.value.length : null,
        };
        if (conversationPagination.value.current_page > lastPage) {
            loadConversations(lastPage);
        }
    }
    if (isSelected) {
        clearSelectedConversation();
    }
}

function setupRealtime() {
    const echo = window.Echo;
    if (!echo) {
        realtimeMessage.value = 'Live updates are not configured. Configure Reverb to receive chat events.';
        return;
    }

    const inbox = echo.private(`chat.user.${currentUserId.value}`)
        .listen('.chat.conversation.created', () => {
            loadConversations();
        })
        .listen('.chat.group.member.added', (event) => {
            const addedMemberIsCurrentUser = Number(event.member?.id) === Number(currentUserId.value);
            loadConversations(addedMemberIsCurrentUser ? 1 : conversationPagination.value.current_page);
        })
        .listen('.chat.group.member.removed', (event) => {
            if (Number(event.user_id) === Number(currentUserId.value)) {
                removeConversation(event.conversation_id);
            } else {
                loadConversations(conversationPagination.value.current_page);
            }
        })
        .listen('.chat.group.renamed', () => {
            loadConversations(conversationPagination.value.current_page);
        })
        .listen('.chat.conversation.deleted', (event) => {
            removeConversation(event.conversation_id);
        })
        .listen('.chat.message.sent', (event) => receiveMessageEvent(event, true))
        .listen('.chat.message.read', receiveMessageReadEvent)
        .listen('.chat.message.updated', (event) => receiveMessageEvent(event))
        .listen('.chat.message.deleted', (event) => receiveMessageEvent(event))
        .subscribed(() => {
            realtimeMessage.value = '';
        })
        .error(() => {
            realtimeMessage.value = 'Unable to join your private chat channel.';
        });

    const connection = echo.connector?.pusher?.connection;
    if (!connection) return;

    connectionStateHandler = ({ current }) => {
        if (current === 'connected') {
            realtimeMessage.value = '';
            if (hasRealtimeConnected) {
                recoverRealtimeState();
            } else if (initialLoadFinished) {
                recoverRealtimeState();
            } else {
                recoverAfterInitialLoad = true;
            }
            hasRealtimeConnected = true;
        } else {
            realtimeMessage.value = 'Live chat connection lost. Reconnecting...';
        }
    };
    connection.bind('state_change', connectionStateHandler);
    if (connection.state === 'connected') {
        realtimeMessage.value = '';
        hasRealtimeConnected = true;
    } else {
        realtimeMessage.value = 'Connecting to live chat...';
    }
}

function recoverRealtimeState() {
    loadConversations();
    if (selectedConversation.value) {
        loadMessages(selectedConversation.value, messagePagination.value.current_page);
    }
}

async function saveEdit(message) {
    const body = editDraft.value.trim();
    if (!body || savingMessageId.value) return;
    const conversationId = selectedConversation.value?.id;
    if (!conversationId) return;
    savingMessageId.value = message.id;
    errorMessage.value = '';
    try {
        const response = await axios.patch(
            `/api/v1/chat/conversations/${conversationId}/messages/${message.id}`,
            { body },
        );
        updateConversationPreview(conversationId, response.data.data);
        if (Number(selectedConversation.value?.id) === Number(conversationId)) {
            replaceMessage(response.data.data);
            cancelEdit();
        }
    } catch (error) {
        errorMessage.value = errorText(error);
    } finally {
        savingMessageId.value = null;
    }
}

async function deleteMessage(message, conversationId) {
    if (savingMessageId.value || !conversationId) return;
    savingMessageId.value = message.id;
    errorMessage.value = '';
    try {
        const response = await axios.delete(
            `/api/v1/chat/conversations/${conversationId}/messages/${message.id}`,
        );
        updateConversationPreview(conversationId, response.data.data);
        if (Number(selectedConversation.value?.id) === Number(conversationId)) {
            replaceMessage(response.data.data);
        }
    } catch (error) {
        errorMessage.value = errorText(error);
    } finally {
        savingMessageId.value = null;
    }
}

async function deleteConversation(conversation) {
    if (!conversation || deletingConversation.value) return;

    deletingConversation.value = true;
    errorMessage.value = '';
    try {
        await axios.delete(`/api/v1/chat/conversations/${conversation.id}`);
        removeConversation(conversation.id);
    } catch (error) {
        errorMessage.value = errorText(error);
    } finally {
        deletingConversation.value = false;
    }
}

async function choosePerson(person) {
    if (chatType.value === 'group') {
        if (selectedUserIds.value.includes(person.id)) {
            selectedUserIds.value = selectedUserIds.value.filter((id) => id !== person.id);
            selectedPeople.value = selectedPeople.value.filter((selected) => selected.id !== person.id);
        } else if (selectedUserIds.value.length < 50) {
            selectedUserIds.value = [...selectedUserIds.value, person.id];
            selectedPeople.value = [...selectedPeople.value, person];
        } else {
            errorMessage.value = 'A group can include up to 50 other participants.';
        }
        return;
    }
    await createConversation('direct', [person.id]);
}

async function createGroup() {
    await createConversation('group', selectedUserIds.value);
}

async function createConversation(type, participantIds) {
    if (creating.value || sending.value) return;
    creating.value = true;
    errorMessage.value = '';
    try {
        const response = await axios.post('/api/v1/chat/conversations', {
            type,
            participant_ids: participantIds,
            ...(type === 'group' ? { title: groupTitle.value.trim() } : {}),
        });
        const conversation = response.data.data;
        newChatOpen.value = false;
        selectedUserIds.value = [];
        selectedPeople.value = [];
        groupTitle.value = '';
        userSearch.value = '';
        clearTimeout(userSearchTimer);
        await loadUsers(1);
        await loadConversations(1);
        await selectConversation(conversation);
    } catch (error) {
        errorMessage.value = errorText(error);
    } finally {
        creating.value = false;
    }
}

async function sendMessage() {
    const body = draft.value.trim();
    const conversation = selectedConversation.value;
    const filesToSend = [...selectedAttachments.value];
    if ((!body && !filesToSend.length) || !conversation || sending.value) return;

    sending.value = true;
    errorMessage.value = '';
    try {
        const url = `/api/v1/chat/conversations/${conversation.id}/messages`;
        let response;
        if (filesToSend.length) {
            const formData = new FormData();
            if (body) formData.append('body', body);
            filesToSend.forEach(({ file }) => formData.append('attachments[]', file, file.name));
            response = await axios.post(url, formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
        } else {
            response = await axios.post(url, { body });
        }
        if (selectedConversation.value?.id === conversation.id) {
            draft.value = '';
            if (messagePagination.value.current_page === 1 && !messageSearch.value.trim()) {
                const followLatest = shouldStickToBottom.value || isNearBottom();
                addLatestMessage(response.data.data);
                if (followLatest) await scrollToLatest();
            } else {
                await loadMessages(conversation, 1);
            }
        }
        if (filesToSend.length) clearSelectedAttachments();
        updateConversationPreview(conversation.id, response.data.data, true);
        updateConversationReadState(conversation.id, {
            user_id: currentUserId.value,
            last_read_message_id: response.data.data.id,
            unread_count: 0,
        });
    } catch (error) {
        errorMessage.value = errorText(error);
    } finally {
        sending.value = false;
    }
}

function formatTime(value) {
    return new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' }).format(new Date(value));
}

function formatConversationTime(value) {
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';

    const now = new Date();
    const sameDay = date.getFullYear() === now.getFullYear()
        && date.getMonth() === now.getMonth()
        && date.getDate() === now.getDate();
    if (sameDay) return formatTime(date);

    const yesterday = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1);
    if (date.getFullYear() === yesterday.getFullYear()
        && date.getMonth() === yesterday.getMonth()
        && date.getDate() === yesterday.getDate()) {
        return 'Yesterday';
    }

    return new Intl.DateTimeFormat(undefined, {
        month: 'numeric',
        day: 'numeric',
    }).format(date);
}

function handleChatVisibilityChange() {
    if (
        document.visibilityState !== 'visible'
        || !selectedConversation.value
        || messagePagination.value.current_page !== 1
        || messageSearch.value.trim()
    ) {
        return;
    }

    const latestMessage = messages.value[messages.value.length - 1];
    if (latestMessage) markConversationRead(selectedConversation.value.id, latestMessage.id);
}

onMounted(async () => {
    document.addEventListener('visibilitychange', handleChatVisibilityChange);
    setupRealtime();
    await Promise.all([loadUsers(), loadConversations()]);
    initialLoadFinished = true;
    if (recoverAfterInitialLoad) recoverRealtimeState();
});

onBeforeUnmount(() => {
    clearTimeout(userSearchTimer);
    clearTimeout(groupMemberSearchTimer);
    clearTimeout(conversationSearchTimer);
    clearTimeout(messageSearchTimer);
    document.removeEventListener('visibilitychange', handleChatVisibilityChange);
    clearSelectedAttachments();
    if (connectionStateHandler && window.Echo?.connector?.pusher?.connection) {
        window.Echo.connector.pusher.connection.unbind('state_change', connectionStateHandler);
    }
    window.Echo?.leave(`chat.user.${currentUserId.value}`);
    currentRequest++;
    conversationLoadRequest++;
});
</script>
