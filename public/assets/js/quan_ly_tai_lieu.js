document.addEventListener('DOMContentLoaded', function () {
    const uploadForm = document.getElementById('uploadForm');
    const fileInput = document.getElementById('fileInput');
    const fileListContainer = document.getElementById('fileListContainer');
    const selectedFileInfo = document.getElementById('selectedFileInfo');
    const btnSubmit = document.getElementById('btnSubmit');
    const uploadZone = document.querySelector('.upload-zone');

    let selectedFiles = [];

    function renderSelectedFiles() {
        if (!selectedFileInfo) return;
        selectedFileInfo.textContent = selectedFiles.length
            ? `Đã chọn ${selectedFiles.length} tệp.`
            : 'Chưa chọn tệp nào.';
    }

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            selectedFiles = Array.from(this.files);
            renderSelectedFiles();
        });
    }

    if (uploadZone && fileInput) {
        uploadZone.addEventListener('dragover', function (event) {
            event.preventDefault();
            uploadZone.classList.add('dragover');
        });

        uploadZone.addEventListener('dragleave', function () {
            uploadZone.classList.remove('dragover');
        });

        uploadZone.addEventListener('drop', function (event) {
            event.preventDefault();
            uploadZone.classList.remove('dragover');

            const droppedFiles = Array.from(event.dataTransfer.files);
            const allowedFiles = droppedFiles.filter(file => /\.(pdf|docx|txt)$/i.test(file.name));

            if (allowedFiles.length !== droppedFiles.length) {
                alert('Một số tệp không hợp lệ đã bị bỏ qua. Chỉ chấp nhận PDF, DOCX và TXT.');
            }

            selectedFiles = allowedFiles;

            const transfer = new DataTransfer();
            selectedFiles.forEach(file => transfer.items.add(file));
            fileInput.files = transfer.files;

            renderSelectedFiles();
        });
    }

    if (uploadForm) {
        uploadForm.addEventListener('submit', async function (event) {
            event.preventDefault();

            const topicInput = document.getElementById('topicInput');
            const topic = topicInput ? topicInput.value.trim() : '';

            if (!topic || selectedFiles.length === 0) {
                alert('Vui lòng chọn chủ đề và ít nhất một tệp!');
                return;
            }

            const invalidFile = selectedFiles.find(file => !/\.(pdf|docx|txt)$/i.test(file.name));
            if (invalidFile) {
                alert('Chỉ chấp nhận file PDF, DOCX và TXT.');
                return;
            }

            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang tải lên...';
            fileListContainer.innerHTML = '';

            let currentMaterialId = 0;
            let successCount = 0;
            const errors = [];

            for (const file of selectedFiles) {
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item loading';

                const fileName = document.createElement('span');
                fileName.textContent = file.name;

                const status = document.createElement('span');
                status.className = 'spinner-border spinner-border-sm text-warning';

                fileItem.appendChild(fileName);
                fileItem.appendChild(status);
                fileListContainer.appendChild(fileItem);

                const formData = new FormData();
                formData.append('action', 'upload_single');
                formData.append('topic', topic);
                formData.append('material_id', String(currentMaterialId));
                formData.append('file', file);

                try {
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });

                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Lỗi máy chủ.');
                    }

                    fileItem.className = 'file-item done';
                    status.className = 'fas fa-check-circle text-success fs-5';

                    successCount++;

                    if (currentMaterialId === 0) {
                        currentMaterialId = Number(result.material_id);
                    }
                } catch (error) {
                    fileItem.className = 'file-item error';
                    status.className = 'fas fa-exclamation-circle text-danger fs-5';
                    errors.push(`${file.name}: ${error.message}`);
                }
            }

            if (successCount === selectedFiles.length) {
                alert(`Đã tải lên thành công ${successCount} tệp.`);
            } else {
                alert(`Đã tải lên thành công ${successCount}/${selectedFiles.length} tệp.\n\n${errors.join('\n')}`);
            }

            window.location.reload();
        });
    }

    // Tìm kiếm và lọc danh sách tài liệu
    const searchInput = document.getElementById('materialSearch');
    const topicFilter = document.getElementById('topicFilter');
    const materialCards = Array.from(document.querySelectorAll('.material-card'));
    const noSearchResult = document.getElementById('noSearchResult');

    function filterMaterials() {
        const keyword = (searchInput?.value || '').trim().toLocaleLowerCase('vi');
        const selectedTopic = topicFilter?.value || '';
        let visibleCount = 0;

        materialCards.forEach(card => {
            const text = (card.dataset.search || '').toLocaleLowerCase('vi');
            const topic = card.dataset.topic || '';

            const matchesKeyword = keyword === '' || text.includes(keyword);
            const matchesTopic = selectedTopic === '' || topic === selectedTopic;
            const visible = matchesKeyword && matchesTopic;

            card.classList.toggle('d-none', !visible);
            visibleCount += visible ? 1 : 0;
        });

        if (noSearchResult) {
            noSearchResult.classList.toggle('d-none', visibleCount > 0);
        }
    }

    searchInput?.addEventListener('input', filterMaterials);
    topicFilter?.addEventListener('change', filterMaterials);
});
