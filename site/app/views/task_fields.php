<?php /* The task form fields, used to add and to edit. $members is the team, $phases this project's phases. */ ?>
<label>Task
  <input type="text" name="title" value="<?= e($old['title'] ?? '') ?>" maxlength="200" required>
</label>
<label>Description (optional)
  <textarea name="description" rows="3" maxlength="5000" placeholder="What exactly needs doing, and what counts as finished?"><?= e($old['description'] ?? '') ?></textarea>
</label>
<div class="form-row">
  <label>Assigned to
    <select name="assignee_id">
      <option value="">Nobody</option>
      <?php foreach ($members as $member): ?>
        <option value="<?= e($member['id']) ?>" <?= (string) ($old['assignee_id'] ?? '') === (string) $member['id'] ? 'selected' : '' ?>><?= e($member['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Due date (optional)
    <input type="datetime-local" name="due_at" value="<?= e($old['due_at'] ?? '') ?>">
  </label>
</div>
<div class="form-row">
  <label>Phase
    <select name="phase_id">
      <option value="">No phase</option>
      <?php foreach ($phases as $phase): ?>
        <option value="<?= e($phase['id']) ?>" <?= (string) ($old['phase_id'] ?? '') === (string) $phase['id'] ? 'selected' : '' ?>><?= e($phase['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Priority
    <select name="priority">
      <?php foreach (task_priorities() as $value => $label): ?>
        <option value="<?= e($value) ?>" <?= ($old['priority'] ?? 'normal') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
</div>
