
<div class="card stat-card p-4 mb-4">

    <h5 class="section-title mb-2">
        <i class="fas fa-list-check me-2"></i>
        Phân tích theo tiêu chí đánh giá
    </h5>

    <p class="section-note">
        Danh sách hiển thị toàn bộ tiêu chí thuộc các học phần
        được phép xem. Điểm trung bình chỉ được tính khi có
        dữ liệu đánh giá chi tiết.
    </p>

    <?php if (empty($criteriaStats)): ?>

        <div class="alert alert-light border mb-0">
            Học phần chưa có tiêu chí đánh giá được thiết lập.
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>Mã tiêu chí</th>
                        <th>Tên tiêu chí</th>
                        <th class="text-center">Số bài đánh giá</th>
                        <th class="text-center">Điểm trung bình</th>
                        <th class="text-center">Điểm tối đa</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($criteriaStats as $item): ?>
                        <tr>
                            <td class="fw-bold text-primary">
                                <?= e($item['criteria_code']) ?>
                            </td>

                            <td><?= e($item['criteria_name']) ?></td>

                            <td class="text-center">
                                <?= (int)$item['evaluation_count'] ?>
                            </td>

                            <td class="text-center fw-bold">
                                <?= $item['average_score'] !== null
                                    ? number_format((float)$item['average_score'], 2)
                                    : 'Chưa có dữ liệu' ?>
                            </td>

                            <td class="text-center">
                                <?= number_format((float)$item['max_score'], 2) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</div>
