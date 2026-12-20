document.getElementById('selectAll')?.addEventListener('change', function () {
    document.querySelectorAll('.student-checkbox').forEach(checkbox => {
        checkbox.checked = this.checked;
    });
});