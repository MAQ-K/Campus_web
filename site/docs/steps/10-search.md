# Step 10: Search

Goal: one search box for the whole workspace.

## Files
`app/controllers/search.php` (five `LIKE` queries, 20 results each), `app/views/search.php`, the box in `layout.php`.

- Every query is filtered by `workspace_id`.
- `%` and `_` typed by the visitor are escaped.
- At least 2 characters. It is a GET form, so a result page can be bookmarked.
