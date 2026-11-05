<template>
    <AppLayout ref="layoutRef">
        <div class="space-y-6 max-w-4xl mx-auto">
            <!-- Header Title -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-5 sm:p-6 rounded-2xl border border-gray-200/90 shadow-2xs">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-[#B31942]">My Profile</h1>
                    <p class="text-xs sm:text-sm text-[#0A3161]/70 mt-0.5">
                        View and update your personal information and contact details
                    </p>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/20">
                        {{ (form.role || 'user').toUpperCase() }}
                    </span>
                    <span
                        v-if="user?.is_verified"
                        class="px-3 py-1 rounded-full text-xs font-bold bg-[#EAF1F8] text-[#0A3161] border border-[#0A3161]/30 flex items-center space-x-1"
                    >
                        <svg class="w-3.5 h-3.5 text-[#0A3161]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Verified Account</span>
                    </span>
                    <span
                        v-else
                        class="px-3 py-1 rounded-full text-xs font-bold bg-[#FDF0F3] text-[#B31942] border border-[#B31942]/30 flex items-center space-x-1"
                    >
                        <svg class="w-3.5 h-3.5 text-[#B31942]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <span>Unverified Email</span>
                    </span>
                </div>
            </div>

            <!-- Profile Edit Form Card -->
            <div class="bg-white rounded-2xl border border-gray-200/90 shadow-2xs p-6 sm:p-8 space-y-6">
                <!-- User Summary Banner -->
                <div class="flex items-center space-x-4 pb-6 border-b border-gray-100">
                    <div class="relative shrink-0">
                        <img
                            :src="photoPreview"
                            alt="Profile photo"
                            class="w-16 h-16 rounded-2xl object-cover border border-gray-200 shadow-xs"
                        >
                        <input
                            ref="photoInput"
                            type="file"
                            accept="image/*"
                            class="hidden"
                            @change="onProfilePhotoSelected"
                        >
                        <button
                            type="button"
                            @click="photoInput?.click()"
                            class="absolute -bottom-2 -right-2 rounded-full bg-[#0A3161] px-2.5 py-1 text-[10px] font-bold text-white shadow hover:bg-[#06254A] cursor-pointer"
                        >
                            Change
                        </button>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-[#0A3161]">{{ form.name || 'User Profile' }}</h2>
                        <p class="text-xs text-gray-500">{{ form.email }}</p>
                        <p class="mt-1 text-[11px] text-gray-400">Choose a JPG, JPEG, PNG, GIF (max 2 MB).</p>
                        <span v-if="errors.profile_photo" class="text-[11px] text-[#B31942] font-semibold mt-1 block">
                            {{ errors.profile_photo[0] || errors.profile_photo }}
                        </span>
                        <div class="flex items-center space-x-3 text-[11px] text-gray-400 mt-1">
                            <span>Registered: {{ user?.created_at || 'Recently' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Form Fields -->
                <form @submit.prevent="submitProfileUpdate" novalidate class="space-y-6">
                    <!-- Personal Details Section -->
                    <div>
                        <h3 class="text-xs font-bold text-[#B31942] uppercase tracking-wider mb-4">Personal Details</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- First Name -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">First Name *</label>
                                <input
                                    v-model="form.first_name"
                                    @input="validateNameInput('first_name')"
                                    type="text"
                                    maxlength="100"
                                    placeholder="Enter first name"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                />
                                <span v-if="errors.first_name" class="text-[11px] text-[#B31942] font-semibold mt-1 block">
                                    {{ errors.first_name[0] || errors.first_name }}
                                </span>
                            </div>

                            <!-- Last Name -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Last Name *</label>
                                <input
                                    v-model="form.last_name"
                                    @input="validateNameInput('last_name')"
                                    type="text"
                                    maxlength="100"
                                    placeholder="Enter last name"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                />
                                <span v-if="errors.last_name" class="text-[11px] text-[#B31942] font-semibold mt-1 block">
                                    {{ errors.last_name[0] || errors.last_name }}
                                </span>
                            </div>

                            <!-- Email Address with Domain Validation Feedback -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Email Address *</label>
                                <input
                                    v-model="form.email"
                                    type="email"
                                    maxlength="100"
                                    disabled
                                    placeholder="Enter email address"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-100 border border-gray-200 rounded-xl text-gray-500 cursor-not-allowed"
                                />
                                <span v-if="errors.email" class="text-[11px] text-[#B31942] font-semibold mt-1 block">
                                    {{ errors.email }}
                                </span>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Phone Number</label>
                                <div class="flex items-stretch rounded-xl border border-gray-200 bg-gray-50 focus-within:bg-white focus-within:border-[#0A3161] focus-within:ring-2 focus-within:ring-[#0A3161]/25 transition-all overflow-hidden">
                                    <!-- Country Code attached on left side of input -->
                                    <div class="relative flex items-center bg-gray-100/80 border-r border-gray-200 shrink-0">
                                        <select
                                            v-model="form.country_code"
                                            class="h-full pl-2.5 pr-6 py-2.5 bg-transparent text-[#0A3161] font-bold text-xs outline-none cursor-pointer appearance-none"
                                            aria-label="Country Code"
                                        >
                                            <option v-for="c in countryCodesList" :key="c.code + (c.name || '')" :value="c.code">
                                                {{ c.name ? `${c.code} (${c.name})` : c.code }}
                                            </option>
                                        </select>
                                        <div class="pointer-events-none absolute right-1.5 flex items-center text-gray-400">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <polyline points="6 9 12 15 18 9"></polyline>
                                            </svg>
                                        </div>
                                    </div>
                                    <!-- Phone Number Input attached on right side -->
                                    <input
                                        v-model="form.phone"
                                        @input="form.phone = form.phone.replace(/\D/g, '').slice(0, 11)"
                                        type="tel"
                                        inputmode="numeric"
                                        maxlength="11"
                                        placeholder="555-0199"
                                        class="w-full px-3 py-2.5 bg-transparent text-gray-900 text-xs outline-none placeholder:text-gray-400"
                                    />
                                </div>
                            </div>

                            <!-- Date of Birth -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Date of Birth</label>
                                <input
                                    v-model="form.dob"
                                    type="date"
                                    :max="adultDobCutoff"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                />
                            </div>

                            <!-- Marital Status -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Marital Status</label>
                                <select
                                    v-model="form.marital_status"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                >
                                    <option value="">Select status...</option>
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Divorced">Divorced</option>
                                    <option value="Widowed">Widowed</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Address & Location Section -->
                    <div class="pt-4 border-t border-gray-100">
                        <h3 class="text-xs font-bold text-[#B31942] uppercase tracking-wider mb-4">Address & Location</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Address -->
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Address</label>
                                <input
                                    v-model="form.address"
                                    type="text"
                                    placeholder="Enter street and house number"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                />
                            </div>

                            <!-- Country -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Country</label>
                                <input
                                    v-model="form.country"
                                    type="text"
                                    placeholder="e.g. Switzerland, USA"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                />
                            </div>
                            <!-- City -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">City</label>
                                <input
                                    v-model="form.city"
                                    type="text"
                                    placeholder="e.g. Zurich, New York"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                />
                            </div>

                            <!-- Pincode / Postal Code -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Pincode / Postal Code</label>
                                <input
                                    v-model="form.pincode"
                                    type="text"
                                    maxlength="10"
                                    inputmode="text"
                                    autocomplete="postal-code"
                                    placeholder="e.g. A1B2C"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                />
                            </div>

                            <!-- Nationality -->
                            <div>
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Nationality</label>
                                <input
                                    v-model="form.nationality"
                                    type="text"
                                    placeholder="e.g. Swiss, American"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                />
                            </div>

                            <!-- Insurance -->
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Insurance Information</label>
                                <input
                                    v-model="form.insurance"
                                    type="text"
                                    placeholder="e.g. Health Insurance policy"
                                    class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-200 rounded-xl text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0A3161]/30 focus:border-[#0A3161]"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Submit Actions -->
                    <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-100">
                        <Link
                            href="/dashboard"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold border border-gray-200 text-gray-700 hover:bg-gray-50 transition-colors"
                        >
                            Back to Dashboard
                        </Link>
                        <button
                            type="submit"
                            :disabled="isSubmitting"
                            class="px-6 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50 flex items-center space-x-2"
                        >
                            <svg v-if="isSubmitting" class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ isSubmitting ? 'Saving Changes...' : 'Save Profile Changes' }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Security & Change Password Card -->
            <div class="bg-white rounded-2xl border border-gray-200/90 shadow-2xs p-6 sm:p-8 space-y-6">
                <!-- Section Header -->
                <div class="pb-4 border-b border-gray-100">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#EAF1F8] text-[#0A3161] flex items-center justify-center font-bold">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-[#B31942]">Security & Change Password</h2>
                            <p class="text-xs text-[#0A3161]/70 mt-0.5">
                                Ensure your account uses a secure password with at least 8 characters
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Password Form -->
                <form @submit.prevent="submitChangePassword" novalidate class="space-y-4 max-w-xl">
                    <!-- Current Password -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Current Password *</label>
                        <div class="relative group">
                            <input
                                v-model="passwordForm.current_password"
                                :type="showCurrentPassword ? 'text' : 'password'"
                                placeholder="Enter current password"
                                :class="[
                                    'w-full px-3.5 pr-11 py-2.5 text-xs bg-gray-50 border rounded-xl text-gray-900 outline-none transition-all',
                                    passwordErrors.current_password
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                            <button
                                type="button"
                                @click="showCurrentPassword = !showCurrentPassword"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-[#0A3161] cursor-pointer focus:outline-none transition-colors"
                                :title="showCurrentPassword ? 'Hide password' : 'Show password'"
                                aria-label="Toggle current password visibility"
                            >
                                <svg v-if="showCurrentPassword" class="w-5 h-5 text-[#0A3161]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                                <svg v-else class="w-5 h-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            </button>
                        </div>
                        <span v-if="passwordErrors.current_password" class="text-xs text-[#B31942] font-semibold mt-1 block">
                            {{ Array.isArray(passwordErrors.current_password) ? passwordErrors.current_password[0] : passwordErrors.current_password }}
                        </span>
                    </div>

                    <!-- New Password -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">New Password *</label>
                        <div class="relative group">
                            <input
                                v-model="passwordForm.password"
                                :type="showNewPassword ? 'text' : 'password'"
                                placeholder="Create strong password"
                                :class="[
                                    'w-full px-3.5 pr-11 py-2.5 text-xs bg-gray-50 border rounded-xl text-gray-900 outline-none transition-all',
                                    passwordErrors.password
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
                            <button
                                type="button"
                                @click="showNewPassword = !showNewPassword"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-[#0A3161] cursor-pointer focus:outline-none transition-colors"
                                :title="showNewPassword ? 'Hide password' : 'Show password'"
                                aria-label="Toggle new password visibility"
                            >
                                <svg v-if="showNewPassword" class="w-5 h-5 text-[#0A3161]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                                <svg v-else class="w-5 h-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            </button>
                        </div>
                        <span v-if="passwordErrors.password" class="text-xs text-[#B31942] font-semibold mt-1 block">
                            {{ Array.isArray(passwordErrors.password) ? passwordErrors.password[0] : passwordErrors.password }}
                        </span>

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

                    <!-- Confirm New Password -->
                    <div>
                        <label class="block text-xs font-bold text-[#0A3161] mb-1.5">Confirm New Password *</label>
                        <div class="relative group">
                            <input
                                v-model="passwordForm.password_confirmation"
                                :type="showConfirmPassword ? 'text' : 'password'"
                                placeholder="Re-enter new password"
                                :class="[
                                    'w-full px-3.5 pr-11 py-2.5 text-xs bg-gray-50 border rounded-xl text-gray-900 outline-none transition-all',
                                    passwordErrors.password_confirmation
                                        ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200 bg-red-50/30'
                                        : 'border-gray-200 focus:border-[#0A3161] focus:ring-2 focus:ring-[#0A3161]/20'
                                ]"
                            />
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
                        <span v-if="passwordErrors.password_confirmation" class="text-xs text-[#B31942] font-semibold mt-1 block">
                            {{ Array.isArray(passwordErrors.password_confirmation) ? passwordErrors.password_confirmation[0] : passwordErrors.password_confirmation }}
                        </span>
                    </div>

                    <!-- Change Password Submit Button -->
                    <div class="pt-2">
                        <button
                            type="submit"
                            :disabled="isChangingPassword"
                            class="px-6 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#0A3161] hover:bg-[#06254A] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50 flex items-center space-x-2"
                        >
                            <svg v-if="isChangingPassword" class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ isChangingPassword ? 'Updating Password...' : 'Update Password' }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- <section v-if="form.role !== 'admin'" class="rounded-2xl border border-[#B31942]/30 bg-[#FDF0F3] p-6 sm:p-8">
                <h2 class="text-sm font-bold text-[#B31942]">Deactivate account</h2>
                <p class="mt-2 text-xs leading-5 text-[#B31942]">
                    Deactivating your account signs you out and prevents future sign-in. Contact an administrator if you need your account reactivated.
                </p>
                <button
                    type="button"
                    :disabled="isDeactivating"
                    @click="deactivateAccount"
                    class="mt-4 rounded-xl bg-[#B31942] px-5 py-2.5 text-xs font-bold text-white transition-colors hover:bg-[#941334] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ isDeactivating ? 'Deactivating...' : 'Deactivate my account' }}
                </button>
            </section> -->
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import { COUNTRY_CODES } from '@/constants/countryCodes';

const layoutRef = ref(null);
const isSubmitting = ref(false);
const errors = ref({});
const photoInput = ref(null);
const selectedPhoto = ref(null);

const props = defineProps({
    user: {
        type: Object,
        default: () => ({})
    }
});

const countryCodesList = COUNTRY_CODES;
const photoPreview = ref(props.user?.profile_photo_url || '/user-placeholder.svg');

const form = ref({
    first_name: props.user?.first_name || '',
    last_name: props.user?.last_name || '',
    name: props.user?.name || '',
    email: props.user?.email || '',
    country_code: props.user?.country_code || '+1',
    phone: props.user?.phone || '',
    pincode: props.user?.pincode || '',
    dob: props.user?.dob || '',
    address: props.user?.address || '',
    city: props.user?.city || '',
    country: props.user?.country || '',
    nationality: props.user?.nationality || '',
    marital_status: props.user?.marital_status || '',
    insurance: props.user?.insurance || '',
    desired_job: props.user?.desired_job || '',
    role: props.user?.role || 'user',
});

const adultDobCutoff = (() => {
    const date = new Date();
    date.setFullYear(date.getFullYear() - 18);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
})();

// Change Password Reactive State
const passwordForm = ref({
    current_password: '',
    password: '',
    password_confirmation: '',
});
const isChangingPassword = ref(false);
const passwordErrors = ref({});
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);
const isDeactivating = ref(false);

const passwordChecks = computed(() => {
    const p = passwordForm.value.password || '';
    const fn = (form.value.first_name || '').trim().toLowerCase();
    const ln = (form.value.last_name || '').trim().toLowerCase();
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

function getInitials(name) {
    if (!name) return 'U';
    const parts = name.trim().split(' ');
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return name.slice(0, 2).toUpperCase();
}

function onProfilePhotoSelected(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    selectedPhoto.value = file;
    photoPreview.value = URL.createObjectURL(file);
}

function validateNameInput(field) {
    const value = (form.value[field] || '').trim();
    if (/^[0-9]/.test(value)) {
        errors.value[field] = [`${field === 'first_name' ? 'First' : 'Last'} name cannot start with a number.`];
        return false;
    }

    delete errors.value[field];
    return true;
}

async function submitProfileUpdate() {
    isSubmitting.value = true;
    errors.value = {};

    const fn = (form.value.first_name || '').trim();
    if (!fn) {
        layoutRef.value?.triggerToast('First name is required');
        isSubmitting.value = false;
        return;
    }
    if (!validateNameInput('first_name')) {
        layoutRef.value?.triggerToast(errors.value.first_name[0]);
        isSubmitting.value = false;
        return;
    }
    const ln = (form.value.last_name || '').trim();
    if (!ln) {
        layoutRef.value?.triggerToast('Last name is required');
        isSubmitting.value = false;
        return;
    }
    if (!validateNameInput('last_name')) {
        layoutRef.value?.triggerToast(errors.value.last_name[0]);
        isSubmitting.value = false;
        return;
    }
    if (form.value.pincode && form.value.pincode.trim()) {
        const pin = form.value.pincode.trim();
        if (!/^[0-9a-zA-Z]{5,10}$/.test(pin)) {
            layoutRef.value?.triggerToast('Pincode must be between 5 and 10 alphanumeric characters');
            isSubmitting.value = false;
            return;
        }
    }

    try {
        const payload = new FormData();
        Object.entries(form.value).forEach(([key, value]) => {
            if (value !== null && value !== undefined) payload.append(key, value);
        });
        if (selectedPhoto.value) payload.append('profile_photo', selectedPhoto.value);

        const res = await axios.post('/api/v1/profile', payload);

        if (res.data?.status === 'success') {
            form.value.name = `${form.value.first_name} ${form.value.last_name}`.trim();
            photoPreview.value = res.data.data?.profile_photo_url || '/user-placeholder.svg';
            selectedPhoto.value = null;
            if (photoInput.value) photoInput.value.value = '';
            layoutRef.value?.triggerToast('Profile updated successfully');
        }
    } catch (err) {
        if (err.response?.status === 422 && err.response.data?.errors) {
            errors.value = err.response.data.errors;
            layoutRef.value?.triggerToast(err.response.data.message || 'Please fix the errors');
        } else {
            console.error('Failed to update profile:', err);
            layoutRef.value?.triggerToast('Failed to update profile');
        }
    } finally {
        isSubmitting.value = false;
    }
}

async function submitChangePassword() {
    passwordErrors.value = {};

    // Comprehensive client-side validation
    let hasError = false;
    if (!passwordForm.value.current_password) {
        passwordErrors.value.current_password = ['Please enter your current password.'];
        hasError = true;
    }

    const c = passwordChecks.value;
    if (!passwordForm.value.password) {
        passwordErrors.value.password = ['Please enter your new password.'];
        hasError = true;
    } else if (!c.length) {
        passwordErrors.value.password = ['New password must be at least 8 characters long.'];
        hasError = true;
    } else if (!c.uppercase) {
        passwordErrors.value.password = ['New password must include at least one uppercase letter (A-Z).'];
        hasError = true;
    } else if (!c.lowercase) {
        passwordErrors.value.password = ['New password must include at least one lowercase letter (a-z).'];
        hasError = true;
    } else if (!c.number) {
        passwordErrors.value.password = ['New password must include at least one numeric digit (0-9).'];
        hasError = true;
    } else if (!c.special) {
        passwordErrors.value.password = ['New password must include at least one special character (!@#$%^&*...).'];
        hasError = true;
    } else if (!c.noName) {
        passwordErrors.value.password = ['To prevent fraud, password cannot contain your first or last name.'];
        hasError = true;
    }

    if (!passwordForm.value.password_confirmation) {
        passwordErrors.value.password_confirmation = ['Please confirm your new password.'];
        hasError = true;
    } else if (passwordForm.value.password !== passwordForm.value.password_confirmation) {
        passwordErrors.value.password_confirmation = ['Passwords do not match.'];
        hasError = true;
    }

    if (hasError) {
        layoutRef.value?.triggerToast('Please correct the errors in the password form.');
        return;
    }

    isChangingPassword.value = true;

    try {
        const res = await axios.post('/api/v1/profile/password', {
            ...passwordForm.value,
            _method: 'PUT'
        });

        if (res.data?.status === 'success') {
            layoutRef.value?.triggerToast(res.data.message || 'Password changed successfully!');
            passwordForm.value.current_password = '';
            passwordForm.value.password = '';
            passwordForm.value.password_confirmation = '';
        }
    } catch (err) {
        if (err.response?.status === 422 && err.response.data?.errors) {
            passwordErrors.value = err.response.data.errors;
            layoutRef.value?.triggerToast(err.response.data.message || 'Please fix the password errors');
        } else {
            console.error('Failed to change password:', err);
            layoutRef.value?.triggerToast(err.response?.data?.message || 'Failed to change password');
        }
    } finally {
        isChangingPassword.value = false;
    }
}

async function deactivateAccount() {
    if (!window.confirm('Deactivate your account and sign out? You will need an administrator to reactivate it.')) {
        return;
    }

    isDeactivating.value = true;
    try {
        await axios.post('/api/v1/account/deactivate');
        window.location.assign('/login');
    } catch (error) {
        console.error('Failed to deactivate account:', error);
        layoutRef.value?.triggerToast(error.response?.data?.message || 'Failed to deactivate account');
        isDeactivating.value = false;
    }
}
</script>
