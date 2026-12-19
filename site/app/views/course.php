<?php
/* The Course page: the header band (hero picture), the type tabs (the filter), the items, and the add form.
   Each type has its own icon. */
$typeIcons = ['lecture' => 'book', 'section' => 'layers', 'assignment' => 'file', 'extra' => 'note'];
?>
<header class="band">
  <div>
    <nav class="band-crumb" aria-label="Breadcrumb"><a href="<?= e(url('/courses')) ?>">Courses</a><span aria-hidden="true">/</span><span><?= e($course['code']) ?></span></nav>
    <p class="band-kicker"><?= e($course['code']) ?></p>
    <h1 class="band-title"><?= e($course['name']) ?></h1>
    <?php if ($course['instructor'] !== ''): ?><p class="band-sub"><?= e($course['instructor']) ?></p><?php endif; ?>
    <?php if (is_manager($me)): ?>
      <div class="band-actions">
        <a class="cp-btn cp-btn-secondary" href="<?= e(url('/course/edit?id=' . $course['id'])) ?>"><?= icon('pencil') ?>Edit course</a>
        <form class="inline" method="post" action="<?= e(url('/course/delete')) ?>" data-confirm="Delete this course and all its items?">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= e($course['id']) ?>">
          <button class="cp-btn cp-btn-secondary" type="submit"><?= icon('trash') ?>Delete course</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</header>

<?php // The filter: one tab per type. The open one is marked for the eye and for screen readers. ?>
<nav class="page-tabs" aria-label="Filter by type">
  <ul class="cp-tabs">
    <?php foreach (array_merge([''], item_types()) as $option): ?>
      <li><a class="cp-tab" href="<?= e(url('/course?id=' . $course['id'] . ($option ? '&type=' . $option : ''))) ?>"
             <?= $option === $type ? 'aria-current="page"' : '' ?>><?= e($option ? ucfirst($option) . 's' : 'All') ?></a></li>
    <?php endforeach; ?>
  </ul>
</nav>

<?php if (!$items): ?>
  <div class="empty"><p>Nothing here yet. Add the first <?= e($type ?: 'item') ?> below.</p></div>
<?php else: ?>
  <ul class="item-list">
    <?php foreach ($items as $item): ?>
      <li class="item-row">
        <span class="row-icon"><?= icon($typeIcons[$item['type']]) ?></span>
        <div class="item-main">
          <strong><?= e($item['title']) ?></strong>
          <span class="item-meta">
            <span><?= e(ucfirst($item['type'])) ?></span>
            <?php if ($item['due_at']): ?><?= due_label($item['due_at']) ?><?php endif; ?>
          </span>
        </div>
        <div class="actions">
          <a class="cp-btn cp-btn-ghost" href="<?= e(url('/item/edit?id=' . $item['id'])) ?>"><?= icon('pencil') ?>Edit</a>
          <?php if (can_delete_item($me, $item)): ?>
            <form class="inline" method="post" action="<?= e(url('/item/delete')) ?>" data-confirm="Delete this item?">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= e($item['id']) ?>">
              <button class="cp-btn cp-btn-ghost is-danger" type="submit"><?= icon('trash') ?>Delete</button>
            </form>
          <?php endif; ?>
        </div>
        <?php if ($item['body'] !== ''): ?><p class="item-notes"><?= linked($item['body']) ?></p><?php endif; ?>
        <?php if (!empty($files[$item['id']])): ?>
          <?php // The files of this item. They open in a new tab: a PDF or a web page shows there, Word or zip downloads. ?>
          <ul class="item-files" aria-label="Files">
            <?php foreach ($files[$item['id']] as $file): ?>
              <li><a class="file-chip" href="<?= e(url('/item/file?id=' . $file['id'])) ?>" target="_blank" rel="noopener">
                <span class="file-chip-ext"><?= e(strtoupper(file_extension($file['file_name']))) ?></span>
                <span class="file-chip-name"><?= e($file['title']) ?></span>
                <small><?= e(file_size((int) $file['size_bytes'])) ?></small>
              </a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<details class="panel narrow" <?= $error ? 'open' : '' ?>>
  <summary>Add an item</summary>
  <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
  <?php // enctype="multipart/form-data" is needed for a form that sends files. The course id is in the address. ?>
  <form class="form" method="post" action="<?= e(url('/item?course=' . $course['id'])) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?= render('item_fields', ['old' => $old]) ?>
    <div class="form-actions"><button class="cp-btn cp-btn-primary" type="submit">Add item</button></div>
  </form>
</details>
