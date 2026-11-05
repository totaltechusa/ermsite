<template>
    <div class="min-h-screen flex flex-col bg-[#F4F6F9] text-gray-800">
        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col items-center justify-center p-4 sm:p-6 my-6">

            <!-- Register Card -->
            <div class="w-full max-w-xl bg-white border border-gray-200/80 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/40">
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
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#B31942]">Create Account</h1>
                    <p class="text-xs sm:text-sm font-medium text-[#0A3161]/70 mt-1.5">
                        Sign up for Employee Relationship Management
                    </p>
                </div>

                <!-- Top Error Alert -->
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

                <p
                    v-if="props.status"
                    class="mb-5 p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-[#0A3161] text-xs font-semibold"
                >
                    {{ props.status }}
                </p>

                <section v-if="otpStep" class="space-y-4">
                    <div class="text-center">
                        <h2 class="text-lg font-bold text-[#0A3161]">Verify your email</h2>
                        <p class="mt-2 text-sm text-gray-600">
                            Enter the 6-digit code we sent to
                            <strong class="text-[#0A3161]">{{ otpEmail }}</strong>.
                        </p>
                    </div>

                    <form @submit.prevent="submitOtp" class="space-y-3">
                        <label for="registration-otp" class="block text-xs font-bold text-[#0A3161]">
                            Verification code
                        </label>
                        <input
                            id="registration-otp"
                            v-model="otpForm.otp"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="6"
                            required
                            class="w-full px-3.5 py-3 bg-gray-50 focus:bg-white text-center text-lg tracking-[0.4em] rounded-xl border border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20 outline-none"
                            placeholder="000000"
                        />
                        <p
                            v-if="Object.keys(otpForm.errors).length || Object.keys(resendForm.errors).length"
                            class="text-xs text-[#B31942] font-semibold"
                        >
                            {{ Object.values(otpForm.errors)[0] || Object.values(resendForm.errors)[0] }}
                        </p>
                        <button
                            type="submit"
                            :disabled="otpForm.processing || otpForm.otp.length !== 6"
                            class="w-full bg-[#0A3161] hover:bg-[#07244a] text-white font-bold text-sm py-3 px-4 rounded-xl transition-all cursor-pointer disabled:opacity-50"
                        >
                            {{ otpForm.processing ? 'Verifying...' : 'Verify email and create account' }}
                        </button>
                    </form>

                    <div class="flex items-center justify-between text-xs">
                        <button
                            type="button"
                            :disabled="resendForm.processing"
                            @click="resendOtp"
                            class="font-bold text-[#0A3161] hover:underline cursor-pointer disabled:opacity-50"
                        >
                            {{ resendForm.processing ? 'Sending...' : 'Resend code' }}
                        </button>
                        <button
                            type="button"
                            :disabled="cancelForm.processing"
                            @click="cancelRegistration"
                            class="font-semibold text-gray-500 hover:text-[#B31942] hover:underline cursor-pointer disabled:opacity-50"
                        >
                            Change signup details
                        </button>
                    </div>
                </section>

                <!-- Form -->
                <form v-else @submit.prevent="submitRegister" novalidate class="space-y-4">
                    <!-- First & Last Name (2 columns) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <!-- First Name -->
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">First Name *</label>
                            <input
                                v-model="form.first_name"
                                @input="onNameInput('first_name')"
                                type="text"
                                maxlength="100"
                                autofocus
                                placeholder="e.g. John"
                                :class="[
                                    'w-full px-3.5 py-2.5 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all placeholder:text-gray-400 outline-none',
                                    hasFieldError('first_name')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                            <p v-if="hasFieldError('first_name')" class="text-xs text-[#B31942] font-semibold mt-1">
                                {{ getFieldError('first_name') }}
                            </p>
                        </div>

                        <!-- Last Name -->
                        <div>
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Last Name *</label>
                            <input
                                v-model="form.last_name"
                                @input="onNameInput('last_name')"
                                type="text"
                                maxlength="100"
                                placeholder="e.g. Doe"
                                :class="[
                                    'w-full px-3.5 py-2.5 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all placeholder:text-gray-400 outline-none',
                                    hasFieldError('last_name')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                            <p v-if="hasFieldError('last_name')" class="text-xs text-[#B31942] font-semibold mt-1">
                                {{ getFieldError('last_name') }}
                            </p>
                        </div>
                    </div>

                    <!-- Email Address with Real-time Domain Verification -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-[#0A3161]">Email Address *</label>
                            <span v-if="isCheckingDomain" class="text-[11px] text-[#0A3161] flex items-center space-x-1 font-medium">
                                <svg class="animate-spin h-3 w-3 text-[#0A3161]" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span>Verifying domain...</span>
                            </span>
                            <span v-else-if="domainVerified" class="text-[11px] text-[#0A3161] font-bold flex items-center space-x-1">
                                <svg class="w-3.5 h-3.5 text-[#0A3161]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <span>Domain verified</span>
                            </span>
                        </div>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-[#0A3161] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                </svg>
                            </div>
                            <input
                                v-model="form.email"
                                @input="onEmailInput"
                                type="email"
                                maxlength="100"
                                placeholder="name@company.com"
                                :class="[
                                    'w-full pl-10 pr-4 py-2.5 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all placeholder:text-gray-400 outline-none',
                                    hasFieldError('email')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : domainVerified
                                            ? 'border-blue-300 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                            : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                        </div>
                        <!-- <p v-if="hasFieldError('email')" class="text-xs text-[#B31942] font-semibold mt-1">
                            {{ getFieldError('email') }}
                        </p> -->
                        <p v-if="isCheckingDomain">Checking email domain...</p>
                        <p v-else-if="clientErrors.email" class="text-red-500">
                            {{ clientErrors.email }}
                        </p>
                    </div>

                    <!-- Phone Number & Pincode -->
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                        <div class="sm:col-span-8">
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">
                                Phone Number <span class="text-gray-400 font-normal">(Optional)</span>
                            </label>
                            <div
                                :class="[
                                    'flex items-stretch rounded-xl border bg-gray-50/80 transition-all overflow-hidden',
                                    hasFieldError('phone')
                                        ? 'border-red-400 focus-within:ring-2 focus-within:ring-red-200'
                                        : 'border-gray-200 focus-within:border-[#0A3161] focus-within:ring-2 focus-within:ring-[#0A3161]/20'
                                ]"
                            >
                                <div class="relative flex items-center bg-gray-100/80 border-r border-gray-200 shrink-0">
                                    <select
                                        v-model="form.country_code"
                                        class="h-full pl-2.5 pr-6 py-2.5 bg-transparent text-[#0A3161] font-bold text-xs outline-none cursor-pointer appearance-none"
                                        aria-label="Country Code"
                                    >
                                        <option v-for="countryCode in countryCodes" :key="countryCode.code" :value="countryCode.code">
                                            {{ countryCode.code }}
                                        </option>
                                    </select>
                                    <div class="pointer-events-none absolute right-1.5 flex items-center text-gray-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <polyline points="6 9 12 15 18 9"></polyline>
                                        </svg>
                                    </div>
                                </div>
                                <input
                                    v-model="phoneInput"
                                    @input="onPhoneInput"
                                    type="tel"
                                    inputmode="numeric"
                                    autocomplete="tel-national"
                                    maxlength="11"
                                    placeholder="555-0123"
                                    class="w-full px-3.5 py-2.5 bg-transparent text-gray-900 text-sm outline-none placeholder:text-gray-400"
                                />
                            </div>
                            <p v-if="hasFieldError('phone')" class="text-xs text-[#B31942] font-semibold mt-1">
                                {{ getFieldError('phone') }}
                            </p>
                        </div>

                        <div class="sm:col-span-4">
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Pincode</label>
                            <input
                                v-model="form.pincode"
                                @input="clearFieldError('pincode')"
                                type="text"
                                maxlength="10"
                                inputmode="text"
                                autocomplete="postal-code"
                                placeholder="e.g. A1B2C"
                                :class="[
                                    'w-full px-3.5 py-2.5 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all placeholder:text-gray-400 outline-none',
                                    hasFieldError('pincode')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                            <p v-if="hasFieldError('pincode')" class="text-xs text-[#B31942] font-semibold mt-1">
                                {{ getFieldError('pincode') }}
                            </p>
                        </div>

                        <div class="sm:col-span-4">
                            <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Date of Birth *</label>
                            <input
                                v-model="form.dob"
                                @input="clearFieldError('dob')"
                                type="date"
                                :max="adultDobCutoff"
                                :class="[
                                    'w-full px-3.5 py-2.5 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all outline-none',
                                    hasFieldError('dob')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                            <p v-if="hasFieldError('dob')" class="text-xs text-[#B31942] font-semibold mt-1">
                                {{ getFieldError('dob') }}
                            </p>
                            <p v-else class="mt-1 text-[11px] text-[#0A3161]/70">You must be at least 18 years old to register.</p>
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Password *</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-[#0A3161] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </div>
                            <input
                                v-model="form.password"
                                @input="onPasswordInput"
                                :type="showPassword ? 'text' : 'password'"
                                placeholder="Create strong password"
                                :class="[
                                    'w-full pl-10 pr-11 py-2.5 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all placeholder:text-gray-400 outline-none',
                                    hasFieldError('password')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                            <!-- Eye Toggle Button -->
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

                        <!-- Live Password Complexity Checklist -->
                        <div class="mt-2.5 p-3 rounded-xl bg-[#EAF1F8]/50 border border-[#0A3161]/15 space-y-1.5">
                            <p class="text-[11px] font-bold text-[#0A3161] uppercase tracking-wider mb-1">
                                Password Requirements:
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1 text-xs">
                                <div class="flex items-center space-x-1.5" :class="passwordChecks.length ? 'text-[#0A3161] font-semibold' : 'text-gray-500'">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <polyline v-if="passwordChecks.length" points="20 6 9 17 4 12" stroke-width="3"></polyline>
                                        <circle v-else cx="12" cy="12" r="9" stroke-width="2"></circle>
                                    </svg>
                                    <span>At least 8 characters</span>
                                </div>
                                <div class="flex items-center space-x-1.5" :class="passwordChecks.uppercase ? 'text-[#0A3161] font-semibold' : 'text-gray-500'">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <polyline v-if="passwordChecks.uppercase" points="20 6 9 17 4 12" stroke-width="3"></polyline>
                                        <circle v-else cx="12" cy="12" r="9" stroke-width="2"></circle>
                                    </svg>
                                    <span>1 capital letter (A-Z)</span>
                                </div>
                                <div class="flex items-center space-x-1.5" :class="passwordChecks.lowercase ? 'text-[#0A3161] font-semibold' : 'text-gray-500'">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <polyline v-if="passwordChecks.lowercase" points="20 6 9 17 4 12" stroke-width="3"></polyline>
                                        <circle v-else cx="12" cy="12" r="9" stroke-width="2"></circle>
                                    </svg>
                                    <span>1 small letter (a-z)</span>
                                </div>
                                <div class="flex items-center space-x-1.5" :class="passwordChecks.number ? 'text-[#0A3161] font-semibold' : 'text-gray-500'">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <polyline v-if="passwordChecks.number" points="20 6 9 17 4 12" stroke-width="3"></polyline>
                                        <circle v-else cx="12" cy="12" r="9" stroke-width="2"></circle>
                                    </svg>
                                    <span>1 number (0-9)</span>
                                </div>
                                <div class="flex items-center space-x-1.5" :class="passwordChecks.special ? 'text-[#0A3161] font-semibold' : 'text-gray-500'">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <polyline v-if="passwordChecks.special" points="20 6 9 17 4 12" stroke-width="3"></polyline>
                                        <circle v-else cx="12" cy="12" r="9" stroke-width="2"></circle>
                                    </svg>
                                    <span>1 special character (!@#$...)</span>
                                </div>
                                <div class="flex items-center space-x-1.5" :class="passwordChecks.noName ? 'text-[#0A3161] font-semibold' : 'text-[#B31942] font-semibold'">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <polyline v-if="passwordChecks.noName" points="20 6 9 17 4 12" stroke-width="3"></polyline>
                                        <line v-else x1="18" y1="6" x2="6" y2="18" stroke-width="2.5"></line>
                                        <line v-if="!passwordChecks.noName" x1="6" y1="6" x2="18" y2="18" stroke-width="2.5"></line>
                                    </svg>
                                    <span>Cannot contain your name</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Confirm Password Field -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Confirm Password *</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 group-focus-within:text-[#0A3161] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </div>
                            <input
                                v-model="form.password_confirmation"
                                @input="clearFieldError('password_confirmation')"
                                :type="showConfirmPassword ? 'text' : 'password'"
                                placeholder="Re-enter your password"
                                :class="[
                                    'w-full pl-10 pr-11 py-2.5 bg-gray-50/80 hover:bg-gray-50 focus:bg-white text-gray-900 text-sm rounded-xl border transition-all placeholder:text-gray-400 outline-none',
                                    hasFieldError('password_confirmation')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                            <!-- Eye Toggle Button -->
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
                        :disabled="form.processing || isCheckingDomain"
                        class="w-full bg-[#0A3161] hover:bg-[#07244a] active:bg-[#051c38] text-white font-bold text-sm py-3 px-4 rounded-xl shadow-xs hover:shadow-md transition-all active:scale-[0.99] cursor-pointer disabled:opacity-50 flex items-center justify-center space-x-2 mt-5"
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
                        <span>{{ form.processing ? 'Sending verification code...' : 'Continue' }}</span>
                    </button>

                    <!-- Link to Sign In -->
                    <div class="text-center pt-2">
                        <p class="text-xs text-gray-500 font-medium">
                            Already have an account?
                            <Link href="/login" class="font-bold text-[#B31942] hover:underline ml-1 cursor-pointer">
                                Sign In
                            </Link>
                        </p>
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
import { ref, reactive, computed, onBeforeUnmount, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { COUNTRY_CODES } from '@/constants/countryCodes';

const currentYear = new Date().getFullYear();
const props = defineProps({
    status: { type: String, default: '' },
    pendingVerification: { type: Boolean, default: false },
    pendingEmail: { type: String, default: '' },
    registrationDetails: { type: Object, default: () => ({}) },
});
const countryCodes = COUNTRY_CODES;
const otpStep = ref(props.pendingVerification);
const otpEmail = ref(props.pendingEmail);
watch(
    () => props.pendingVerification,
    (pending) => {
        otpStep.value = pending;
        if (pending) {
            otpEmail.value = props.pendingEmail;
        }
    }
);
const showPassword = ref(false);
const showConfirmPassword = ref(false);

// Track whether the form has been submitted at least once.
// Validation errors are only shown after the first submit attempt.
const hasAttemptedSubmit = ref(false);

const form = useForm({
    first_name: props.registrationDetails.first_name || '',
    last_name: props.registrationDetails.last_name || '',
    email: props.registrationDetails.email || '',
    country_code: props.registrationDetails.country_code || '+1',
    phone: props.registrationDetails.phone || '',
    pincode: props.registrationDetails.pincode || '',
    address: props.registrationDetails.address || '',
    city: props.registrationDetails.city || '',
    state: props.registrationDetails.state || '',
    country: props.registrationDetails.country || '',
    dob: props.registrationDetails.dob || '',
    nationality: props.registrationDetails.nationality || '',
    password: '',
    password_confirmation: '',
});
const adultDobCutoff = (() => {
    const date = new Date();
    date.setFullYear(date.getFullYear() - 18);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
})();
const phoneInput = ref(props.registrationDetails.phone || '');
const otpForm = useForm({ otp: '' });
const resendForm = useForm({});
const cancelForm = useForm({});

// Client-side validation errors
const clientErrors = reactive({
    first_name: '',
    last_name: '',
    email: '',
    dob: '',
    phone: '',
    pincode: '',
    password: '',
    password_confirmation: '',
});

// Domain verification state
const isCheckingDomain = ref(false);
const domainVerified = ref(false);
let domainCheckTimeout = null;

// Disposable fraud email domains blacklist for instant client-side feedback
const disposableDomainBlacklist = [
    'tempmail.com', 'throwawaymail.com', 'guerrillamail.com', 'guerrillamailblock.com',
    'mailinator.com', '10minutemail.com', 'dispostable.com', 'trashmail.com',
    'getairmail.com', 'maildrop.cc', 'sharklasers.com', 'spam4.me', 'fakeinbox.com',
    'emailfake.com', 'generator.email', 'crazymailing.com', 'burnermail.io'
];

// Interactive Password Checklist
const passwordChecks = computed(() => {
    const p = form.password || '';
    const fn = (form.first_name || '').trim().toLowerCase();
    const ln = (form.last_name || '').trim().toLowerCase();
    const pLower = p.toLowerCase();

    const containsFirst = fn.length >= 3 && pLower.includes(fn);
    const containsLast = ln.length >= 3 && pLower.includes(ln);

    return {
        length: p.length >= 8,
        uppercase: /[A-Z]/.test(p),
        lowercase: /[a-z]/.test(p),
        number: /[0-9]/.test(p),
        special: /[!@#$%^&*()_+\-=[\]{};':"\\|,.<>/?~`]/.test(p),
        noName: !containsFirst && !containsLast,
    };
});

const isPasswordFullyValid = computed(() => {
    const c = passwordChecks.value;
    return c.length && c.uppercase && c.lowercase && c.number && c.special && c.noName;
});

function hasFieldError(field) {
    if (!hasAttemptedSubmit.value) return false;
    return !!(clientErrors[field] || form.errors[field]);
}

function getFieldError(field) {
    if (!hasAttemptedSubmit.value) return '';
    return clientErrors[field] || form.errors[field] || '';
}

function clearFieldError(field) {
    clientErrors[field] = '';
    if (form.errors[field]) {
        form.clearErrors(field);
    }
}

function onNameInput(field) {
    clearFieldError(field);
    // If password was already typed, recheck name-in-password fraud
    if (form.password) {
        validateField('password');
    }
}

function onPhoneInput(event) {
    phoneInput.value = event.target.value.replace(/\D/g, '').slice(0, 11);
    clearFieldError('phone');
}

function onPasswordInput() {
    clearFieldError('password');
    if (form.password_confirmation) {
        validateField('password_confirmation');
    }
}

function onEmailInput() {
    const version = ++domainCheckVersion;

    clearFieldError('email');
    domainVerified.value = false;
    isCheckingDomain.value = false;

    clearTimeout(domainCheckTimeout);
    domainCheckController?.abort();

    const email = (form.email || '').trim();

    // Basic format check for immediate feedback
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        return;
    }

    isCheckingDomain.value = true;

    domainCheckTimeout = setTimeout(async () => {
        const controller = new AbortController();
        domainCheckController = controller;

        try {
            const response = await fetch('/api/v1/verify-email-domain', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ email }),
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error('Domain check failed');
            }

            const data = await response.json();

            // Ignore results for an earlier email input
            if (version !== domainCheckVersion) return;

            domainVerified.value = data.valid === true;

            clientErrors.email = domainVerified.value
                ? ''
                : data.message || 'Please enter a valid email domain.';
        } catch (error) {
            if (
                error.name === 'AbortError' ||
                version !== domainCheckVersion
            ) {
                return;
            }

            domainVerified.value = false;
            clientErrors.email =
                'Unable to verify the email domain. Please try again.';
        } finally {
            if (version === domainCheckVersion) {
                isCheckingDomain.value = false;
            }
        }
    }, 450);
}

function validateField(field) {
    clientErrors[field] = '';

    if (field === 'first_name') {
        const fn = (form.first_name || '').trim();
        if (!fn) {
            clientErrors.first_name = 'Please enter your first name.';
        } else if (/^[0-9]/.test(fn)) {
            clientErrors.first_name = 'First name cannot start with a number.';
        }
    } else if (field === 'last_name') {
        const ln = (form.last_name || '').trim();
        if (!ln) {
            clientErrors.last_name = 'Please enter your last name.';
        } else if (/^[0-9]/.test(ln)) {
            clientErrors.last_name = 'Last name cannot start with a number.';
        }
    } else if (field === 'email') {
        const email = (form.email || '').trim();
        if (!email) {
            clientErrors.email = 'Please enter your email address.';
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            clientErrors.email = 'Please enter a valid email address (e.g. name@company.com).';
        } else {
            const domain = email.split('@')[1]?.toLowerCase();
            if (disposableDomainBlacklist.includes(domain)) {
                clientErrors.email = 'Temporary/disposable email addresses are prohibited to prevent fraud.';
            }
        }
    } else if (field === 'dob') {
        if (!form.dob) {
            clientErrors.dob = 'Please enter your date of birth.';
        } else if (form.dob > adultDobCutoff) {
            clientErrors.dob = 'You must be at least 18 years old to register.';
        }
    } else if (field === 'phone') {
        const phone = phoneInput.value;
        if (phone && phone.trim()) {
            if (!/^\d{1,11}$/.test(phone.trim())) {
                clientErrors.phone = 'Phone number must contain no more than 11 digits.';
            }
        }
    } else if (field === 'pincode') {
        if (form.pincode && form.pincode.trim()) {
            const pin = form.pincode.trim();
            if (!/^[0-9a-zA-Z]{5,10}$/.test(pin)) {
                clientErrors.pincode = 'Pincode must be between 5 and 10 alphanumeric characters (letters and numbers only).';
            }
        }
    } else if (field === 'password') {
        if (!form.password) {
            clientErrors.password = 'Please enter a password.';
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

        // Also recheck password confirmation if already typed
        if (form.password_confirmation && form.password !== form.password_confirmation) {
            clientErrors.password_confirmation = 'Passwords do not match.';
        } else if (form.password_confirmation && form.password === form.password_confirmation) {
            clientErrors.password_confirmation = '';
        }
    } else if (field === 'password_confirmation') {
        if (!form.password_confirmation) {
            clientErrors.password_confirmation = 'Please confirm your password.';
        } else if (form.password !== form.password_confirmation) {
            clientErrors.password_confirmation = 'Passwords do not match.';
        }
    }
}

function validateAllFields() {
    validateField('first_name');
    validateField('last_name');
    validateField('email');
    validateField('dob');
    validateField('phone');
    validateField('pincode');
    validateField('password');
    validateField('password_confirmation');

    const errorKeys = Object.keys(clientErrors).filter(k => !!clientErrors[k]);
    return errorKeys.length === 0;
}

const topError = computed(() => {
    if (!hasAttemptedSubmit.value) return '';

    const clientKey = Object.keys(clientErrors).find(k => !!clientErrors[k]);
    if (clientKey) return clientErrors[clientKey];

    const serverKey = Object.keys(form.errors).find(k => !!form.errors[k]);
    if (serverKey) return form.errors[serverKey];

    return '';
});

function submitRegister() {
    // Mark that submit has been attempted — now validation errors become visible
    hasAttemptedSubmit.value = true;

    // Trigger comprehensive client-side validation
    const isValid = validateAllFields();
    if (!isValid) {
        return;
    }

    form.phone = phoneInput.value.trim();

    form.post('/register', {
        onSuccess: () => {
            otpEmail.value = form.email.trim();
            otpStep.value = true;
        },
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}

function submitOtp() {
    resendForm.clearErrors();
    otpForm.post('/register/verify-otp');
}

function resendOtp() {
    otpForm.clearErrors();
    resendForm.post('/register/resend-otp');
}

function cancelRegistration() {
    cancelForm.post('/register/cancel', {
        onSuccess: () => {
            otpStep.value = false;
        },
    });
}

onBeforeUnmount(() => {
    domainCheckVersion++;
    clearTimeout(domainCheckTimeout);
    domainCheckController?.abort();
});

</script>
