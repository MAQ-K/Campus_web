<header class="page-head">
  <nav class="lead" aria-label="Breadcrumb"><a href="<?= e(url('/course?id=' . $course['id'])) ?>"><?= icon('left') ?><?= e($course['code']) ?></a></nav>
  <h1>Edit course</h1>
</header>
<section class="panel narrow">
  <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
  <form class="form" method="post" action="<?= e(url('/course/update')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($course['id']) ?>">
    <?= render('course_fields', ['old' => $old]) ?>
    <div class="form-actions">
      <button class="cp-btn cp-btn-primary" type="submit">Save</button>
      <a class="cp-btn cp-btn-secondary" href="<?= e(url('/course?id=' . $course['id'])) ?>">Cancel</a>
    </div>
  </form>
</section>
