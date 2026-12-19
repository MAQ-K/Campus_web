<?php /* Accepting an invitation. It sits in the card over the hero picture (layout.php, signed-out part). */ ?>
<?php if (!$invite): ?>
  <h1>Invitation not valid</h1>
  <p class="muted">This link is wrong, already used, or expired. Ask for a new invitation.</p>
  <a class="cp-btn cp-btn-primary" href="<?= e(url('/login')) ?>">Go to sign in</a>
<?php else: ?>
  <h1>Join <?= e($invite['workspace_name']) ?></h1>
  <p class="muted">You were invited as <?= e($invite['role']) ?> with <?= e($invite['email']) ?>.</p>

  <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>

  <form class="form" method="post" action="<?= e(url('/invite')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <label>Your name
      <input type="text" name="name" value="<?= e($name) ?>" maxlength="100" autocomplete="name" required>
    </label>
    <label>Choose a password (at least 8 characters)
      <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
    </label>
    <button class="cp-btn cp-btn-primary" type="submit">Create account</button>
  </form>
<?php endif; ?>
