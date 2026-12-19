<?php /* The phase form fields, used to add and to edit. */ ?>
<label>Name
  <input type="text" name="name" value="<?= e($old['name'] ?? '') ?>" maxlength="150" required placeholder="Design">
</label>
<label>Goal (optional)
  <textarea name="goal" rows="3" maxlength="2000" placeholder="What is finished when this phase is done?"><?= e($old['goal'] ?? '') ?></textarea>
</label>
<div class="form-row">
  <label>Status
    <select name="status">
      <?php foreach (phase_statuses() as $value => $label): ?>
        <option value="<?= e($value) ?>" <?= ($old['status'] ?? 'not_started') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Starts on (optional)
    <input type="date" name="starts_on" value="<?= e($old['starts_on'] ?? '') ?>">
  </label>
  <label>Ends on (optional)
    <input type="date" name="ends_on" value="<?= e($old['ends_on'] ?? '') ?>">
  </label>
</div>
