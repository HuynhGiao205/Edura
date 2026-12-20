function selectAllQuestions(checked) {
    document.querySelectorAll('.question-checkbox').forEach(function (checkbox) {
        checkbox.checked = checked;
    });
}
