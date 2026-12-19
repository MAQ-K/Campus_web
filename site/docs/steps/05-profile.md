# Step 5: Edit profile

Goal: each person edits their own name, bio and picture.

## Files
| File | Job |
| --- | --- |
| `database/migrations/005` | Adds `users.avatar` |
| `app/controllers/profile.php` | `profile_page`, `profile_save`, `check_photo`, `avatar_file`, `built_in_avatars` |
| `app/views/profile.php` | The form (`multipart/form-data`) |
| `app/bootstrap.php` | `avatar()` helper, used in the top bar, Members and the profile |
| `public/assets/avatars/` | Six built-in pictures, copied from Campus (MA.ALQERSH) |
| `storage/avatars/` | Uploaded photos, outside `public/` |

## Safety
- No user id comes from the visitor: only the signed-in account is changed.
- Upload: 2 MB max; type read from the file's content (`finfo`) and `getimagesize`; saved under a random name.
- Photos are sent by `GET /avatar?u=ID`, only to signed-in people in the same workspace.

## Known limit
PHP's GD extension is off, so photos are not resized and keep their hidden data (such as GPS location).

## Check it works (tested 2026-12-09)
A text or PHP file renamed to `.png` is refused, so is a file over 2 MB; another workspace gets 404 for the photo.
