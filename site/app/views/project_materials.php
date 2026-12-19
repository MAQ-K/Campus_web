<?php
/* Materials: one card per folder ("General" = no folder, first), with its files, links and notes.
   A note opens in place (<details>). A file opens through /file?id=N, which checks your team.
   Managers get three add forms: upload files, add a link, write a note. */
$manage  = is_manager($me);
$id      = (int) $project['id'];
$folders = [];
foreach ($materials as $material) {
    $folders[$material['folder'] ?? ''][] = $material;
}
$folderNames = array_values(array_filter(array_keys($folders), fn ($name) => $name !== ''));   // for the "folder" suggestions
$addForms = [
    'file' => ['Upload files', 'file'],
    'link' => ['Add a link',   'link'],
    'note' => ['Write a note', 'note'],
];
?>
<section class="section" id="materials" aria-labelledby="materials-h">
  <div class="section-head">
    <div>
      <h2 class="cp-h2" id="materials-h">Materials</h2>
      <p><?= $materials ? e(count($materials) . ' in ' . count($folders) . (count($folders) === 1 ? ' folder · ' : ' folders · ')) : '' ?>Files, links and notes for this project.</p>
    </div>
  </div>

  <?php if (!$materials): ?>
    <div class="empty"><p><?= $manage
        ? 'Nothing here yet. Keep the project\'s documents, designs, code links and meeting notes here, each in a folder (Design, Reports, Code...).'
        : 'Nothing here yet. Once the owner or an admin adds files, links or notes, they show up here.' ?></p></div>
  <?php else: ?>
    <div class="proj-folders">
      <?php foreach ($folders as $folder => $list): ?>
        <section class="cp-col proj-folder" aria-label="<?= e('Folder: ' . ($folder ?: 'General')) ?>">
          <h3 class="cp-col-head"><?= icon('folder') ?><span class="proj-person-name"><?= e($folder ?: 'General') ?></span><span class="cp-col-count"><?= e(count($list)) ?></span></h3>
          <ul class="file-list">
            <?php foreach ($list as $material): ?>
              <li class="file-row">
                <span class="file-icon" aria-hidden="true">
                  <?= $material['kind'] === 'file'
                      ? e(strtoupper(pathinfo((string) $material['file_name'], PATHINFO_EXTENSION)))
                      : icon($material['kind'] === 'link' ? 'link' : 'note') ?>
                </span>
                <span class="file-main">
                  <?php if ($material['kind'] === 'note'): ?>
                    <details class="proj-note">
                      <summary><?= e($material['title']) ?></summary>
                      <p class="prose"><?= linked($material['body'] ?: 'Empty note.') ?></p>
                    </details>
                    <span class="muted small">Note · <?= e($material['author'] ?? 'Former member') ?></span>
                  <?php elseif ($material['kind'] === 'link'): ?>
                    <a href="<?= e($material['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($material['title']) ?></a>
                    <span class="muted small"><?= e(parse_url($material['url'], PHP_URL_HOST)) ?> · <?= e($material['author'] ?? 'Former member') ?></span>
                  <?php else: ?>
                    <a href="<?= e(url('/file?id=' . $material['id'])) ?>" target="_blank"><?= e($material['title']) ?></a>
                    <span class="muted small"><?= e(file_size((int) $material['size_bytes'])) ?> · <?= e($material['author'] ?? 'Former member') ?> · <?= e(date('j M', strtotime($material['created_at']))) ?></span>
                  <?php endif; ?>
                </span>
                <?php if ($manage): ?>
                  <span class="actions">
                    <a class="cp-btn cp-btn-ghost cp-btn-round" href="<?= e(url('/material/edit?id=' . $material['id'])) ?>" aria-label="<?= e('Edit ' . $material['title']) ?>" title="Edit or move"><?= icon('pencil') ?></a>
                    <form class="inline" method="post" action="<?= e(url('/material/delete')) ?>" data-confirm="Delete this <?= e(strtolower(material_kinds()[$material['kind']])) ?>?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= e($material['id']) ?>">
                      <button class="cp-btn cp-btn-ghost cp-btn-round" type="submit" aria-label="<?= e('Delete ' . $material['title']) ?>" title="Delete"><?= icon('trash') ?></button>
                    </form>
                  </span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($manage): ?>
    <datalist id="folder-names"><?php foreach ($folderNames as $name): ?><option value="<?= e($name) ?>"><?php endforeach; ?></datalist>
    <div class="mat-add">
      <?php foreach ($addForms as $kind => [$label, $iconName]): ?>
        <?php $mine = $form === $kind; $values = $mine ? $old : []; ?>
        <details class="panel" id="add-<?= e($kind) ?>" <?= $mine ? 'open' : '' ?>>
          <summary><span class="mat-add-title"><?= icon($iconName) ?><?= e($label) ?></span></summary>
          <?php if ($mine && $error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>
          <form class="form" method="post" action="<?= e(url('/material?project=' . $id)) ?>"<?= $kind === 'file' ? ' enctype="multipart/form-data"' : '' ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="kind" value="<?= e($kind) ?>">
            <?php if ($kind === 'file'): ?>
              <label>Files (up to <?= e(file_size(FILE_MAX)) ?> each)
                <input type="file" name="files[]" multiple required accept="<?= e('.' . implode(',.', FILE_TYPES)) ?>">
              </label>
            <?php elseif ($kind === 'link'): ?>
              <label>Link
                <input type="url" name="url" value="<?= e($values['url'] ?? '') ?>" maxlength="2000" required placeholder="https://">
              </label>
              <label>Title (optional)
                <input type="text" name="title" value="<?= e($values['title'] ?? '') ?>" maxlength="255" placeholder="Figma designs">
              </label>
            <?php else: ?>
              <label>Title
                <input type="text" name="title" value="<?= e($values['title'] ?? '') ?>" maxlength="255" required placeholder="Meeting 3 notes">
              </label>
              <label>Note
                <textarea name="body" rows="4" maxlength="20000"><?= e($values['body'] ?? '') ?></textarea>
              </label>
            <?php endif; ?>
            <label>Folder (optional)
              <input type="text" name="folder" value="<?= e($values['folder'] ?? '') ?>" maxlength="60" list="folder-names" placeholder="General">
            </label>
            <div class="form-actions"><button class="cp-btn cp-btn-primary" type="submit"><?= e($kind === 'file' ? 'Upload' : 'Add') ?></button></div>
          </form>
        </details>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
