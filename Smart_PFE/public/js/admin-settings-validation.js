document.addEventListener('DOMContentLoaded', function() {
    // Profile Form Validation
    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        const profileNameInput = document.getElementById('profile_name');
        const profileEmailInput = document.getElementById('profile_email');
        const profilePhoneInput = document.getElementById('profile_phone');
        const profilePasswordInput = document.getElementById('profile_password');
        const profilePasswordConfirmInput = document.getElementById('profile_password_confirm');
        const profileSubmitBtn = document.getElementById('profileSubmitBtn');

        let profileValidation = {
            name: true,
            email: true,
            phone: true,
            password: true,
            passwordConfirm: true
        };

        function validateProfileName() {
            const value = profileNameInput.value.trim();
            const errorEl = document.getElementById('profile-name-error');
            const iconEl = document.getElementById('profile-name-icon');
            
            const lettersOnly = value.replace(/\s/g, '');
            const hasOnlyLettersAndSpaces = /^[a-zA-Z\s]+$/.test(value);
            
            if (value === '') {
                showError(profileNameInput, errorEl, iconEl, 'Full name is required');
                profileValidation.name = false;
            } else if (lettersOnly.length < 5) {
                showError(profileNameInput, errorEl, iconEl, 'Full name must contain at least 5 letters');
                profileValidation.name = false;
            } else if (!hasOnlyLettersAndSpaces) {
                showError(profileNameInput, errorEl, iconEl, 'Full name must contain only letters and spaces');
                profileValidation.name = false;
            } else {
                showSuccess(profileNameInput, errorEl, iconEl);
                profileValidation.name = true;
            }
            updateProfileSubmitButton();
        }

        function validateProfileEmail() {
            const value = profileEmailInput.value.trim();
            const errorEl = document.getElementById('profile-email-error');
            const iconEl = document.getElementById('profile-email-icon');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (value === '') {
                showError(profileEmailInput, errorEl, iconEl, 'Email is required');
                profileValidation.email = false;
            } else if (!emailRegex.test(value)) {
                showError(profileEmailInput, errorEl, iconEl, 'Please enter a valid email address');
                profileValidation.email = false;
            } else {
                showSuccess(profileEmailInput, errorEl, iconEl);
                profileValidation.email = true;
            }
            updateProfileSubmitButton();
        }

        function validateProfilePhone() {
            const value = profilePhoneInput.value.trim();
            const errorEl = document.getElementById('profile-phone-error');
            const iconEl = document.getElementById('profile-phone-icon');
            const phoneRegex = /^\+216\s?\d{8}$/;
            
            if (value === '') {
                clearValidation(profilePhoneInput, errorEl, iconEl);
                profileValidation.phone = true;
            } else if (!phoneRegex.test(value)) {
                showError(profilePhoneInput, errorEl, iconEl, 'Phone must be +216 followed by 8 digits');
                profileValidation.phone = false;
            } else {
                showSuccess(profilePhoneInput, errorEl, iconEl);
                profileValidation.phone = true;
            }
            updateProfileSubmitButton();
        }

        function validateProfilePassword() {
            const value = profilePasswordInput.value;
            const errorEl = document.getElementById('profile-password-error');
            const iconEl = document.getElementById('profile-password-icon');
            
            if (value === '') {
                clearValidation(profilePasswordInput, errorEl, iconEl);
                profileValidation.password = true;
            } else if (value.length < 6) {
                showError(profilePasswordInput, errorEl, iconEl, 'Password must be at least 6 characters');
                profileValidation.password = false;
            } else {
                showSuccess(profilePasswordInput, errorEl, iconEl);
                profileValidation.password = true;
            }
            
            if (profilePasswordConfirmInput.value !== '') {
                validateProfilePasswordConfirm();
            }
            updateProfileSubmitButton();
        }

        function validateProfilePasswordConfirm() {
            const password = profilePasswordInput.value;
            const confirmPassword = profilePasswordConfirmInput.value;
            const errorEl = document.getElementById('profile-password-confirm-error');
            const iconEl = document.getElementById('profile-password-confirm-icon');
            
            if (password === '' && confirmPassword === '') {
                clearValidation(profilePasswordConfirmInput, errorEl, iconEl);
                profileValidation.passwordConfirm = true;
            } else if (confirmPassword === '') {
                showError(profilePasswordConfirmInput, errorEl, iconEl, 'Please confirm your password');
                profileValidation.passwordConfirm = false;
            } else if (password !== confirmPassword) {
                showError(profilePasswordConfirmInput, errorEl, iconEl, 'Passwords do not match');
                profileValidation.passwordConfirm = false;
            } else {
                showSuccess(profilePasswordConfirmInput, errorEl, iconEl);
                profileValidation.passwordConfirm = true;
            }
            updateProfileSubmitButton();
        }

        function updateProfileSubmitButton() {
            const allValid = Object.values(profileValidation).every(state => state === true);
            profileSubmitBtn.disabled = !allValid;
        }

        profileNameInput.addEventListener('input', validateProfileName);
        profileEmailInput.addEventListener('input', validateProfileEmail);
        profilePhoneInput.addEventListener('input', validateProfilePhone);
        profilePasswordInput.addEventListener('input', validateProfilePassword);
        profilePasswordConfirmInput.addEventListener('input', validateProfilePasswordConfirm);
    }

    // Create Admin Form Validation
    const createAdminForm = document.getElementById('createAdminForm');
    if (createAdminForm) {
        const adminNameInput = document.getElementById('admin_name');
        const adminEmailInput = document.getElementById('admin_email');
        const adminPhoneInput = document.getElementById('admin_phone');
        const adminPasswordInput = document.getElementById('admin_password');
        const adminPasswordConfirmInput = document.getElementById('admin_password_confirm');
        const createAdminSubmitBtn = document.getElementById('createAdminSubmitBtn');

        let adminValidation = {
            name: false,
            email: false,
            phone: false,
            password: false,
            passwordConfirm: false
        };

        function validateAdminName() {
            const value = adminNameInput.value.trim();
            const errorEl = document.getElementById('admin-name-error');
            const iconEl = document.getElementById('admin-name-icon');
            
            const lettersOnly = value.replace(/\s/g, '');
            const hasOnlyLettersAndSpaces = /^[a-zA-Z\s]+$/.test(value);
            
            if (value === '') {
                showError(adminNameInput, errorEl, iconEl, 'Full name is required');
                adminValidation.name = false;
            } else if (lettersOnly.length < 5) {
                showError(adminNameInput, errorEl, iconEl, 'Full name must contain at least 5 letters');
                adminValidation.name = false;
            } else if (!hasOnlyLettersAndSpaces) {
                showError(adminNameInput, errorEl, iconEl, 'Full name must contain only letters and spaces');
                adminValidation.name = false;
            } else {
                showSuccess(adminNameInput, errorEl, iconEl);
                adminValidation.name = true;
            }
            updateAdminSubmitButton();
        }

        function validateAdminEmail() {
            const value = adminEmailInput.value.trim();
            const errorEl = document.getElementById('admin-email-error');
            const iconEl = document.getElementById('admin-email-icon');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (value === '') {
                showError(adminEmailInput, errorEl, iconEl, 'Email is required');
                adminValidation.email = false;
            } else if (!emailRegex.test(value)) {
                showError(adminEmailInput, errorEl, iconEl, 'Please enter a valid email address');
                adminValidation.email = false;
            } else {
                showSuccess(adminEmailInput, errorEl, iconEl);
                adminValidation.email = true;
            }
            updateAdminSubmitButton();
        }

        function validateAdminPhone() {
            const value = adminPhoneInput.value.trim();
            const errorEl = document.getElementById('admin-phone-error');
            const iconEl = document.getElementById('admin-phone-icon');
            const phoneRegex = /^\+216\s?\d{8}$/;
            
            if (value === '') {
                showError(adminPhoneInput, errorEl, iconEl, 'Phone number is required');
                adminValidation.phone = false;
            } else if (!phoneRegex.test(value)) {
                showError(adminPhoneInput, errorEl, iconEl, 'Phone must be +216 followed by 8 digits');
                adminValidation.phone = false;
            } else {
                showSuccess(adminPhoneInput, errorEl, iconEl);
                adminValidation.phone = true;
            }
            updateAdminSubmitButton();
        }

        function validateAdminPassword() {
            const value = adminPasswordInput.value;
            const errorEl = document.getElementById('admin-password-error');
            const iconEl = document.getElementById('admin-password-icon');
            
            if (value === '') {
                showError(adminPasswordInput, errorEl, iconEl, 'Password is required');
                adminValidation.password = false;
            } else if (value.length < 6) {
                showError(adminPasswordInput, errorEl, iconEl, 'Password must be at least 6 characters');
                adminValidation.password = false;
            } else {
                showSuccess(adminPasswordInput, errorEl, iconEl);
                adminValidation.password = true;
            }
            
            if (adminPasswordConfirmInput.value !== '') {
                validateAdminPasswordConfirm();
            }
            updateAdminSubmitButton();
        }

        function validateAdminPasswordConfirm() {
            const password = adminPasswordInput.value;
            const confirmPassword = adminPasswordConfirmInput.value;
            const errorEl = document.getElementById('admin-password-confirm-error');
            const iconEl = document.getElementById('admin-password-confirm-icon');
            
            if (confirmPassword === '') {
                showError(adminPasswordConfirmInput, errorEl, iconEl, 'Please confirm your password');
                adminValidation.passwordConfirm = false;
            } else if (password !== confirmPassword) {
                showError(adminPasswordConfirmInput, errorEl, iconEl, 'Passwords do not match');
                adminValidation.passwordConfirm = false;
            } else {
                showSuccess(adminPasswordConfirmInput, errorEl, iconEl);
                adminValidation.passwordConfirm = true;
            }
            updateAdminSubmitButton();
        }

        function updateAdminSubmitButton() {
            const allValid = Object.values(adminValidation).every(state => state === true);
            createAdminSubmitBtn.disabled = !allValid;
        }

        adminNameInput.addEventListener('input', validateAdminName);
        adminEmailInput.addEventListener('input', validateAdminEmail);
        adminPhoneInput.addEventListener('input', validateAdminPhone);
        adminPasswordInput.addEventListener('input', validateAdminPassword);
        adminPasswordConfirmInput.addEventListener('input', validateAdminPasswordConfirm);
    }

    // Helper functions
    function showError(input, errorElement, iconElement, message) {
        input.classList.add('error');
        input.classList.remove('success');
        errorElement.textContent = message;
        errorElement.classList.add('show');
        iconElement.textContent = '❌';
        iconElement.classList.add('show');
    }

    function showSuccess(input, errorElement, iconElement) {
        input.classList.remove('error');
        input.classList.add('success');
        errorElement.classList.remove('show');
        iconElement.textContent = '✅';
        iconElement.classList.add('show');
    }

    function clearValidation(input, errorElement, iconElement) {
        input.classList.remove('error', 'success');
        errorElement.classList.remove('show');
        iconElement.classList.remove('show');
    }
});
