<div class="card stat-card mb-4">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3 p-4">

        <h4 class="m-0 fw-bold text-primary">
            <i class="fas fa-chart-pie me-2"></i>
            Thống kê Năng lực
        </h4>

        <form method="GET" class="d-flex flex-wrap align-items-center gap-2">

            <label class="fw-bold text-nowrap mb-0">
                Học phần:
            </label>

            <select
                name="course_id"
                class="form-select border-primary"
                onchange="this.form.submit()"
                style="min-width: 260px;"
            >
                <option value="0">Tất cả học phần</option>

                <?php foreach ($availableCourses as $course): ?>
                    <option
                        value="<?= (int)$course['id'] ?>"
                        <?= $selectedCourseId === (int)$course['id'] ? 'selected' : '' ?>
                    >
                        <?= e($course['course_name']) ?>
                        (<?= e($course['course_code']) ?>)
                    </option>
                <?php endforeach; ?>

            </select>

        </form>

    </div>
</div>