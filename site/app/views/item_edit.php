<header class="page-head">
  <nav class="lead" aria-label="Breadcrumb"><a href="<?= e(url('/course?id=' . $item['course_id'])) ?>"><?= icon('left') ?>Back to the course</a></nav>
  <h1>Edit item</h1>
</header>
<section class="panel narrow">
  <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>

  <?php if ($files): ?>
    <?php // The files the item has now. Each has its own small Remove form (forms cannot be inside other forms). ?>
    <h2 class="cp-label">Files</h2>
    <ul class="file-list item-edit-files">
      <?php foreach ($files as $file): ?>
        <li class="file-row">
          <span class="file-icon" aria-hidden="true"><?= e(strtoupper(file_extension($file['file_name']))) ?></span>
          <div class="file-main">
            <a href="<?= e(url('/item/file?id=' . $file['id'])) ?>" target="_blank" rel="noopener"><?= e($file['title']) ?></a>
            <small><?= e(file_size((int) $file['size_bytes'])) ?></small>
          </div>
          <?php if (can_delete_item($me, $file)): ?>
            <div class="actions">
              <form class="inline" method="post" action="<?= e(url('/item/file/delete')) ?>" data-confirm="Remove this file?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($file['id']) ?>">
                <button class="cp-btn cp-btn-ghost is-danger" type="submit"><?= icon('trash') ?>Remove</button>
              </form>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form class="form" method="post" action="<?= e(url('/item/update?id=' . $item['id'])) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?= render('item_fields', ['old' => $old]) ?>
    <div class="form-actions">
      <button class="cp-btn cp-btn-primary" type="submit">Save</button>
      <a class="cp-btn cp-btn-secondary" href="<?= e(url('/course?id=' . $item['course_id'])) ?>">Cancel</a>
    </div>
  </form>
</section>
