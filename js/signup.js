// js/signup.js — client-side behavior for the sign-up form
document.addEventListener('DOMContentLoaded', () => {
    const roleSelect = document.getElementById('role');
    const groups = document.querySelectorAll('[data-role-fields]');

    // Show only the extra fields for the selected account type.
    // Hidden fields are disabled so they are not submitted.
    function showFieldsForRole() {
        groups.forEach(group => {
            const active = group.dataset.roleFields === roleSelect.value;
            group.hidden = !active;
            group.querySelectorAll('input, select').forEach(field => {
                field.disabled = !active;
                field.required = active;
            });
        });
    }
    roleSelect.addEventListener('change', showFieldsForRole);
    showFieldsForRole();

    // Live check that both password boxes match
    const pw = document.getElementById('password');
    const confirm = document.getElementById('confirm');
    function checkMatch() {
        confirm.setCustomValidity(
            confirm.value && confirm.value !== pw.value ? 'Passwords do not match' : ''
        );
    }
    pw.addEventListener('input', checkMatch);
    confirm.addEventListener('input', checkMatch);
});
