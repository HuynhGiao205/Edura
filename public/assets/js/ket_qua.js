// CSRF token được tạo từ PHP
const config = document.getElementById('ket-qua-config');
const csrfToken = config.dataset.csrfToken;
const submissionId = config.dataset.submissionId;


// Hàm gọi API chung
async function callAPI(url, formData) {

    const response = await fetch(url, {
        method: 'POST',

        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-CSRF-Token': csrfToken
        },

        body: formData.toString()
    });

    const raw = (await response.text())
    .replace(/^\uFEFF/, '')
    .trim();

let result;

try {
    result = JSON.parse(raw);
} catch (e) {
    console.error('API trả về nội dung không phải JSON:', raw);
    throw new Error(
        'Server không trả JSON. HTTP ' + response.status
    );
}

    if (!response.ok) {
        throw new Error(result.error || 'Lỗi HTTP');
    }

    return result;
}


// Chấm điểm AI
async function chamDiemAI(id) {

    const btn = document.getElementById('btn-cham-diem');

    if (btn) {
        btn.disabled = true;

        btn.innerHTML = `
            <span class="spinner-border spinner-border-sm me-2"></span>
            AI đang chấm điểm...
        `;
    }

    const formData = new URLSearchParams();

    formData.append('submission_id', id);

    try {

        const res = await callAPI(
            '../api/cham_diem_ai.php',
            formData
        );

        if (res.success) {

            window.location.href =
                window.location.pathname +
                '?id=' + id +
                '&t=' + new Date().getTime();

        } else {

            throw new Error(res.error || 'Không thể chấm điểm.');

        }

    } catch (error) {

        alert('Lỗi chấm điểm: ' + error.message);

        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '🔄 Thử chấm lại';
        }

    }

}


// Chatbot AI và tải lịch sử chat
const chatForm = document.getElementById('chat-form');

if (chatForm) {

    const chatBox = document.getElementById('chat-box');
    const chatInput = document.getElementById('chat-input');
    const btnSend = document.getElementById('btn-send');

    const submissionId =
        document.getElementById('submission_id').value;


    function addMessage(text, className) {

        const div = document.createElement('div');

        div.className = `chat-message ${className}`;
        div.textContent = text;

        chatBox.appendChild(div);

        chatBox.scrollTop = chatBox.scrollHeight;

        return div;
    }


    // Tải lịch sử chat
    async function loadChatHistory() {

        try {

            const response = await fetch(
    `../api/lay_lich_su_chat.php?submission_id=${submissionId}`
);

if (!response.ok) {
    throw new Error('Không thể tải lịch sử chat.');
}

const raw = (await response.text())
    .replace(/^\uFEFF/, '')
    .trim();

const data = JSON.parse(raw);

            if (data.success && data.history.length > 0) {

                chatBox.innerHTML = '';

                data.history.forEach(msg => {

                    addMessage(
                        msg.message,
                        msg.sender === 'user'
                            ? 'chat-user'
                            : 'chat-ai'
                    );

                });

            } else {

                addMessage(
                    'Xin chào! Bạn có thể hỏi tôi về kết quả đánh giá.',
                    'chat-ai'
                );

            }

        } catch (e) {

            console.log('Lỗi tải lịch sử chat', e);

        }

    }

    loadChatHistory();


    // Gửi tin nhắn
    chatForm.addEventListener('submit', async (e) => {

        e.preventDefault();

        const question = chatInput.value.trim();

        if (!question) return;

        addMessage(question, 'chat-user');

        chatInput.value = '';

        btnSend.disabled = true;

        const loadingMsg = addMessage(
            'AI đang suy nghĩ...',
            'chat-ai'
        );

        const formData = new URLSearchParams();

        formData.append('submission_id', submissionId);
        formData.append('question', question);

        try {

            const res = await callAPI(
                '../api/hoi_dap_ai.php',
                formData
            );

            loadingMsg.remove();

            if (res.success) {

                addMessage(res.answer, 'chat-ai');

            } else {

                addMessage(res.error, 'chat-error');

            }

        } catch (error) {

            loadingMsg.remove();

            addMessage(error.message, 'chat-error');

        } finally {

            btnSend.disabled = false;
            chatInput.focus();

        }

    });

}

// Sửa điểm
const editScoreForm = document.getElementById('edit-score-form');

if (editScoreForm) {

    editScoreForm.addEventListener('submit', async (e) => {

        e.preventDefault();

        const evalId =
            document.getElementById('eval_id').value;

        const score =
            document.getElementById('edit_score').value;

        const feedback =
    document.getElementById('edit_feedback').value;

const competencyLevel =
    document.getElementById('edit_competency_level').value;

        const formData = new URLSearchParams();

        formData.append('eval_id', evalId);
        formData.append('score', score);
        formData.append('feedback', feedback);
        formData.append('competency_level', competencyLevel);
        try {

            const res = await callAPI(
                '../api/sua_diem.php',
                formData
            );

            if (res.success) {

                window.location.href =
                    window.location.pathname +
                    '?id=' + encodeURIComponent(submissionId) +
                    '&t=' + new Date().getTime();

            } else {

                alert('Lỗi: ' + res.error);

            }

        } catch (error) {

            alert('Lỗi kết nối: ' + error.message);

        }

    });

}
