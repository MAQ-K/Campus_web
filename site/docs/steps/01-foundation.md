# Step 1: Foundation

Goal: an empty but complete skeleton. One page ("Home") travels through every layer we will use for all pages.

## How one request flows
1. Browser asks for `http://localhost/campus-web/site/`.
2. `site/.htaccess` sends it into `public/` (so `app/`, `config/`, `.env` are never reachable).
3. `public/.htaccess`: a real file (css) is served as it is; anything else goes to `public/index.php`.
4. `index.php` loads `app/bootstrap.php` (settings, errors, session, helpers), then every file in `app/controllers/`.
5. It builds the path (`/`), looks up `GET /` in the route table and runs `home_page()`.
6. `home_page()` calls `view('home', [...])`: the page template is rendered, then wrapped in `layout.php`.

## Files
| File | Job |
| --- | --- |
| `config/app.php` | Site name and time zone, one place |
| `.env` / `.env.example` | Secrets (database login). `.env` is never shared |
| `app/bootstrap.php` | Runs every request: settings, errors, security headers, session, helpers `e() url() redirect() view() render() not_found()` |
| `public/index.php` | The router (route table) |
| `app/controllers/home.php` | `home_page()`: gathers data, calls `view()` |
| `app/views/layout.php` | Header, footer, loads CSS; prints `$content` |
| `app/views/home.php`, `404.php` | Page bodies |
| `public/assets/theme.css` | All colors as variables, base styles |

## Rules we follow from now on
- Print every value with `e()`.
- Every link goes through `url()`.
- Colors only from `theme.css` variables; the site name only from `config('name')`.
- A new page = a controller function + a line in the route table + a view file.

## Check it works
Open `http://localhost/campus-web/site/`: you should see "Foundation works" and a table with the PHP version.
`http://localhost/campus-web/site/anything` must show "Page not found".
