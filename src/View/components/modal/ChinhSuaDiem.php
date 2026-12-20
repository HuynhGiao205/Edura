<?php if ($hasEvaluation && in_array($user['role'], ['teacher', 'admin'])): ?>

    <div class="modal fade" id="editScoreModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="edit-score-form">

                    <div class="modal-header">
                        <h5 class="modal-title">
                            Giảng viên duyệt & Sửa điểm
                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                        ></button>
                    </div>

                    <div class="modal-body">

                        <input
                            type="hidden"
                            id="eval_id"
                            value="<?= (int)$data['eval_id'] ?>"
                        >

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Điểm số (0-10)
                            </label>

                            <input
                                type="number"
                                step="0.1"
                                min="0"
                                max="10"
                                id="edit_score"
                                class="form-control"
                                value="<?= e($data['score']) ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Mức năng lực
                            </label>

                            <select
                                id="edit_competency_level"
                                class="form-select"
                                required
                            >
                                <?php
                                $levels = [
                                    'Yếu',
                                    'Trung bình',
                                    'Khá',
                                    'Giỏi',
                                    'Xuất sắc'
                                ];

                                foreach ($levels as $level):
                                ?>
                                    <option
                                        value="<?= e($level) ?>"
                                        <?= ($data['competency_level'] === $level)
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= e($level) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Nhận xét của Giảng viên
                            </label>

                            <textarea
                                id="edit_feedback"
                                class="form-control"
                                rows="4"
                                required
                            ><?= e($data['feedback']) ?></textarea>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >
                            Hủy
                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Lưu thay đổi
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>

<?php endif; ?>
