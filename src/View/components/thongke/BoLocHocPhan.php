
<section class="stats-page-header">

    <div class="stats-page-header__content">

        <div class="stats-page-header__symbol">
            <i class="fas fa-chart-pie"></i>
        </div>

        <div>
            <span class="stats-eyebrow">EDURA AI · GIẢNG VIÊN</span>

            <h1>Thống kê năng lực</h1>

            <p>
                Tổng hợp tiến độ đánh giá và theo dõi năng lực học tập của sinh viên.
            </p>
        </div>

    </div>

    <form method="GET" class="stats-course-filter">

        <label for="stats-course-select">
            <i class="fas fa-book-open"></i>
            Học phần
        </label>

        <select
            id="stats-course-select"
            name="course_id"
            class="form-select"
            onchange="this.form.submit()"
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

</section>
