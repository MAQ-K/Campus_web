<?php /* Sign in. It sits in the card over the hero picture (layout.php, signed-out part). */ ?>
<h1>Welcome back</h1>
<p class="muted">Sign in to your team's study space.</p>

<?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>

<form class="form" method="post" action="<?= e(url('/login')) ?>">
  <?= csrf_field() ?>
  <label>Email
    <input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
  </label>
  <label>Password
    <input type="password" name="password" autocomplete="current-password" required>
  </label>
  <button class="cp-btn cp-btn-primary" type="submit">Sign in</button>
</form>
<p class="muted small">No account? Accounts are created by invitation only: ask your team's admin.</p>
