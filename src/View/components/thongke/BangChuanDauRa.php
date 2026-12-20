
<div class="card stat-card p-4 mb-4">

    <h5 class="section-title mb-2">
        <i class="fas fa-graduation-cap me-2"></i>
        Phân tích theo chuẩn đầu ra CLO
    </h5>

    <p class="section-note">
        Tổng hợp các tiêu chí được liên kết với từng chuẩn đầu ra.
        CLO vẫn được hiển thị khi học phần chưa có bài nộp hoặc
        chưa có dữ liệu đánh giá.
    </p>

    <?php if (empty($outcomeStats)): ?>

        <div class="alert alert-light border mb-0">
            Học phần chưa có chuẩn đầu ra CLO được thiết lập.
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">

                <thead>
                    <tr>
                        <th>Mã CLO</th>
                        <th>Tên chuẩn đầu ra</th>
                        <th class="text-center">Số bài đánh giá</th>
                        <th class="text-center">Số tiêu chí</th>
                        <th class="text-center">Điểm trung bình</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($outcomeStats as $item): ?>
                        <tr>
                            <td class="fw-bold text-primary">
                                <?= e($item['outcome_code']) ?>
                            </td>

                            <td>
                                <?= e($item['outcome_name']) ?>
                            </td>

                            <td class="text-center">
                                <?= (int)$item['evaluation_count'] ?>
                            </td>

                            <td class="text-center">
                                <?= (int)$item['criteria_count'] ?>
                            </td>

                            <td class="text-center fw-bold">
                                <?= $item['average_score'] !== null
                                    ? number_format((float)$item['average_score'], 2)
                                    : 'Chưa có dữ liệu' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>

    <?php endif; ?>

</div>
