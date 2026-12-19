<?php /* Search: one box for the whole workspace. Each group of results is a list of rows. */ ?>
<header class="page-head">
  <h1>Search</h1>
  <p class="lead">Courses, course items, projects, tasks and people</p>
</header>

<form class="form-row" method="get" action="<?= e(url('/search')) ?>" role="search">
  <div class="cp-search search-box">
    <?= icon('search') ?>
    <input class="cp-input" type="search" name="q" value="<?= e($q) ?>" minlength="2" maxlength="100" required
           placeholder="Search" aria-label="Search" autofocus>
  </div>
  <button class="cp-btn cp-btn-primary" type="submit">Search</button>
</form>

<?php if ($q !== '' && !$results): ?>
  <div class="empty"><p><?= mb_strlen($q) < 2 ? 'Type at least 2 characters.' : 'Nothing found for "' . e($q) . '".' ?></p></div>
<?php endif; ?>

<?php foreach ($results as $group => $rows): ?>
  <section class="section">
    <h2 class="panel-title"><?= e($group) ?> <span class="cp-badge"><?= e(count($rows)) ?></span></h2>
    <ul class="item-list">
      <?php foreach ($rows as $row): ?>
        <li class="item-row">
          <a class="item-main" href="<?= e(url($row['link'])) ?>">
            <strong><?= e($row['title']) ?></strong>
            <?php if ($row['detail'] !== '' && $row['detail'] !== null): ?><span class="item-meta"><span><?= e($row['detail']) ?></span></span><?php endif; ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endforeach; ?>
