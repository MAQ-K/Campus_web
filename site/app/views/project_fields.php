<?php /* The project form fields, used to add and to edit. $members is the whole workspace team;
            $old['team'] holds the ids of the people ticked for this project. */
$picked = array_map('intval', $old['team'] ?? []);
?>
<label>Name
  <input type="text" name="name" value="<?= e($old['name'] ?? '') ?>" maxlength="150" required>
</label>
<label>Description (optional)
  <textarea name="description" rows="4" maxlength="5000"><?= e($old['description'] ?? '') ?></textarea>
</label>
<div class="form-row">
  <label>Status
    <select name="status">
      <?php foreach (project_statuses() as $value => $label): ?>
        <option value="<?= e($value) ?>" <?= ($old['status'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Starts on (optional)
    <input type="date" name="starts_on" value="<?= e($old['starts_on'] ?? '') ?>">
  </label>
  <label>Due date (optional)
    <input type="date" name="due_on" value="<?= e($old['due_on'] ?? '') ?>">
  </label>
</div>
<fieldset class="team-picks">
  <legend>Team</legend>
  <?php foreach ($members as $member): ?>
    <label class="team-pick">
      <input type="checkbox" name="team[]" value="<?= e($member['id']) ?>" <?= in_array((int) $member['id'], $picked, true) ? 'checked' : '' ?>>
      <?= avatar($member, 'cp-avatar-sm') ?><span><?= e($member['name']) ?></span>
    </label>
  <?php endforeach; ?>
</fieldset>
