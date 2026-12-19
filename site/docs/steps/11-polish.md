# Step 11: Polish

- 5 wrong passwords for one email from one computer: wait 15 minutes (migration 012, `login_attempts`).
- With `APP_DEBUG = false`, an unexpected error shows a calm page and is written to `storage/logs/`.
- Menu marks the open page; "Skip to content" link; visible keyboard focus; phone layout; favicon (from Campus).
- Fixed: `render()` ignored a value called `name`, so Edit profile showed "profile" in the name box.
- Fixed: the Actions column of the Members table was crooked.

## Known limits
- PHP's GD extension is off: uploaded photos are not resized and keep hidden data such as location.
- No "forgot password" link.
