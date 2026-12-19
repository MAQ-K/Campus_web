# Step 7: Projects and tasks

Goal: the team's projects, with a to-do list in each.

## Files
| File | Job |
| --- | --- |
| `database/migrations/008, 009` | `projects`, `tasks` |
| `app/controllers/projects.php` | List, add, edit, delete projects |
| `app/controllers/tasks.php` | Project page; add, edit, delete, tick tasks |
| `app/views/projects.php`, `project.php`, `project_edit.php`, `task_edit.php` | The pages |
| `app/views/project_fields.php`, `task_fields.php` | Shared form fields |
| `app/auth.php` | `can_tick()` |
| `app/bootstrap.php` | `valid_date()`, now also used by course items |

Removing a member (Members page) also unassigns their tasks.

## Permissions
| Action | Owner/Admin | Member |
| --- | --- | --- |
| See projects and tasks | yes | yes |
| Add, edit, delete projects and tasks | yes | no |
| Tick a task done / not done | only if assigned to them | only if assigned to them |

## Left out on purpose
Phases, checklists, requirements, materials, timeline, calendar.

## Check it works (tested 2026-12-09)
Someone outside the team cannot be assigned (even with a forged form); an owner cannot tick a member's task;
another workspace gets 404; deleting a project removes its tasks.
