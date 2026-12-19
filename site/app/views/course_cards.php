<?php
/* Course cards (design-system Card), used by Home and the Courses page. Needs $courses (from course_list()).
   The coloured top shows the course code in red. */
?>
<div class="home-grid">
  <?php foreach ($courses as $course): ?>
    <a class="cp-card" href="<?= e(url('/course?id=' . $course['id'])) ?>">
      <div class="cp-card-media"><span class="cp-card-code"><?= e($course['code']) ?></span></div>
      <div class="cp-card-body">
        <h3 class="cp-card-title"><?= e($course['name']) ?></h3>
        <?php if ($course['instructor'] !== ''): ?>
          <div class="cp-card-meta"><span><?= e($course['instructor']) ?></span></div>
        <?php endif; ?>
        <div class="cp-card-meta">
          <span><?= icon('book') ?><?= e($course['items'] == 1 ? '1 item' : $course['items'] . ' items') ?></span>
          <?php if ($course['next_due']): ?>
            <span><?= icon('clock') ?>Next due <?= e(date('j M, H:i', strtotime($course['next_due']))) ?></span>
          <?php endif; ?>
        </div>
      </div>
    </a>
  <?php endforeach; ?>
</div>
