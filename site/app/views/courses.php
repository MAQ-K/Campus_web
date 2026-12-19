<header class="page-head">
  <h1>Courses</h1>
  <p class="lead"><?= e($me['workspace_name']) ?> · <?= e(count($courses) === 1 ? '1 course' : count($courses) . ' courses') ?></p>
</header>

<?php if ($courses): ?>
  <?= render('course_cards', ['courses' => $courses]) ?>
<?php else: ?>
  <div class="empty"><p>No courses yet.<?= is_manager($me) ? ' Add the first one below.' : ' Once an admin adds them, they show up here.' ?></p></div>
<?php endif; ?>

<?php if (is_manager($me)): ?>
  <?php // Closed until clicked; it opens by itself when the form comes back with an error. ?>
  <details class="panel narrow" <?= $error ? 'open' : '' ?>>
    <summary>Add a course</summary>
    <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
    <form class="form" method="post" action="<?= e(url('/courses')) ?>">
      <?= csrf_field() ?>
      <?= render('course_fields', ['old' => $old]) ?>
      <div class="form-actions"><button class="cp-btn cp-btn-primary" type="submit">Add course</button></div>
    </form>
  </details>
<?php endif; ?>
