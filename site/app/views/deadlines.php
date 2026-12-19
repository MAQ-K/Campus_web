<?php /* A list of deadlines (from upcoming()). Used by Home and the Manager dashboard. */ ?>
<?php if (!$deadlines): ?>
  <div class="empty"><p>Nothing due. Deadlines from courses and projects show up here.</p></div>
<?php else: ?>
  <ul class="item-list">
    <?php foreach ($deadlines as $d): ?>
      <li class="item-row">
        <span class="row-icon"><?= icon($d['kind'] === 'course' ? 'book' : 'check') ?></span>
        <a class="item-main" href="<?= e(url($d['link'])) ?>">
          <strong><?= e($d['title']) ?></strong>
          <span class="item-meta"><span><?= e($d['kind'] === 'course' ? 'Course' : 'Project') ?> · <?= e($d['source']) ?></span></span>
        </a>
        <?= due_label($d['due_at']) ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
