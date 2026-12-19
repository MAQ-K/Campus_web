# Step 4: Members page

Goal: see the team; owner and admins manage it.

## Files
| File | Job |
| --- | --- |
| `app/controllers/members.php` | `members_page`, `member_invite`, `invite_revoke`, `member_role`, `member_remove` |
| `app/views/members.php`, `403.php` | The page, and "You can't do that" |
| `app/auth.php` | `is_manager`, `can_change_role`, `can_remove`, `require_role`, `forbidden` |
| `app/bootstrap.php` | `flash()` / `take_flash()` one-time messages |
| `public/assets/app.js` | "Are you sure?" on forms with `data-confirm` |

`database/invite.php` was removed: invitations are made on this page. No new tables.

## Permissions
| Action | Owner | Admin | Member |
| --- | --- | --- | --- |
| See the team | yes | yes | yes |
| Invite, cancel an invitation, switch admin/member | yes | yes | no |
| Remove a person | yes | no | no |

Nobody can change the owner or themselves.

## Decisions
- Removing deletes the membership, not the account. A removed person cannot sign in; inviting them again sets a new name and password.
- Losing the manager role (demoted or removed) cancels that person's unused invitations.
- A new invitation replaces an older unused one for the same email.

## Check it works (tested 2026-12-09)
As a member there are no manager controls and manager POSTs get 403; an unknown id gets 404.
