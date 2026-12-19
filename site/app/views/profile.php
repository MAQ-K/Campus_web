<header class="page-head">
  <h1>Edit profile</h1>
  <p class="lead"><?= e($me['email']) ?> · <?= e(ucfirst($me['role'])) ?></p>
</header>

<section class="panel narrow">
  <?php if ($error): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($error) ?></p><?php endif; ?>

  <!-- enctype is required for a form that sends a file -->
  <form class="form" method="post" action="<?= e(url('/profile')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Name
      <input type="text" name="name" value="<?= e($name) ?>" maxlength="100" autocomplete="name" required>
    </label>
    <label>Short description
      <textarea name="bio" rows="3" maxlength="300"><?= e($bio) ?></textarea>
    </label>

    <?php // Round choices, like Campus: the radio button is hidden and the picture is the button; the picked one gets a red ring. ?>
    <fieldset class="pic-field">
      <legend>Picture</legend>
      <div class="pic-grid">
        <label class="pic-option">
          <input type="radio" name="avatar" value="keep" checked>
          <span class="pic-preview"><?= avatar($me) ?></span>Current
        </label>
        <label class="pic-option">
          <input type="radio" name="avatar" value="none">
          <span class="pic-preview"><?= e(initials($me['name'])) ?></span>Initials
        </label>
        <?php foreach (built_in_avatars() as $number => $file): ?>
          <label class="pic-option">
            <input type="radio" name="avatar" value="<?= e($file) ?>">
            <span class="pic-preview"><img src="<?= e(url('/assets/avatars/' . $file)) ?>" alt=""></span><span class="cp-sr">Avatar <?= e($number + 1) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <label>Or upload a photo (JPG, PNG, WebP or GIF, up to 2 MB)
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
      </label>
    </fieldset>

    <div class="form-actions"><button class="cp-btn cp-btn-primary" type="submit">Save</button></div>
  </form>
</section>

<?php // A separate form, so saving your name never touches your password. The id lets an error jump here. ?>
<section class="panel narrow" id="password">
  <h2>Change password</h2>
  <?php if ($passwordError ?? null): ?><p class="alert" role="alert"><?= icon('alert') ?><?= e($passwordError) ?></p><?php endif; ?>
  <form class="form" method="post" action="<?= e(url('/profile/password')) ?>">
    <?= csrf_field() ?>
    <label>Current password
      <input type="password" name="current_password" autocomplete="current-password" required>
    </label>
    <label>New password (8 to 72 characters)
      <input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required>
    </label>
    <label>New password again
      <input type="password" name="repeat_password" minlength="8" maxlength="72" autocomplete="new-password" required>
    </label>
    <div class="form-actions"><button class="cp-btn cp-btn-primary" type="submit">Change password</button></div>
  </form>
</section>
