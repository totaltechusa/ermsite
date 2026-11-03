<template>
    <div class="min-h-screen flex flex-col bg-[#F4F6F9] text-gray-800">
        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col items-center justify-center p-4 sm:p-6 my-6">

            <!-- Reset Password Card -->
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
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#B31942]">Reset Password</h1>
                    <p class="text-xs sm:text-sm font-medium text-[#0A3161]/70 mt-1.5">
                        Create a new secure password for your account
                    </p>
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

                <!-- Form -->
                <form @submit.prevent="submitResetPassword" novalidate class="space-y-4">
                    <!-- Email Address (Readonly or Editable) -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Email Address</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                </svg>
                            </div>
                            <input
                                v-model="form.email"
                                type="email"
                                readonly
                                class="w-full pl-10 pr-4 py-2.5 bg-gray-100 text-gray-700 text-sm rounded-xl border border-gray-200 outline-none cursor-not-allowed"
                            />
                        </div>
                    </div>

                    <!-- New Password Field -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">New Password *</label>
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
                                @input="onPasswordInput"
                                :type="showPassword ? 'text' : 'password'"
                                autofocus
                                placeholder="Enter minimum 8 characters"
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

                        <div class="mt-2.5 p-3 rounded-xl bg-[#EAF1F8]/50 border border-[#0A3161]/15 space-y-1.5">
                            <p class="text-[11px] font-bold text-[#0A3161] uppercase tracking-wider mb-1">
                                Password Requirements:
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1 text-xs">
                                <div
                                    v-for="requirement in passwordRequirements"
                                    :key="requirement.key"
                                    class="flex items-center space-x-1.5"
                                    :class="passwordChecks[requirement.key] ? 'text-[#0A3161] font-semibold' : requirement.key === 'noName' ? 'text-[#B31942] font-semibold' : 'text-gray-500'"
                                >
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <polyline
                                            v-if="passwordChecks[requirement.key]"
                                            points="20 6 9 17 4 12"
                                            stroke-width="3"
                                        />
                                        <template v-else>
                                            <line
                                                v-if="requirement.key === 'noName'"
                                                x1="18"
                                                y1="6"
                                                x2="6"
                                                y2="18"
                                                stroke-width="2.5"
                                            />
                                            <line
                                                v-if="requirement.key === 'noName'"
                                                x1="6"
                                                y1="6"
                                                x2="18"
                                                y2="18"
                                                stroke-width="2.5"
                                            />
                                            <circle v-else cx="12" cy="12" r="9" stroke-width="2" />
                                        </template>
                                    </svg>
                                    <span>{{ requirement.label }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Confirm Password Field -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Confirm New Password *</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-[#0A3161] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </div>
                            <input
                                v-model="form.password_confirmation"
                                @blur="validateField('password_confirmation')"
                                @input="onPasswordConfirmationInput"
                                :type="showConfirmPassword ? 'text' : 'password'"
                                placeholder="Re-enter new password"
                                :class="[
                                    'w-full pl-10 pr-11 py-2.5 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all placeholder:text-gray-400 outline-none',
                                    hasFieldError('password_confirmation')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                            <!-- Crisp & Accessible Eye Toggle Button -->
                            <button
                                type="button"
                                @click="showConfirmPassword = !showConfirmPassword"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-[#0A3161] cursor-pointer focus:outline-none transition-colors"
                                :title="showConfirmPassword ? 'Hide password' : 'Show password'"
                                aria-label="Toggle confirm password visibility"
                            >
                                <svg v-if="showConfirmPassword" class="w-5 h-5 text-[#0A3161]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                                <svg v-else class="w-5 h-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            </button>
                        </div>
                        <p v-if="hasFieldError('password_confirmation')" class="text-xs text-[#B31942] font-semibold mt-1">
                            {{ getFieldError('password_confirmation') }}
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
                        <span>{{ form.processing ? 'Updating password...' : 'Update Password' }}</span>
                    </button>

                    <!-- Back to Login Link -->
                    <div class="text-center pt-2">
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
import { ref, reactive, computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';

const currentYear = new Date().getFullYear();
const showPassword = ref(false);
const showConfirmPassword = ref(false);

const props = defineProps({
    token: {
        type: String,
        required: true,
    },
    email: {
        type: String,
        default: '',
    },
    firstName: {
        type: String,
        default: '',
    },
    lastName: {
        type: String,
        default: '',
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const clientErrors = reactive({
    password: '',
    password_confirmation: '',
});

const passwordRequirements = [
    { key: 'length', label: 'At least 8 characters' },
    { key: 'uppercase', label: '1 capital letter (A-Z)' },
    { key: 'lowercase', label: '1 small letter (a-z)' },
    { key: 'number', label: '1 number (0-9)' },
    { key: 'special', label: '1 special character (!@#$...)' },
    { key: 'noName', label: 'Cannot contain your name' },
];

const passwordChecks = computed(() => {
    const password = form.password || '';
    const normalizedPassword = password.toLowerCase();
    const firstName = props.firstName.trim().toLowerCase();
    const lastName = props.lastName.trim().toLowerCase();

    return {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password),
        special: /[!@#$%^&*()_+\-=[\]{};':"\\|,.<>/?~`]/.test(password),
        noName: !(
            (firstName.length >= 3 && normalizedPassword.includes(firstName)) ||
            (lastName.length >= 3 && normalizedPassword.includes(lastName))
        ),
    };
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

    if (field === 'password') {
        if (!form.password) {
            clientErrors.password = 'Please enter your new password.';
        } else if (!passwordChecks.value.length) {
            clientErrors.password = 'Password must be at least 8 characters long.';
        } else if (!passwordChecks.value.uppercase) {
            clientErrors.password = 'Password must include at least one uppercase letter (A-Z).';
        } else if (!passwordChecks.value.lowercase) {
            clientErrors.password = 'Password must include at least one lowercase letter (a-z).';
        } else if (!passwordChecks.value.number) {
            clientErrors.password = 'Password must include at least one numeric digit (0-9).';
        } else if (!passwordChecks.value.special) {
            clientErrors.password = 'Password must include at least one special character (!@#$%^&*...).';
        } else if (!passwordChecks.value.noName) {
            clientErrors.password = 'To prevent fraud, password cannot contain your first or last name.';
        }
        if (form.password_confirmation && form.password !== form.password_confirmation) {
            clientErrors.password_confirmation = 'Passwords do not match.';
        } else if (form.password_confirmation && form.password === form.password_confirmation) {
            clientErrors.password_confirmation = '';
        }
    } else if (field === 'password_confirmation') {
        if (!form.password_confirmation) {
            clientErrors.password_confirmation = 'Please confirm your new password.';
        } else if (form.password !== form.password_confirmation) {
            clientErrors.password_confirmation = 'Passwords do not match.';
        }
    }
}

function validateAllFields() {
    validateField('password');
    validateField('password_confirmation');
    return !clientErrors.password && !clientErrors.password_confirmation;
}

function onPasswordInput() {
    clearFieldError('password');
    if (form.password_confirmation) {
        validateField('password_confirmation');
    }
}

function onPasswordConfirmationInput() {
    clearFieldError('password_confirmation');
    if (form.password_confirmation) {
        validateField('password_confirmation');
    }
}

const topError = computed(() => {
    const clientKey = Object.keys(clientErrors).find(k => !!clientErrors[k]);
    if (clientKey) return clientErrors[clientKey];

    const serverKey = Object.keys(form.errors).find(k => !!form.errors[k]);
    if (serverKey) return form.errors[serverKey];

    return '';
});

function submitResetPassword() {
    const isValid = validateAllFields();
    if (!isValid) return;

    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>
