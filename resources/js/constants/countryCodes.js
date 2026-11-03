/**
 * Global Country Codes list for all forms in the project.
 * Single source of truth for country calling codes across Register, Profile, Admin User Create/Edit.
 */
export const COUNTRY_CODES = [
    { code: '+1'},
    { code: '+44'},
    { code: '+91'},
    { code: '+61'},
    { code: '+49'},
    { code: '+33'},
    { code: '+81'},
    { code: '+86'},
    { code: '+971'},
    { code: '+65'},
    { code: '+60'},
    { code: '+64'},
    { code: '+41'},
    { code: '+31'},
    { code: '+34'},
    { code: '+39'},
    { code: '+55'},
    { code: '+27'},
    { code: '+966'},
    { code: '+63'},
    { code: '+92'},
    { code: '+880'},
    { code: '+94'},
    { code: '+977'},
];

/**
 * Array of just the string codes, e.g. ['+1', '+44', ...]
 */
export const COUNTRY_CODE_STRINGS = COUNTRY_CODES.map(c => c.code);

/**
 * Split a unified phone string (e.g. "+1 555-0123") into country_code and phone
 */
export function splitPhoneInput(value, defaultCode = '+1') {
    const input = (value || '').trim();
    if (!input) {
        return { country_code: defaultCode, phone: '' };
    }

    // Try finding matching country code prefix (longest match first)
    const sortedCodes = [...COUNTRY_CODE_STRINGS].sort((a, b) => b.length - a.length);
    const matched = sortedCodes.find(code => input.startsWith(code));

    if (matched) {
        return {
            country_code: matched,
            phone: input.slice(matched.length).trim().replace(/^[-\s]+/, ''),
        };
    }

    return {
        country_code: defaultCode,
        phone: input,
    };
}

