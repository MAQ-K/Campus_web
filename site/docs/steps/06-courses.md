# Step 6: Courses and Course

Goal: a team's courses and what is inside each one.

## Files
| File | Job |
| --- | --- |
| `database/migrations/006, 007` | `courses`, `course_items` |
| `app/controllers/courses.php` | List, add, edit, delete courses |
| `app/controllers/items.php` | Course page (with type filter), add, edit, delete items |
| `app/views/courses.php`, `course.php`, `course_edit.php`, `item_edit.php` | The pages |
| `app/views/course_fields.php`, `item_fields.php` | Form fields shared by "add" and "edit" |
| `app/auth.php` | `can_delete_item()` |

## Permissions
| Action | Owner/Admin | Member |
| --- | --- | --- |
| See courses and items | yes | yes |
| Add, edit, delete courses | yes | no |
| Add and edit items | yes | yes |
| Delete an item | any | only their own |

## Left out on purpose
Semesters, file attachments, study progress, grades.

## Check it works (tested 2026-12-09)
Wrong input shows a message and keeps what was typed; another workspace gets 404 for these courses and items;
deleting a course removes its items.
