<?php
/* The Members page. Roles are design-system badges: owner and admin get the dark one. */
$roleBadge = fn ($role) => '<span class="cp-badge' . ($role === 'member' ? '' : ' cp-badge-dark') . '">' . e(ucfirst($role)) . '</span>';
?>
<header class="page-head">
  <h1>Members</h1>
  <p class="lead"><?= e($me['workspace_name']) ?> · <?= e(count($members)) ?> in the team</p>
</header>

<?php if ($link): ?>
  <section class="flash" role="status">
    <p><strong>Invitation link.</strong> Copy it now and send it to the person. It is shown only once, works once, and lasts 7 days.</p>
    <div class="copy">
      <input class="cp-input" id="invite-link" type="text" readonly value="<?= e($link) ?>" aria-label="Invitation link">
      <button class="cp-btn cp-btn-secondary" type="button" data-copy="invite-link"><?= icon('copy') ?>Copy link</button>
    </div>
  </section>
<?php endif; ?>

<section class="panel">
  <div class="table-wrap">
    <table class="table members-table">
      <tr><th>Name</th><th>Role</th><th>Joined</th><?php if (is_manager($me)): ?><th><span class="cp-sr">Actions</span></th><?php endif; ?></tr>
      <?php foreach ($members as $member): ?>
        <tr>
          <td>
            <div class="person">
              <?= avatar($member) ?>
              <span>
                <strong><?= e($member['name']) ?></strong>
                <span class="small muted"><?= e($member['email']) ?></span>
                <?php if ($member['bio'] !== ''): ?><span class="small member-bio"><?= e($member['bio']) ?></span><?php endif; ?>
              </span>
            </div>
          </td>
          <td><?= $roleBadge($member['role']) ?></td>
          <td class="muted"><?= e(date('j M Y', strtotime($member['joined_at']))) ?></td>
          <?php if (is_manager($me)): ?>
            <td>
              <div class="actions">
                <?php if (can_change_role($me, $member)): ?>
                  <form class="inline" method="post" action="<?= e(url('/members/role')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= e($member['id']) ?>">
                    <input type="hidden" name="role" value="<?= $member['role'] === 'admin' ? 'member' : 'admin' ?>">
                    <button class="cp-btn cp-btn-secondary" type="submit">Make <?= $member['role'] === 'admin' ? 'member' : 'admin' ?></button>
                  </form>
                <?php endif; ?>
                <?php if (can_remove($me, $member)): ?>
                  <form class="inline" method="post" action="<?= e(url('/members/remove')) ?>" data-confirm="Remove <?= e($member['name']) ?> from the team?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= e($member['id']) ?>">
                    <button class="cp-btn cp-btn-secondary is-danger" type="submit">Remove</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</section>

<?php if (is_manager($me)): ?>
  <details class="panel narrow">
    <summary>Invite someone</summary>
    <form class="form" method="post" action="<?= e(url('/members/invite')) ?>">
      <?= csrf_field() ?>
      <div class="form-row">
        <label>Email <input type="email" name="email" maxlength="190" required></label>
        <label>Role
          <select name="role">
            <option value="member">Member</option>
            <option value="admin">Admin</option>
          </select>
        </label>
      </div>
      <div class="form-actions"><button class="cp-btn cp-btn-primary" type="submit">Create invitation link</button></div>
    </form>
  </details>

  <section class="section" aria-labelledby="invites-h">
    <h2 class="panel-title" id="invites-h">Waiting invitations</h2>
    <?php if (!$invites): ?>
      <div class="empty"><p>None. New invitations wait here until they are used.</p></div>
    <?php else: ?>
      <ul class="item-list">
        <?php foreach ($invites as $invite): ?>
          <li class="item-row">
            <div class="item-main">
              <strong><?= e($invite['email']) ?></strong>
              <span class="item-meta"><span><?= e(ucfirst($invite['role'])) ?></span><span><?= icon('clock') ?>Expires <?= e(date('j M Y', strtotime($invite['expires_at']))) ?></span></span>
            </div>
            <form class="inline" method="post" action="<?= e(url('/members/revoke')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="invite_id" value="<?= e($invite['id']) ?>">
              <button class="cp-btn cp-btn-ghost is-danger" type="submit">Cancel</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endif; ?>
