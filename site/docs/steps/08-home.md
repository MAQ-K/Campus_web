# Step 8: Home

Goal: show each person what needs attention.

## Files
| File | Job |
| --- | --- |
| `app/controllers/home.php` | `home_page()`, `upcoming()` (deadlines from course items and tasks), `is_past()` |
| `app/views/home.php` | My open tasks, coming up, active projects, courses |
| `app/views/deadlines.php` | The deadline list, also used by the Manager dashboard |

No new tables. `upcoming()` joins two queries with `UNION ALL`. Calendar and announcements are left out.
