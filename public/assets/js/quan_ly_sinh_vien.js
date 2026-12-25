
document.querySelectorAll('.select-all-group').forEach(function(masterCheckbox) {
    masterCheckbox.addEventListener('change', function() {
        const container = this.closest('table');
        const checkboxes = container.querySelectorAll('.student-checkbox');

        checkboxes.forEach(cb => {
            cb.checked = this.checked;
        });
    });
});
