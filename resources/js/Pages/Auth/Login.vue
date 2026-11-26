<template>
    <div class="min-h-screen flex flex-col bg-[#EAF1F8] text-gray-800">
        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col items-center justify-center p-4 sm:p-6 my-6">

            <!-- Login Card -->
            <div class="w-full max-w-md bg-white border border-gray-200/80 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/40">

                <!-- Company Logo -->
                <div class="mb-5 text-center">
                    <img
                        src="/logo.png"
                        alt="Employee Relationship Management"
                        class="h-12 sm:h-14 w-auto max-w-[260px] sm:max-w-[300px] object-contain mx-auto transition-transform hover:scale-105 duration-200"
                    />
                </div>

                <!-- Card Heading -->
                <div class="text-center mb-6">
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#B31942]">Welcome Back</h1>
                    <p class="text-xs sm:text-sm font-medium text-[#0A3161]/70 mt-1.5">
                        Please enter your account details
                    </p>
                </div>

                <!-- Session Status Alert -->
                <div
                    v-if="status"
                    class="mb-5 p-3 rounded-xl bg-blue-50 border border-blue-200 text-[#0A3161] text-xs font-semibold flex items-center space-x-2 animate-in fade-in duration-200"
                >
                    <svg class="w-4 h-4 text-[#0A3161] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <span>{{ status }}</span>
                </div>

                <!-- Error Alert -->
                <div
                    v-if="topError"
                    class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-[#B31942] text-xs font-semibold flex items-center space-x-2.5 animate-in fade-in duration-150"
                >
                    <svg class="w-4 h-4 text-[#B31942] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke-width="2"></circle>
                        <line x1="12" y1="8" x2="12" y2="12" stroke-width="2"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"></line>
                    </svg>
                    <span>{{ topError }}</span>
                </div>

                <!-- Login Form -->
                <form @submit.prevent="submitLogin" novalidate class="space-y-4">

                    <!-- Email Input -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Email Address</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-[#0A3161] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                </svg>
                            </div>
                            <input
                                v-model="form.email"
                                @blur="validateField('email')"
                                @input="clearFieldError('email')"
                                type="email"
                                autofocus
                                placeholder="name@company.com"
                                :class="[
                                    'w-full pl-10 pr-4 py-2.5 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all placeholder:text-gray-400 outline-none',
                                    hasFieldError('email')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                        </div>
                        <p v-if="hasFieldError('email')" class="text-xs text-[#B31942] font-semibold mt-1">
                            {{ getFieldError('email') }}
                        </p>
                    </div>

                    <!-- Password Input -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Password</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-[#0A3161] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </div>
                            <input
                                v-model="form.password"
                                @blur="validateField('password')"
                                @input="clearFieldError('password')"
                                :type="showPassword ? 'text' : 'password'"
                                placeholder="Enter your password"
                                :class="[
                                    'w-full pl-10 pr-11 py-2.5 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all placeholder:text-gray-400 outline-none',
                                    hasFieldError('password')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                            <!-- Crisp & Accessible Eye Toggle Button -->
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-[#0A3161] cursor-pointer focus:outline-none transition-colors"
                                :title="showPassword ? 'Hide password' : 'Show password'"
                                aria-label="Toggle password visibility"
                            >
                                <svg v-if="showPassword" class="w-5 h-5 text-[#0A3161]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                                <svg v-else class="w-5 h-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            </button>
                        </div>
                        <p v-if="hasFieldError('password')" class="text-xs text-[#B31942] font-semibold mt-1">
                            {{ getFieldError('password') }}
                        </p>
                    </div>

                    <!-- Remember me & Forgot Password Link -->
                    <div class="flex items-center justify-between text-xs pt-0.5">
                        <label class="inline-flex items-center space-x-2 text-[#0A3161]/80 hover:text-[#0A3161] font-semibold cursor-pointer select-none">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="w-4 h-4 rounded text-[#0A3161] focus:ring-[#0A3161]/30 border-gray-300 cursor-pointer"
                            />
                            <span>Remember me</span>
                        </label>

                        <Link
                            href="/forgot-password"
                            class="font-bold text-[#B31942] hover:underline cursor-pointer"
                        >
                            Forgot password?
                        </Link>
                    </div>

                    <!-- Login Button (Branding Navy Blue) -->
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
                        <span>{{ form.processing ? 'Signing in...' : 'Login' }}</span>
                    </button>

                    <!-- Sign Up Link -->
                    <!-- <div class="text-center pt-2">
                        <p class="text-xs text-gray-500 font-medium">
                            Don't have an account?
                            <Link href="/register" class="font-bold text-[#B31942] hover:underline ml-1 cursor-pointer">
                                Sign up
                            </Link>
                        </p>
                    </div> -->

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
import { ref, reactive, computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';

const currentYear = new Date().getFullYear();
const showPassword = ref(false);

const props = defineProps({
    status: {
        type: String,
        default: null
    }
});

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

const clientErrors = reactive({
    email: '',
    password: '',
});

function hasFieldError(field) {
    return !!(clientErrors[field] || form.errors[field]);
}

function getFieldError(field) {
    return clientErrors[field] || form.errors[field] || '';
}

function clearFieldError(field) {
    clientErrors[field] = '';
    if (form.errors[field]) {
        form.clearErrors(field);
    }
}

function validateField(field) {
    clientErrors[field] = '';

    if (field === 'email') {
        if (!form.email || !form.email.trim()) {
            clientErrors.email = 'Please enter your email address.';
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
            clientErrors.email = 'Please enter a valid email address.';
        }
    } else if (field === 'password') {
        if (!form.password) {
            clientErrors.password = 'Please enter your password.';
        }
    }
}

function validateAllFields() {
    validateField('email');
    validateField('password');
    return !clientErrors.email && !clientErrors.password;
}

const topError = computed(() => {
    const clientKey = Object.keys(clientErrors).find(k => !!clientErrors[k]);
    if (clientKey) return clientErrors[clientKey];

    const serverKey = Object.keys(form.errors).find(k => !!form.errors[k]);
    if (serverKey) return form.errors[serverKey];

    return '';
});

function submitLogin() {
    const isValid = validateAllFields();
    if (!isValid) return;

    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>
