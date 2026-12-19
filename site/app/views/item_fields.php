<?php /* The item form fields, used to add and to edit. $old holds what was typed before. */ ?>
<div class="form-row">
  <label>Type
    <select name="type">
      <?php foreach (item_types() as $option): ?>
        <option value="<?= e($option) ?>" <?= ($old['type'] ?? '') === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Due date (optional)
    <input type="datetime-local" name="due_at" value="<?= e($old['due_at'] ?? '') ?>">
  </label>
</div>
<label>Title
  <input type="text" name="title" value="<?= e($old['title'] ?? '') ?>" maxlength="200" required>
</label>
<label>Notes (optional). A web address you type here becomes a link.
  <textarea name="body" rows="4" maxlength="5000"><?= e($old['body'] ?? '') ?></textarea>
</label>
<?php // "files[]" with "multiple": you can pick several files at once. The browser only suggests the types in
      // "accept"; the server checks them again (app/uploads.php), because a browser can be tricked. ?>
<label>Files (optional): PDF, Word, PowerPoint, Excel, web page (HTML), pictures, text or zip, up to <?= e(file_size(FILE_MAX)) ?> each
  <input type="file" name="files[]" multiple accept="<?= e('.' . implode(',.', FILE_TYPES)) ?>">
</label>
