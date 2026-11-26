<script setup>
import { ref } from 'vue';

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    maxCount: {
        type: Number,
        default: 10,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);
const input = ref(null);
const error = ref('');
const maximumFileSize = 10 * 1024 * 1024;

function formatFileSize(size) {
    if (size < 1024) return `${size} B`;
    if (size < 1024 * 1024) return `${Math.round(size / 1024)} KB`;
    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
}

function chooseFiles(event) {
    const accepted = [];
    const errors = [];
    let hitLimit = false;

    for (const file of Array.from(event.target.files || [])) {
        if (file.size > maximumFileSize) {
            errors.push(`${file.name} is larger than 10 MB.`);
            continue;
        }
        if (props.modelValue.length + accepted.length >= props.maxCount) {
            hitLimit = true;
            continue;
        }
        accepted.push(file);
    }

    if (hitLimit) errors.push(`A task can have up to ${props.maxCount} files.`);
    if (accepted.length) emit('update:modelValue', [...props.modelValue, ...accepted]);
    error.value = errors.join(' ');
    event.target.value = '';
}

function removeFile(index) {
    emit('update:modelValue', props.modelValue.filter((_, fileIndex) => fileIndex !== index));
    error.value = '';
}
</script>

<template>
    <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-semibold text-[#0A3161]">Files <span class="font-normal text-slate-500">(up to 10 files, 10 MB each)</span></p>
            <button
                type="button"
                :disabled="disabled || modelValue.length >= maxCount"
                @click="input?.click()"
                class="rounded-lg border border-[#0A3161]/20 px-3 py-1.5 text-xs font-bold text-[#0A3161] transition hover:bg-[#EAF1F8] disabled:cursor-not-allowed disabled:opacity-45"
            >
                Add files
            </button>
            <input ref="input" type="file" multiple class="hidden" @change="chooseFiles">
        </div>

        <ul v-if="modelValue.length" class="space-y-1.5">
            <li
                v-for="(file, index) in modelValue"
                :key="`${file.name}-${file.size}-${file.lastModified}`"
                class="flex min-w-0 items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2"
            >
                <span class="min-w-0 flex-1 truncate text-xs font-semibold text-slate-700">{{ file.name }}</span>
                <span class="shrink-0 text-[11px] text-slate-500">{{ formatFileSize(file.size) }}</span>
                <button
                    type="button"
                    :disabled="disabled"
                    @click="removeFile(index)"
                    class="shrink-0 rounded px-1.5 py-1 text-[11px] font-bold text-[#B31942] hover:bg-[#FDF0F3] disabled:opacity-40"
                    :aria-label="`Remove ${file.name}`"
                >
                    Remove
                </button>
            </li>
        </ul>
        <p v-else class="text-[11px] text-slate-500">No files selected.</p>
        <p v-if="error" class="text-xs font-semibold text-[#B31942]" role="alert">{{ error }}</p>
    </div>
</template>
