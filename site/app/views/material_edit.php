<?php /* Edit one material: rename it, move it to another folder, or change the link or the note.
            An uploaded file itself cannot be replaced here: delete it and upload the new one. */ ?>
<header class="page-head">
  <nav class="lead" aria-label="Breadcrumb"><a href="<?= e(url('/project?id=' . $material['project_id'] . '#materials')) ?>"><?= icon('left') ?>Back to the project</a></nav>
  <h1><?= e($title) ?></h1>
</header>
<section class="panel narrow">
  <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
  <form class="form" method="post" action="<?= e(url('/material/update')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($material['id']) ?>">
    <?php if ($material['kind'] === 'link'): ?>
      <label>Link
        <input type="url" name="url" value="<?= e($old['url'] ?? '') ?>" maxlength="2000" required>
      </label>
    <?php endif; ?>
    <label><?= $material['kind'] === 'file' ? 'File name' : 'Title' ?>
      <input type="text" name="title" value="<?= e($old['title'] ?? '') ?>" maxlength="255" <?= $material['kind'] === 'link' ? '' : 'required' ?>>
    </label>
    <?php if ($material['kind'] === 'note'): ?>
      <label>Note
        <textarea name="body" rows="8" maxlength="20000"><?= e($old['body'] ?? '') ?></textarea>
      </label>
    <?php endif; ?>
    <label>Folder (empty = General)
      <input type="text" name="folder" value="<?= e($old['folder'] ?? '') ?>" maxlength="60">
    </label>
    <div class="form-actions">
      <button class="cp-btn cp-btn-primary" type="submit">Save</button>
      <a class="cp-btn cp-btn-secondary" href="<?= e(url('/project?id=' . $material['project_id'] . '#materials')) ?>">Cancel</a>
    </div>
  </form>
</section>
