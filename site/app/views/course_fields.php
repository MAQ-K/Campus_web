<?php /* The course form fields, used to add and to edit. $old holds what was typed before. */ ?>
<label>Code
  <input type="text" name="code" value="<?= e($old['code'] ?? '') ?>" maxlength="20" required>
</label>
<label>Name
  <input type="text" name="name" value="<?= e($old['name'] ?? '') ?>" maxlength="150" required>
</label>
<label>Instructor (optional)
  <input type="text" name="instructor" value="<?= e($old['instructor'] ?? '') ?>" maxlength="100">
</label>
