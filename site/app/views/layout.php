<?php
/* The shell around every page. $content is the page's own HTML, $title its name.
   - A visitor (not signed in) gets the sign-in card over the hero picture.
   - A signed-in person gets the top bar (Campus design system TopBar) above the page.
   - $home = true (only the Home page): the bar floats over the full-screen hero, and the page draws its own
     width and flash message, because they sit inside the picture. */
$user = current_user();
$home = $home ?? false;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? '') ?> · <?= e(config('name')) ?></title>
  <link rel="icon" href="<?= e(url('/assets/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <?php // Three style files, in this order: the variables, the design-system pieces, our page layouts. ?>
  <?php foreach (['/assets/ds/tokens.css', '/assets/ds/campus.css', '/assets/app.css'] as $css): ?>
    <link rel="stylesheet" href="<?= e(url($css . '?v=' . filemtime(ROOT . '/public' . $css))) ?>">
  <?php endforeach; ?>
</head>
<?php if (!$user): ?>
<body class="auth">
  <main class="auth-card" id="main">
    <span class="cp-wordmark"><?= e(config('name')) ?></span>
    <?php if ($flash = take_flash()): ?>
      <p class="flash<?= $flash['type'] === 'error' ? ' flash-error' : '' ?>" role="status"><?= e($flash['message']) ?></p>
    <?php endif; ?>
    <?= $content ?>
    <p class="auth-foot">Campus · Web Engineering project · created by MA.ALQERSH</p>
  </main>
  <script src="<?= e(url('/assets/app.js')) ?>"></script>
</body>
<?php else: ?>
<body>
  <a class="skip" href="#main">Skip to content</a>
  <header class="<?= $home ? 'home-bar' : 'app-bar' ?>" data-bar>
    <div class="app-wrap">
      <div class="cp-topbar">
        <a class="cp-wordmark" href="<?= e(url('/')) ?>"><?= e(config('name')) ?></a>
        <nav aria-label="Main">
          <ul class="cp-tabs">
            <?= nav_link('/', 'Home') ?>
            <?= nav_link('/projects', 'Projects') ?>
            <?= nav_link('/courses', 'Courses') ?>
            <?= nav_link('/members', 'Members') ?>
            <?php if (is_manager($user)): ?><?= nav_link('/manage', 'Manage') ?><?php endif; ?>
          </ul>
        </nav>
        <div class="cp-topbar-end">
          <a class="cp-btn cp-btn-ghost cp-btn-round" href="<?= e(url('/search')) ?>" aria-label="Search"><?= icon('search') ?></a>
          <?php // The account menu: <details> opens and closes on click with no JavaScript. ?>
          <details class="cp-menu">
            <summary aria-label="Your account"><?= avatar($user) ?></summary>
            <div class="cp-menu-panel">
              <div class="cp-menu-who">
                <strong><?= e($user['name']) ?></strong>
                <span><?= e(ucfirst($user['role'])) ?> · <?= e($user['workspace_name']) ?></span>
              </div>
              <a class="cp-btn cp-btn-ghost" href="<?= e(url('/profile')) ?>"><?= icon('pencil') ?>Edit profile</a>
              <form method="post" action="<?= e(url('/logout')) ?>">
                <?= csrf_field() ?>
                <button class="cp-btn cp-btn-ghost" type="submit"><?= icon('logout') ?>Sign out</button>
              </form>
            </div>
          </details>
        </div>
      </div>
    </div>
  </header>

  <?php if ($home): ?>
    <div id="main"><?= $content ?></div>
  <?php else: ?>
    <main class="app-wrap app-main" id="main">
      <?php if ($flash = take_flash()): ?>
        <p class="flash<?= $flash['type'] === 'error' ? ' flash-error' : '' ?>" role="status"><?= e($flash['message']) ?></p>
      <?php endif; ?>
      <?= $content ?>
    </main>
  <?php endif; ?>

  <footer class="app-wrap app-foot"><?= e(config('name')) ?> · <?= e($user['workspace_name']) ?> · Web Engineering project · Campus is created by MA.ALQERSH</footer>
  <script src="<?= e(url('/assets/app.js')) ?>"></script>
</body>
<?php endif; ?>
</html>
