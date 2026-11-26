<template>
    <div class="min-h-screen flex flex-col bg-[#EAF1F8] text-gray-800">
        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col items-center justify-center p-4 sm:p-6 my-6">

            <!-- Forgot Password Card -->
            <div class="w-full max-w-md bg-white border border-gray-200/80 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/40">
                <!-- Brand Logo -->
                <div class="mb-5 text-center">
                    <img
                        src="/logo.png"
                        alt="Employee Relationship Management"
                        class="h-12 sm:h-14 w-auto max-w-[260px] sm:max-w-[300px] object-contain mx-auto transition-transform hover:scale-105 duration-200"
                    />
                </div>

                <!-- Heading -->
                <div class="text-center mb-6">
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#B31942]">Forgot Password</h1>
                    <p class="text-xs sm:text-sm font-medium text-[#0A3161]/70 mt-1.5">
                        Enter your registered email to reset your credentials
                    </p>
                </div>

                <!-- Success Status Alert -->
                <div
                    v-if="status"
                    class="mb-5 p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-[#0A3161] text-xs font-semibold space-y-2 animate-in fade-in duration-200"
                >
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-[#0A3161] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span>{{ status }}</span>
                    </div>

                    <!-- Direct link in local dev -->
                    <div v-if="resetUrl" class="pt-2 border-t border-blue-200/60 flex flex-col space-y-1">
                        <span class="text-[11px] text-[#0A3161]/80">Click below to set your new password directly:</span>
                        <a
                            :href="resetUrl"
                            class="inline-flex items-center space-x-1 font-bold text-[#B31942] hover:underline"
                        >
                            <span>Open Password Reset Screen &rarr;</span>
                        </a>
                    </div>
                </div>

                <!-- Error Alert -->
                <div
                    v-if="displayError"
                    class="mb-5 p-3 rounded-xl bg-red-50 border border-red-200 text-[#B31942] text-xs font-semibold flex items-center space-x-2 animate-in fade-in duration-150"
                >
                    <svg class="w-4 h-4 text-[#B31942] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke-width="2"></circle>
                        <line x1="12" y1="8" x2="12" y2="12" stroke-width="2"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"></line>
                    </svg>
                    <span>{{ displayError }}</span>
                </div>

                <!-- Form -->
                <form @submit.prevent="submitForgotPassword" novalidate class="space-y-4">
                    <!-- Email Address -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Registered Email Address</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-[#0A3161] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                </svg>
                            </div>
                            <input
                                v-model="form.email"
                                @blur="validateEmail"
                                @input="clientError = ''"
                                type="email"
                                autofocus
                                placeholder="Enter your email"
                                :class="[
                                    'w-full pl-10 pr-4 py-3 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all placeholder:text-gray-400 outline-none',
                                    displayError
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                        </div>
                        <p v-if="clientError" class="text-xs text-[#B31942] font-semibold mt-1">
                            {{ clientError }}
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full bg-[#0A3161] hover:bg-[#07244a] active:bg-[#051c38] text-white font-bold text-sm py-3 px-4 rounded-xl shadow-xs hover:shadow-md transition-all active:scale-[0.99] cursor-pointer disabled:opacity-50 flex items-center justify-center space-x-2 mt-4"
                    >
                        <svg
                            v-if="form.processing"
                            class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>{{ form.processing ? 'Sending instructions...' : 'Send Password Reset Link' }}</span>
                    </button>

                    <!-- Back to Login Link -->
                    <div class="text-center pt-3">
                        <Link href="/login" class="inline-flex items-center space-x-1 text-xs font-bold text-[#B31942] hover:underline cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                            </svg>
                            <span>Back to Sign In</span>
                        </Link>
                    </div>
                </form>
            </div>
        </div>

        <!-- Footer -->
        <footer class="mt-auto bg-white border-t border-gray-200/80 py-3.5 px-4 text-center">
            <div class="text-xs text-gray-500 font-medium">
                &copy; {{ currentYear }} <strong class="text-[#0A3161] font-bold">Employee Relationship Management</strong>. All rights reserved.
            </div>
        </footer>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';

const currentYear = new Date().getFullYear();

const props = defineProps({
    status: {
        type: String,
        default: null
    },
    resetUrl: {
        type: String,
        default: null
    }
});

const form = useForm({
    email: '',
});

const clientError = ref('');

function validateEmail() {
    clientError.value = '';
    if (!form.email || !form.email.trim()) {
        clientError.value = 'Please enter your registered email address.';
        return false;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
        clientError.value = 'Please enter a valid email address (e.g. name@company.com).';
        return false;
    }
    return true;
}

const displayError = computed(() => {
    return clientError.value || form.errors.email || '';
});

function submitForgotPassword() {
    if (!validateEmail()) return;
    form.post('/forgot-password');
}
</script>
