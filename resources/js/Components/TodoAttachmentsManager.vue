<script setup>
import { computed, ref } from 'vue';
import axios from 'axios';
import TodoAttachmentPicker from './TodoAttachmentPicker.vue';

const props = defineProps({
    todo: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['updated']);
const isOpen = ref(false);
const isSaving = ref(false);
const deletingAttachmentId = ref(null);
const confirmingAttachment = ref(null);
const error = ref('');
const selectedFiles = ref([]);
const attachments = computed(() => props.todo.attachments || []);
const availableFileSlots = computed(() => Math.max(0, 10 - attachments.value.length));

function formatFileSize(size) {
    if (size < 1024) return `${size} B`;
    if (size < 1024 * 1024) return `${Math.round(size / 1024)} KB`;
    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
}

function openManager() {
    error.value = '';
    selectedFiles.value = [];
    confirmingAttachment.value = null;
    isOpen.value = true;
}

function closeManager() {
    if (isSaving.value || deletingAttachmentId.value !== null) return;
    isOpen.value = false;
}

async function deleteAttachment() {
    const attachment = confirmingAttachment.value;
    if (!attachment || deletingAttachmentId.value !== null) return;

    deletingAttachmentId.value = attachment.id;
    error.value = '';
    try {
        const response = await axios.delete(
            `/api/v1/todos/${props.todo.id}/attachments/${attachment.id}`,
        );
        emit('updated', response.data.data);
        confirmingAttachment.value = null;
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'Unable to delete the task file. Please try again.';
    } finally {
        deletingAttachmentId.value = null;
    }
}

async function saveAttachments() {
    if (isSaving.value || !selectedFiles.value.length) return;

    isSaving.value = true;
    error.value = '';
    const payload = new FormData();
    payload.append('_method', 'PUT');
    selectedFiles.value.forEach((file) => payload.append('attachments[]', file));

    try {
        const response = await axios.post(`/api/v1/todos/${props.todo.id}`, payload);
        emit('updated', response.data.data);
        isOpen.value = false;
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'Unable to update task files. Please try again.';
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <div>
        <button
            type="button"
            @click="openManager"
            class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-bold text-[#0A3161] transition hover:bg-[#EAF1F8]"
            :title="`Manage files (${attachments.length})`"
        >
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m21.4 11.1-8.5 8.5a5 5 0 0 1-7.1-7.1l9.2-9.2a3.3 3.3 0 0 1 4.7 4.7l-9.2 9.2a1.7 1.7 0 0 1-2.4-2.4l8.5-8.5"/>
            </svg>
            <span>Files{{ attachments.length ? ` (${attachments.length})` : '' }}</span>
        </button>

        <Teleport to="body">
            <div
                v-if="isOpen"
                class="fixed inset-0 z-[90] flex items-center justify-center bg-[#0A3161]/55 p-4 backdrop-blur-[2px]"
                @click.self="closeManager"
                @keydown.esc.stop.prevent="closeManager"
                tabindex="-1"
            >
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="todo-files-title"
                    class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-[#0A3161]/15 bg-white shadow-[0_24px_80px_-20px_rgba(10,49,97,0.32)]"
                >
                    <header class="flex items-start justify-between gap-4 border-b border-[#0A3161]/10 px-5 py-4">
                        <div class="min-w-0">
                            <h2 id="todo-files-title" class="text-base font-extrabold text-[#B31942]">Task files</h2>
                            <p class="mt-1 truncate text-xs text-[#0A3161]/70">{{ todo.title }}</p>
                        </div>
                        <button
                            type="button"
                            :disabled="isSaving || deletingAttachmentId !== null"
                            @click="closeManager"
                            class="rounded-lg px-2 py-1 text-lg text-[#0A3161]/70 hover:bg-[#EAF1F8] disabled:opacity-50"
                            aria-label="Close task files"
                        >×</button>
                    </header>

                    <div class="space-y-4 overflow-y-auto px-5 py-4">
                        <div v-if="confirmingAttachment" class="rounded-xl border border-[#B31942]/25 bg-[#FDF0F3] p-3">
                            <p class="text-xs font-semibold text-[#0A3161]">
                                Delete <span class="font-extrabold">{{ confirmingAttachment.name }}</span> from this task?
                            </p>
                            <div class="mt-3 flex justify-end gap-2">
                                <button
                                    type="button"
                                    :disabled="deletingAttachmentId !== null"
                                    @click="confirmingAttachment = null"
                                    class="rounded-lg border border-[#0A3161]/20 px-3 py-1.5 text-xs font-bold text-[#0A3161] hover:bg-white disabled:opacity-50"
                                >Cancel</button>
                                <button
                                    type="button"
                                    :disabled="deletingAttachmentId !== null"
                                    @click="deleteAttachment"
                                    class="rounded-lg bg-[#B31942] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#B31942] disabled:cursor-not-allowed disabled:opacity-50"
                                >{{ deletingAttachmentId !== null ? 'Deleting...' : 'Delete file' }}</button>
                            </div>
                        </div>
                        <div v-if="attachments.length" class="space-y-2">
                            <h3 class="text-xs font-bold text-[#B31942]">Attached files</h3>
                            <div
                                v-for="attachment in attachments"
                                :key="attachment.id"
                                class="flex min-w-0 items-center gap-2 rounded-lg border border-[#0A3161]/15 bg-white px-3 py-2"
                            >
                                <span class="min-w-0 flex-1">
                                    <a :href="attachment.url" class="block truncate text-xs font-semibold text-[#0A3161] hover:underline" @click.stop>
                                        {{ attachment.name }}
                                    </a>
                                    <span class="text-[10px] text-[#0A3161]/60">{{ formatFileSize(attachment.size) }}</span>
                                </span>
                                <button
                                    type="button"
                                    :disabled="isSaving || deletingAttachmentId !== null"
                                    @click="confirmingAttachment = attachment"
                                    class="rounded-lg px-2 py-1 text-[11px] font-bold text-[#B31942] hover:bg-[#FDF0F3] disabled:cursor-not-allowed disabled:opacity-45"
                                    :aria-label="`Delete ${attachment.name}`"
                                >Delete</button>
                            </div>
                        </div>
                        <p v-else class="rounded-lg border border-dashed border-[#0A3161]/25 px-3 py-4 text-center text-xs text-[#0A3161]/60">
                            No files attached yet.
                        </p>

                        <TodoAttachmentPicker
                            v-model="selectedFiles"
                            :max-count="availableFileSlots"
                            :disabled="isSaving"
                        />
                        <p v-if="error" class="rounded-lg bg-[#FDF0F3] px-3 py-2 text-xs font-semibold text-[#B31942]" role="alert">{{ error }}</p>
                    </div>

                    <footer class="flex justify-end gap-2 border-t border-[#0A3161]/10 px-5 py-4">
                        <button
                            type="button"
                            :disabled="isSaving || deletingAttachmentId !== null"
                            @click="closeManager"
                            class="rounded-xl border border-[#0A3161]/20 px-4 py-2 text-sm font-bold text-[#0A3161] hover:bg-[#EAF1F8] disabled:opacity-50"
                        >Cancel</button>
                        <button
                            type="button"
                            :disabled="isSaving || !selectedFiles.length"
                            @click="saveAttachments"
                            class="rounded-xl bg-[#0A3161] px-4 py-2 text-sm font-bold text-white hover:bg-[#0A3161] disabled:cursor-not-allowed disabled:opacity-45"
                        >{{ isSaving ? 'Saving...' : 'Save files' }}</button>
                    </footer>
                </section>
            </div>
        </Teleport>
    </div>
</template>
