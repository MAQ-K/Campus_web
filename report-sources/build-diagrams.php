<?php
// build-diagrams.php draws the six course diagrams as SVG pictures with plain PHP: no Graphviz, nothing downloaded.
// Then Microsoft Edge (already on the computer) saves each picture as PNG and PDF.
// The two ERDs read the tables, columns and foreign keys from the REAL database, so they always match the site.
//
//     C:\xampp\php\php.exe report-sources\build-diagrams.php
//
// Output: diagrams/NN_name.svg, .png, .pdf, and diagrams/source/NN_name.mmd (Mermaid text: paste it into draw.io
// with Arrange > Insert > Advanced > Mermaid, or into mermaid.live, to edit a diagram by hand).

require dirname(__DIR__) . '/site/app/bootstrap.php';

$root = str_replace('\\', '/', dirname(__DIR__));
$out  = "$root/diagrams";
@mkdir("$out/source", 0775, true);

const SANS = "'Segoe UI', Helvetica, Arial, sans-serif";
const MONO = "Consolas, 'Courier New', monospace";
const INK  = '#1f1f1f';
const GREY = '#555555';
const RED  = '#B3141B';
const PINK = '#F4C7C3';        // table / entity headers
const BLUE = '#DCE8FA';        // pages, use cases, participants
const LILAC = '#C9DAF8';       // controllers
const GREEN = '#D9EAD3';       // helpers
const YELLOW = '#FFF2CC';      // actors, visitor pages
const ROSE = '#F8D7D9';        // manager-only pages

// ---- Small drawing helpers ------------------------------------------------------------------------------------

function xml(string $s): string
{
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

// About how wide a text is, in pixels (good enough to size boxes; Consolas is exact: 0.55 of the size).
function text_width(string $s, float $size, bool $mono = false): float
{
    return mb_strlen($s) * $size * ($mono ? 0.55 : 0.58);
}

function text(float $x, float $y, string $s, array $o = []): string
{
    $size   = $o['size'] ?? 12;
    $anchor = $o['anchor'] ?? 'start';
    $weight = !empty($o['bold']) ? ' font-weight="700"' : '';
    $style  = !empty($o['italic']) ? ' font-style="italic"' : '';
    $family = !empty($o['mono']) ? MONO : SANS;
    $fill   = $o['color'] ?? INK;
    // halo: a white box behind the letters, so a line passing under the text does not cut it.
    $under = '';
    if (!empty($o['halo'])) {
        $w = text_width($s, $size, !empty($o['mono'])) * 0.92 + 6;
        $left = $anchor === 'middle' ? $x - $w / 2 : ($anchor === 'end' ? $x - $w + 3 : $x - 3);
        $under = '<rect x="' . round($left, 1) . '" y="' . round($y - $size + 1, 1) . '" width="' . round($w, 1) . '" height="' . ($size + 3) . '" fill="white"/>';
    }
    return $under . "<text x=\"" . round($x, 1) . "\" y=\"" . round($y, 1) . "\" font-family=\"$family\" font-size=\"$size\" "
         . "text-anchor=\"$anchor\" fill=\"$fill\"$weight$style>" . xml($s) . "</text>\n";
}

function rect(float $x, float $y, float $w, float $h, string $fill, array $o = []): string
{
    $r      = $o['r'] ?? 0;
    $stroke = $o['stroke'] ?? '#444444';
    $width  = $o['width'] ?? 1.2;
    $dash   = isset($o['dash']) ? " stroke-dasharray=\"{$o['dash']}\"" : '';
    return "<rect x=\"" . round($x, 1) . "\" y=\"" . round($y, 1) . "\" width=\"" . round($w, 1) . "\" height=\"" . round($h, 1)
         . "\" rx=\"$r\" fill=\"$fill\" stroke=\"$stroke\" stroke-width=\"$width\"$dash/>\n";
}

// A line through several points. $o: dash, color, width, start/end = name of a marker (see svg_page()).
function line(array $points, array $o = []): string
{
    $d = 'M' . implode(' L', array_map(fn ($p) => round($p[0], 1) . ' ' . round($p[1], 1), $points));
    $color = $o['color'] ?? GREY;
    $attrs = ' stroke-width="' . ($o['width'] ?? 1.3) . '"';
    $attrs .= isset($o['dash']) ? " stroke-dasharray=\"{$o['dash']}\"" : '';
    $attrs .= isset($o['start']) ? " marker-start=\"url(#{$o['start']})\"" : '';
    $attrs .= isset($o['end']) ? " marker-end=\"url(#{$o['end']})\"" : '';
    return "<path d=\"$d\" fill=\"none\" stroke=\"$color\"$attrs/>\n";
}

// A point on the side of a box. $at: a fraction (0..1) of the side, or a number of pixels from the top/left.
function port(array $box, string $side, float $at = 0.5): array
{
    $along = fn (float $length) => $at <= 1 ? $length * $at : $at;
    return match ($side) {
        'left'   => [$box['x'], $box['y'] + $along($box['h'])],
        'right'  => [$box['x'] + $box['w'], $box['y'] + $along($box['h'])],
        'top'    => [$box['x'] + $along($box['w']), $box['y']],
        'bottom' => [$box['x'] + $along($box['w']), $box['y'] + $box['h']],
    };
}

// A right-angled route from $a (leaving side $sa) to $b (arriving at side $sb). $mid: where the middle segment runs.
function route(array $a, string $sa, array $b, string $sb, ?float $mid = null): array
{
    $flat = fn ($s) => $s === 'left' || $s === 'right';
    if ($flat($sa) && $flat($sb)) {
        if (abs($a[1] - $b[1]) < 0.5) {
            return [$a, $b];
        }
        $mid ??= ($a[0] + $b[0]) / 2;
        return [$a, [$mid, $a[1]], [$mid, $b[1]], $b];
    }
    if (!$flat($sa) && !$flat($sb)) {
        if (abs($a[0] - $b[0]) < 0.5) {
            return [$a, $b];
        }
        $mid ??= ($a[1] + $b[1]) / 2;
        return [$a, [$a[0], $mid], [$b[0], $mid], $b];
    }
    return $flat($sa) ? [$a, [$b[0], $a[1]], $b] : [$a, [$a[0], $b[1]], $b];
}

// Unit vector pointing from $from to $to.
function direction(array $from, array $to): array
{
    $dx = $to[0] - $from[0];
    $dy = $to[1] - $from[1];
    $length = max(0.001, sqrt($dx * $dx + $dy * $dy));
    return [$dx / $length, $dy / $length];
}

// Crow's foot ends. "Many" at the child table, "one" at the parent. $optional draws the small circle (zero or ...).
function crow_many(array $end, array $before, bool $optional = true): string
{
    [$dx, $dy] = direction($before, $end);
    $base = [$end[0] - $dx * 13, $end[1] - $dy * 13];
    $svg  = line([$base, [$end[0] - $dy * 7, $end[1] + $dx * 7]], ['color' => INK]);
    $svg .= line([$base, [$end[0] + $dy * 7, $end[1] - $dx * 7]], ['color' => INK]);
    $svg .= line([$base, $end], ['color' => INK]);
    if ($optional) {
        $c = [$end[0] - $dx * 19, $end[1] - $dy * 19];
        $svg .= '<circle cx="' . round($c[0], 1) . '" cy="' . round($c[1], 1) . '" r="4" fill="white" stroke="' . INK . '" stroke-width="1.2"/>' . "\n";
    }
    return $svg;
}

function crow_one(array $end, array $before, bool $optional = false): string
{
    [$dx, $dy] = direction($before, $end);
    $bar = function (float $back) use ($end, $dx, $dy) {
        $p = [$end[0] - $dx * $back, $end[1] - $dy * $back];
        return line([[$p[0] - $dy * 7, $p[1] + $dx * 7], [$p[0] + $dy * 7, $p[1] - $dx * 7]], ['color' => INK]);
    };
    if ($optional) {
        $c = [$end[0] - $dx * 16, $end[1] - $dy * 16];
        return $bar(7) . '<circle cx="' . round($c[0], 1) . '" cy="' . round($c[1], 1) . '" r="4" fill="white" stroke="' . INK . '" stroke-width="1.2"/>' . "\n";
    }
    return $bar(7) . $bar(12);
}

// The whole SVG document. Markers: tri (hollow triangle, "is a"), open (open arrow, "uses"), fill (filled arrow),
// diamond (filled diamond, "made of").
function svg_page(float $w, float $h, string $title, string $body, string $subtitle = ''): string
{
    $w = ceil($w);
    $h = ceil($h);
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"$w\" height=\"$h\" viewBox=\"0 0 $w $h\">\n"
        . '<defs>'
        . '<marker id="tri" viewBox="0 0 12 12" refX="11" refY="6" markerWidth="14" markerHeight="14" orient="auto" markerUnits="userSpaceOnUse"><path d="M1 1 L11 6 L1 11 z" fill="white" stroke="' . INK . '" stroke-width="1.2"/></marker>'
        . '<marker id="open" viewBox="0 0 12 12" refX="11" refY="6" markerWidth="12" markerHeight="12" orient="auto" markerUnits="userSpaceOnUse"><path d="M1 1 L11 6 L1 11" fill="none" stroke="' . INK . '" stroke-width="1.3"/></marker>'
        . '<marker id="fill" viewBox="0 0 12 12" refX="11" refY="6" markerWidth="11" markerHeight="11" orient="auto" markerUnits="userSpaceOnUse"><path d="M1 1 L11 6 L1 11 z" fill="' . INK . '"/></marker>'
        . '<marker id="diamond" viewBox="0 0 20 12" refX="1" refY="6" markerWidth="20" markerHeight="12" orient="auto" markerUnits="userSpaceOnUse"><path d="M1 6 L10 1 L19 6 L10 11 z" fill="' . INK . '"/></marker>'
        . "</defs>\n"
        . "<rect width=\"100%\" height=\"100%\" fill=\"white\"/>\n"
        . text(30, 38, $title, ['size' => 22, 'bold' => true, 'color' => '#7a0f14'])
        . ($subtitle !== '' ? text(30, 60, $subtitle, ['size' => 12.5, 'color' => GREY]) : '')
        . $body . "</svg>\n";
}

// ---- 1. ERDs, read from the database ---------------------------------------------------------------------------

$columns = [];
foreach (db()->query("SELECT TABLE_NAME t, COLUMN_NAME c, COLUMN_TYPE y, COLUMN_KEY k FROM information_schema.COLUMNS
                      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME <> 'migrations' ORDER BY TABLE_NAME, ORDINAL_POSITION") as $r) {
    $columns[$r['t']][] = $r;
}
$foreign = [];                                                     // "tasks.project_id" => "projects"
foreach (db()->query("SELECT TABLE_NAME t, COLUMN_NAME c, REFERENCED_TABLE_NAME r FROM information_schema.KEY_COLUMN_USAGE
                      WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL") as $r) {
    $foreign["{$r['t']}.{$r['c']}"] = $r['r'];
}

// "int(10) unsigned" -> "INT", "enum('a','b')" -> "ENUM(a/b)", "varchar(255)" -> "VARCHAR(255)"
function short_type(string $type): string
{
    if (preg_match("/^enum\\((.*)\\)$/", $type, $m)) {
        return 'ENUM(' . str_replace(["'", ','], ['', '/'], $m[1]) . ')';
    }
    return strtoupper(trim(preg_replace('/\(\d+\)\s*unsigned|\s*unsigned/', '', $type)));
}

// One table box. $short keeps only keys and a few name-like columns (for the initial ERD).
function table_box(string $table, float $x, float $y, array $columns, array $foreign, bool $short = false, array $drawn = []): array
{
    $rows = [];
    foreach ($columns[$table] as $col) {
        // In the short (initial) ERD, a key to a table that is not drawn (tasks.phase_id) came later: leave it out.
        if ($short && isset($foreign["$table.{$col['c']}"]) && !in_array($foreign["$table.{$col['c']}"], $drawn, true)) {
            continue;
        }
        $mark = trim(($col['k'] === 'PRI' ? 'PK ' : ($col['k'] === 'UNI' ? 'UQ ' : ''))
                     . (isset($foreign["$table.{$col['c']}"]) ? 'FK' : ''));
        if ($short && $mark === '' && !in_array($col['c'], ['name', 'title', 'email', 'role', 'code', 'status', 'type', 'due_at'], true)) {
            continue;
        }
        $rows[] = [$mark, $col['c'], short_type($col['y'])];
    }
    $nameW = max(array_map(fn ($r) => mb_strlen($r[1]), $rows)) * 6.05;
    $typeW = max(array_map(fn ($r) => mb_strlen($r[2]), $rows)) * 5.5;
    $w = max(34 + $nameW + 14 + $typeW + 12, text_width($table, 13) + 30);
    $h = 26 + count($rows) * 17 + 6;
    return ['name' => $table, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'rows' => $rows, 'nameW' => $nameW];
}

function draw_table(array $b): string
{
    $svg  = rect($b['x'], $b['y'], $b['w'], $b['h'], 'white', ['stroke' => '#444444']);
    $svg .= rect($b['x'], $b['y'], $b['w'], 26, PINK, ['stroke' => '#444444']);
    $svg .= text($b['x'] + $b['w'] / 2, $b['y'] + 18, $b['name'], ['size' => 13, 'bold' => true, 'anchor' => 'middle']);
    foreach ($b['rows'] as $i => [$mark, $name, $type]) {
        $y = $b['y'] + 26 + 17 * $i + 15;
        $svg .= text($b['x'] + 6, $y, $mark, ['size' => 9, 'bold' => true, 'color' => '#7a1f1f', 'mono' => true]);
        $svg .= text($b['x'] + 34, $y, $name, ['size' => 11, 'mono' => true, 'bold' => str_contains($mark, 'PK')]);
        $svg .= text($b['x'] + 34 + $b['nameW'] + 14, $y, $type, ['size' => 10, 'mono' => true, 'color' => GREY]);
    }
    return $svg;
}

// One relationship line: parent (one) -> child (many). $points: the route. $optional: the child's column may be NULL.
function relation(array $points, bool $optional = false, string $label = ''): string
{
    $n = count($points);
    $svg = line($points, ['color' => INK, 'width' => 1.2])
         . crow_one($points[0], $points[1], $optional)
         . crow_many($points[$n - 1], $points[$n - 2]);
    if ($label !== '') {
        [$a, $z] = [$points[$n - 2], $points[$n - 1]];          // the label goes beside the middle of the last segment
        $svg .= abs($a[1] - $z[1]) < 0.5
            ? text(($a[0] + $z[0]) / 2, $a[1] - 6, $label, ['size' => 10, 'italic' => true, 'color' => GREY, 'anchor' => 'middle', 'halo' => true])
            : text($a[0] + 8, ($a[1] + $z[1]) / 2 + 4, $label, ['size' => 10, 'italic' => true, 'color' => GREY, 'halo' => true]);
    }
    return $svg;
}

// Puts tables in columns: $layout = [[table, table...], [table...]] left to right; $top: [table => y].
function place_columns(array $layout, array $top, array $columns, array $foreign, bool $short, float $x0, float $gap): array
{
    $boxes = [];
    $x = $x0;
    foreach ($layout as $column) {
        $width = 0;
        foreach ($column as $table) {
            $boxes[$table] = table_box($table, $x, $top[$table], $columns, $foreign, $short, array_merge(...$layout));
            $width = max($width, $boxes[$table]['w']);
        }
        $x += $width + $gap;
    }
    return $boxes;
}

function mermaid_erd(array $tables, array $columns, array $foreign, array $relations): string
{
    $m = "erDiagram\n";
    foreach ($relations as [$parent, $child, $optional, $label]) {
        $m .= "    $parent " . ($optional ? '|o' : '||') . "--o{ $child : \"" . ($label ?: 'has') . "\"\n";
    }
    foreach ($tables as $table) {
        $m .= "    $table {\n";
        foreach ($columns[$table] as $col) {
            $key = $col['k'] === 'PRI' ? ' PK' : (isset($foreign["$table.{$col['c']}"]) ? ' FK' : ($col['k'] === 'UNI' ? ' UK' : ''));
            $m .= '        ' . preg_replace('/[^A-Za-z0-9_]/', '_', strtolower(strtok(short_type($col['y']), '('))) . " {$col['c']}$key\n";
        }
        $m .= "    }\n";
    }
    return $m;
}

$svgs = [];
$mermaid = [];

// ---- 1a. Initial ERD (Phase 1): the core tables only ------------------------------------------------------

$t = fn ($table, $short) => table_box($table, 0, 0, $columns, $foreign, $short)['h'];
$y0 = 90;
$boxes = place_columns(
    [['workspaces', 'courses', 'course_items'], ['workspace_members', 'projects'], ['users', 'tasks']],
    ['workspaces' => $y0, 'workspace_members' => $y0, 'users' => $y0,
     'courses' => $y0 + 190, 'projects' => $y0 + 190, 'tasks' => $y0 + 190,
     'course_items' => $y0 + 190 + $t('courses', true) + 90],
    $columns, $foreign, true, 40, 110
);
$b = $boxes;
$svg = '';
$svg .= relation(route(port($b['workspaces'], 'right', 30), 'right', port($b['workspace_members'], 'left', 30), 'left'));
$svg .= relation(route(port($b['users'], 'left', 30), 'left', port($b['workspace_members'], 'right', 30), 'right'));
$svg .= relation(route(port($b['workspaces'], 'bottom', 40), 'bottom', port($b['courses'], 'top', 40), 'top'));
$svg .= relation(route(port($b['courses'], 'bottom', 40), 'bottom', port($b['course_items'], 'top', 40), 'top'));
$gapX = max($b['workspaces']['x'] + $b['workspaces']['w'], $b['courses']['x'] + $b['courses']['w'], $b['course_items']['x'] + $b['course_items']['w']) + 40;
$svg .= relation(route(port($b['workspaces'], 'right', 50), 'right', port($b['projects'], 'left', 30), 'left', $gapX));
$svg .= relation(route(port($b['projects'], 'right', 30), 'right', port($b['tasks'], 'left', 30), 'left'));
$svg .= relation(route(port($b['users'], 'bottom', 60), 'bottom', port($b['tasks'], 'top', 60), 'top'), true, 'assignee_id');
foreach ($b as $box) {
    $svg .= draw_table($box);
}
$w = max(array_map(fn ($x) => $x['x'] + $x['w'], $b)) + 40;
$h = max(array_map(fn ($x) => $x['y'] + $x['h'], $b)) + 40;
$svgs['02_initial_erd'] = svg_page($w, $h, 'Campus: initial ERD (Phase 1, the core tables)',
    $svg, 'Keys and main columns only. PK = primary key, FK = foreign key, UQ = unique. Crow\'s foot = many; two bars = exactly one; circle = zero allowed.');
$mermaid['02_initial_erd'] = mermaid_erd(array_keys($b), $columns, $foreign, [
    ['workspaces', 'workspace_members', false, 'has'], ['users', 'workspace_members', false, 'joins'],
    ['workspaces', 'courses', false, 'has'], ['courses', 'course_items', false, 'has'],
    ['workspaces', 'projects', false, 'has'], ['projects', 'tasks', false, 'has'], ['users', 'tasks', true, 'assignee'],
]);

// ---- 1b. Final ERD (Phase 2): every table ---------------------------------------------------------------------

$h = fn ($table) => $t($table, false);
$top = 90;
$rowB = $top + max($h('courses'), $h('course_items'), $h('item_files')) + 70;     // the project row
$tops = [
    'invitations' => $top, 'workspaces' => $top, 'courses' => $top, 'course_items' => $top, 'item_files' => $top,
    'manager_notes' => $top + $h('invitations') + 50,
    'login_attempts' => $top + $h('invitations') + 50 + $h('manager_notes') + 90,
    'workspace_members' => $top + $h('workspaces') + 60,
    'users' => $top + $h('workspaces') + 60 + $h('workspace_members') + 60,
    'projects' => $rowB, 'phases' => $rowB, 'tasks' => $rowB, 'checklist_items' => $rowB,
    'task_comments' => $rowB + $h('checklist_items') + 50,
    'project_members' => $rowB + $h('projects') + 70,
    'project_requirements' => $rowB + $h('phases') + 50,
    'project_materials' => $rowB + $h('phases') + 50 + $h('project_requirements') + 40,
];
$boxes = place_columns(
    [['invitations', 'manager_notes', 'login_attempts'], ['workspaces', 'workspace_members', 'users'],
     ['courses', 'projects', 'project_members'], ['course_items', 'phases', 'project_requirements', 'project_materials'],
     ['item_files', 'tasks'], ['checklist_items', 'task_comments']],
    $tops, $columns, $foreign, false, 40, 110
);
$b = $boxes;
$right = fn ($table) => $b[$table]['x'] + $b[$table]['w'];
$svg = '';
// The team: workspaces at the centre of who belongs where.
$svg .= relation(route(port($b['workspaces'], 'left', 13 + 0), 'left', port($b['invitations'], 'right', 13), 'right'));
$svg .= relation(route(port($b['workspaces'], 'left', 45), 'left', port($b['manager_notes'], 'right', 30), 'right'));
$svg .= relation(route(port($b['workspaces'], 'bottom', 50), 'bottom', port($b['workspace_members'], 'top', 50), 'top'));
$svg .= relation(route(port($b['users'], 'top', 50), 'top', port($b['workspace_members'], 'bottom', 50), 'bottom'));
$svg .= relation(route(port($b['workspaces'], 'right', 13), 'right', port($b['courses'], 'left', 13), 'left'));
$svg .= relation(route(port($b['workspaces'], 'right', 45), 'right', port($b['projects'], 'left', 30), 'left', max($right('workspaces'), $right('workspace_members'), $right('users')) + 35));
// Courses.
$svg .= relation(route(port($b['courses'], 'right', 30), 'right', port($b['course_items'], 'left', 30), 'left'));
$svg .= relation(route(port($b['course_items'], 'right', 30), 'right', port($b['item_files'], 'left', 30), 'left'));
// Projects.
$gap2 = $right('projects');
$svg .= relation(route(port($b['projects'], 'right', 30), 'right', port($b['phases'], 'left', 30), 'left'));
$svg .= relation(route(port($b['projects'], 'right', 70), 'right', port($b['project_requirements'], 'left', 30), 'left', $gap2 + 70));
$svg .= relation(route(port($b['projects'], 'right', 100), 'right', port($b['project_materials'], 'left', 30), 'left', $gap2 + 40));
$svg .= relation(route(port($b['projects'], 'bottom', 50), 'bottom', port($b['project_members'], 'top', 50), 'top'));
$svg .= relation(route(port($b['users'], 'right', $b['users']['h'] - 30), 'right', port($b['project_members'], 'left', 30), 'left',
                       $right('users') + 60));
$svg .= relation([port($b['projects'], 'top', $b['projects']['w'] - 30), [$b['projects']['x'] + $b['projects']['w'] - 30, $rowB - 25],
                  [$b['tasks']['x'] + 40, $rowB - 25], port($b['tasks'], 'top', 40)]);
$svg .= relation(route(port($b['phases'], 'right', 30), 'right', port($b['tasks'], 'left', 30), 'left'), true, 'phase_id');
$svg .= relation(route(port($b['tasks'], 'right', 30), 'right', port($b['checklist_items'], 'left', 30), 'left'));
$svg .= relation(route(port($b['tasks'], 'right', 60), 'right', port($b['task_comments'], 'left', 30), 'left'));
$bottomY = max(array_map(fn ($x) => $x['y'] + $x['h'], $b)) + 40;
$svg .= relation([port($b['users'], 'bottom', 60), [$b['users']['x'] + 60, $bottomY], [$b['tasks']['x'] + 80, $bottomY],
                  port($b['tasks'], 'bottom', 80)], true, '');
$svg .= text($b['tasks']['x'] + 86, $b['tasks']['y'] + $b['tasks']['h'] + 28, 'assignee_id', ['size' => 10, 'italic' => true, 'color' => GREY]);
$svg .= text($b['login_attempts']['x'], $b['login_attempts']['y'] - 10, 'No links: only sign-in uses it.', ['size' => 10, 'italic' => true, 'color' => GREY]);
foreach ($b as $box) {
    $svg .= draw_table($box);
}
$w = max(array_map(fn ($x) => $x['x'] + $x['w'], $b)) + 40;
$svgs['05_final_erd'] = svg_page($w, $bottomY + 40, 'Campus: final ERD (' . count($columns) . ' tables, read from the database)', $svg,
    'Not drawn, to keep it readable: almost every table also has workspace_id -> workspaces and created_by -> users. '
    . 'Crow\'s foot = many; two bars = exactly one; circle = zero allowed.');
$mermaid['05_final_erd'] = mermaid_erd(array_keys($columns), $columns, $foreign, [
    ['workspaces', 'invitations', false, 'has'], ['workspaces', 'manager_notes', false, 'has'],
    ['workspaces', 'workspace_members', false, 'has'], ['users', 'workspace_members', false, 'joins'],
    ['workspaces', 'courses', false, 'has'], ['courses', 'course_items', false, 'has'], ['course_items', 'item_files', false, 'has'],
    ['workspaces', 'projects', false, 'has'], ['projects', 'phases', false, 'has'], ['projects', 'project_requirements', false, 'has'],
    ['projects', 'project_materials', false, 'has'], ['projects', 'project_members', false, 'team'], ['users', 'project_members', false, 'is on'],
    ['projects', 'tasks', false, 'has'], ['phases', 'tasks', true, 'groups'], ['tasks', 'checklist_items', false, 'has'],
    ['tasks', 'task_comments', false, 'has'], ['users', 'tasks', true, 'assignee'],
]);

// ---- 2. Use case diagram ------------------------------------------------------------------------------------

$leftCases = [
    'Visitor' => ['Sign in', 'Accept an invitation (create account)'],
    'Member'  => ['See Home: tasks and deadlines', 'Browse courses and items', 'Add or edit a course item with files',
                  'Open a file (PDF, HTML page...)', 'See projects, plan, phases and tasks', 'Tick own task and checklist steps',
                  'Comment on a task', 'See the team', 'Edit profile and change password', 'Search everything', 'Sign out'],
];
$rightCases = [
    'Admin' => ['Add, edit, delete courses', 'Add, edit, archive, delete projects and their team', 'Manage phases and requirements',
                'Manage tasks and checklist steps', 'Manage materials (files, links, notes)', 'Invite people and change roles',
                'Use the manager dashboard'],
    'Owner' => ['Remove a member'],
];
$pitch = 50; $ew = 300; $eh = 38;
$boxX = 230; $boxY = 90; $colL = $boxX + 40 + $ew / 2; $colR = $colL + $ew + 70;
$boxW = $ew * 2 + 70 + 80; $actorL = 110; $actorR = $boxX + $boxW + 120;
$svg = '';
$caseSvg = '';
$actorAt = [];
$row = 0.8;
foreach ($leftCases as $actor => $cases) {
    $first = $row;
    foreach ($cases as $case) {
        $cy = $boxY + $row * $pitch + 20;
        $caseSvg .= "<ellipse cx=\"$colL\" cy=\"$cy\" rx=\"" . ($ew / 2) . "\" ry=\"" . ($eh / 2) . "\" fill=\"" . BLUE . "\" stroke=\"#4a6fa5\" stroke-width=\"1.2\"/>\n"
                  . text($colL, $cy + 4.5, $case, ['size' => 12.5, 'anchor' => 'middle']);
        $cases_at[$actor][] = [$colL - $ew / 2, $cy];
        $row++;
    }
    $actorAt[$actor] = [$actorL, $boxY + (($first + $row - 1) / 2) * $pitch + 20];
    $row += 0.6;
}
$leftRows = $row;
$row = 2.4;
foreach ($rightCases as $actor => $cases) {
    $first = $row;
    foreach ($cases as $case) {
        $cy = $boxY + $row * $pitch + 20;
        $caseSvg .= "<ellipse cx=\"$colR\" cy=\"$cy\" rx=\"" . ($ew / 2) . "\" ry=\"" . ($eh / 2) . "\" fill=\"" . BLUE . "\" stroke=\"#4a6fa5\" stroke-width=\"1.2\"/>\n"
                  . text($colR, $cy + 4.5, $case, ['size' => 12.5, 'anchor' => 'middle']);
        $cases_at[$actor][] = [$colR + $ew / 2, $cy];
        $row++;
    }
    $actorAt[$actor] = [$actorR, $boxY + (($first + $row - 1) / 2) * $pitch + 20 + ($actor === 'Owner' ? 40 : 0)];
    $row += 1.2;
}
$boxH = max($leftRows, $row) * $pitch;
$svg .= rect($boxX, $boxY, $boxW, $boxH, '#fbfcff', ['stroke' => '#4a6fa5', 'width' => 1.5, 'r' => 6]);
$svg .= text($boxX + $boxW / 2, $boxY + 24, 'Campus (the website)', ['size' => 15, 'bold' => true, 'anchor' => 'middle', 'color' => '#2b4c7e']);
foreach ($cases_at as $actor => $points) {
    [$ax, $ay] = $actorAt[$actor];
    $hand = $ax < $boxX ? $ax + 22 : $ax - 22;
    foreach ($points as $p) {
        $svg .= line([[$hand, $ay - 6], $p], ['color' => GREY, 'width' => 1.1]);
    }
}
$svg .= $caseSvg;
$actorSvg = function (string $name, float $x, float $y): string {
    $s = "<circle cx=\"$x\" cy=\"" . ($y - 34) . "\" r=\"10\" fill=\"" . YELLOW . "\" stroke=\"" . INK . "\" stroke-width=\"1.4\"/>\n";
    $s .= line([[$x, $y - 24], [$x, $y + 4]], ['color' => INK, 'width' => 1.4]);
    $s .= line([[$x - 18, $y - 12], [$x + 18, $y - 12]], ['color' => INK, 'width' => 1.4]);
    $s .= line([[$x - 14, $y + 24], [$x, $y + 4], [$x + 14, $y + 24]], ['color' => INK, 'width' => 1.4]);
    return $s . text($x, $y + 42, $name, ['size' => 13, 'bold' => true, 'anchor' => 'middle']);
};
foreach ($actorAt as $name => [$x, $y]) {
    $svg .= $actorSvg($name, $x, $y);
}
// "is a": the Owner is an Admin, the Admin is a Member (they can do everything the one above can).
[$ox, $oy] = $actorAt['Owner'];
[$adx, $ady] = $actorAt['Admin'];
[$mx, $my] = $actorAt['Member'];
$svg .= line([[$ox, $oy - 46], [$adx, $ady + 50]], ['color' => INK, 'end' => 'tri']);
$under = $boxY + $boxH + 40;
$svg .= line([[$adx + 20, $ady + 10], [$adx + 70, $ady + 10], [$adx + 70, $under], [$mx, $under], [$mx, $my + 50]], ['color' => INK, 'end' => 'tri']);
$svg .= text($adx + 76, $ady + 30, 'is a', ['size' => 11, 'italic' => true, 'color' => GREY]);
$svg .= text($ox + 8, ($oy + $ady) / 2 + 10, 'is a', ['size' => 11, 'italic' => true, 'color' => GREY]);
$svgs['01_use_case'] = svg_page($actorR + 120, $under + 30, 'Campus: use case diagram', $svg,
    'An Admin can do everything a Member can (the arrow "is a"); the Owner can do everything an Admin can.');
$mm = "flowchart LR\n";
foreach (array_merge($leftCases, $rightCases) as $actor => $cases) {
    $mm .= "    $actor([\"$actor\"])\n";
    foreach ($cases as $i => $case) {
        $id = strtolower(substr($actor, 0, 1)) . $i;
        $mm .= "    $actor --- $id((\"" . str_replace('"', "'", $case) . "\"))\n";
    }
}
$mermaid['01_use_case'] = $mm . "    Owner -. is a .-> Admin\n    Admin -. is a .-> Member\n";

// ---- 3. Sequence diagram: a member adds a lecture with a PDF ------------------------------------------------

$who = ['Member', 'Browser', 'index.php (router)', 'item_create() (items.php)', 'auth.php (helpers)', 'uploads.php', 'Database', 'storage/files (disk)'];
$steps = [   // [from, to, text]; from > to = an answer (dashed); from == to = the function does it itself
    [0, 1, 'fills "Add an item": Lecture, title, slides.pdf; presses Add item'],
    [1, 2, 'POST /item?course=5 (multipart: fields, _token, files[])'],
    [2, 3, 'runs the function listed for "POST /item"'],
    [3, 4, 'require_login()'],
    [4, 6, 'SELECT the signed-in user and their team'],
    [6, 4, 'user row (with workspace_id and role)'],
    [4, 3, '$me'],
    [3, 6, 'find_course(): SELECT ... WHERE id = ? AND workspace_id = ?'],
    [6, 3, 'course row (else 404 page)'],
    [3, 5, 'upload_too_big()?'],
    [5, 3, 'no'],
    [3, 4, 'verify_csrf(): is _token right?'],
    [3, 3, 'item_input(): type, title 1-200, notes, real date'],
    [3, 5, 'files_problem(): each file 20 MB or less, type in FILE_TYPES'],
    [5, 3, 'null = all fine'],
    [3, 6, 'INSERT INTO course_items (...) VALUES (?, ?, ...)'],
    [3, 5, 'store_file(slides.pdf)'],
    [5, 7, 'move_uploaded_file() under a new random name'],
    [5, 3, '"9f3a...c1.pdf"'],
    [3, 6, 'INSERT INTO item_files (item_id, title, file_name, size)'],
    [3, 3, "flash('Item added with 1 file.')"],
    [3, 1, '302 redirect to /course?id=5'],
    [1, 2, 'GET /course?id=5'],
    [2, 1, 'the course page: the lecture with its PDF chip'],
    [1, 0, 'sees "Item added with 1 file."'],
];
$gap = 200; $top = 130; $row = 34; $x0 = 30;
$lane = fn (int $i) => $x0 + $gap * $i + $gap / 2;
$w = $x0 * 2 + $gap * count($who);
$h = $top + $row * count($steps) + 130;
$svg = '';
foreach ($who as $i => $label) {
    $x = $lane($i);
    $svg .= line([[$x, 106], [$x, $h - 70]], ['color' => '#9a9a9a', 'dash' => '5 4', 'width' => 1]);
    $svg .= rect($x - 88, 76, 176, 30, $i === 0 ? YELLOW : BLUE, ['r' => 6, 'stroke' => '#4a6fa5']);
    $svg .= text($x, 95.5, $label, ['size' => 11.5, 'anchor' => 'middle', 'bold' => $i === 3]);
}
// The "alt" frame: what happens when a file is refused.
$altFrom = 13; $altTo = 14;
$fy1 = $top + $row * $altFrom + 4; $fy2 = $top + $row * ($altTo + 1) + 6;
$svg .= rect($lane(3) - 70, $fy1, $lane(5) - $lane(3) + 150, $fy2 - $fy1, 'none', ['stroke' => '#7a0f14', 'dash' => '4 3']);
$svg .= rect($lane(3) - 70, $fy1, 34, 15, '#7a0f14', ['stroke' => '#7a0f14']);
$svg .= text($lane(3) - 53, $fy1 + 11.5, 'alt', ['size' => 10, 'bold' => true, 'anchor' => 'middle', 'color' => 'white']);
foreach ($steps as $i => [$from, $to, $label]) {
    $y = $top + $row * $i + 24;
    $x1 = $lane($from);
    $x2 = $lane($to);
    $label = ($i + 1) . '. ' . $label;
    if ($from === $to) {
        $svg .= line([[$x1, $y - 9], [$x1 + 34, $y - 9], [$x1 + 34, $y + 7], [$x1 + 3, $y + 7]], ['color' => INK, 'end' => 'fill']);
        $svg .= text($x1 + 42, $y + 3, $label, ['size' => 11.5, 'halo' => true]);
    } else {
        $back = $from > $to;
        $x2a = $x2 + ($back ? 2 : -2);
        $svg .= line([[$x1, $y], [$x2a, $y]], ['color' => INK, 'end' => $back ? 'open' : 'fill'] + ($back ? ['dash' => '6 4'] : []));
        $svg .= text(($x1 + $x2) / 2, $y - 6, $label, ['size' => 11.5, 'anchor' => 'middle', 'halo' => true]);
    }
}
$svg .= text($lane(5) + 84, $fy1 + 12, '[a file is too big or not allowed]', ['size' => 10.5, 'italic' => true, 'color' => '#7a0f14', 'halo' => true]);
$svg .= text($lane(5) + 84, $fy1 + 26, '-> the form is shown again with the', ['size' => 10.5, 'italic' => true, 'color' => '#7a0f14', 'halo' => true]);
$svg .= text($lane(5) + 84, $fy1 + 40, 'message; NOTHING is saved (steps 16-25 skipped)', ['size' => 10.5, 'italic' => true, 'color' => '#7a0f14', 'halo' => true]);
$svg .= text($x0, $h - 40, 'Solid arrow = a call or request. Dashed arrow = the answer. Other ways out: not signed in -> step 3 sends the '
    . 'browser to /login; course of another team -> 404; wrong _token -> 403.', ['size' => 11.5, 'color' => GREY]);
$svgs['03_sequence_add_lecture'] = svg_page($w, $h, 'Sequence diagram: a member adds a lecture with a PDF file', $svg,
    'One full scenario, from the button press to the saved rows and file (use case UC-01).');
$mm = "sequenceDiagram\n";
foreach ($who as $i => $label) {
    $mm .= "    participant P$i as $label\n";
}
foreach ($steps as [$from, $to, $label]) {
    $mm .= "    P$from" . ($from > $to ? '-->>' : '->>') . "P$to: " . str_replace([';', '#'], [',', ''], $label) . "\n";
}
$mermaid['03_sequence_add_lecture'] = $mm;

// ---- 4. Class diagram ------------------------------------------------------------------------------------------

// A UML box: name compartment, attributes, operations.
function uml_box(float $x, float $y, string $stereo, string $name, array $attrs, array $ops, string $fill, float $minW = 0): array
{
    $lines = array_merge([$name], $attrs, $ops);
    $w = max($minW, max(array_map(fn ($l) => text_width($l, 11, true), $lines)) + 22, text_width($name, 13) + 24);
    $h = 40 + max(1, count($attrs)) * 15 + 8 + ($ops ? count($ops) * 15 + 8 : 0);
    return compact('x', 'y', 'w', 'h', 'stereo', 'name', 'attrs', 'ops', 'fill');
}

function draw_uml(array $b): string
{
    $svg  = rect($b['x'], $b['y'], $b['w'], $b['h'], 'white', ['stroke' => '#444444']);
    $svg .= rect($b['x'], $b['y'], $b['w'], 38, $b['fill'], ['stroke' => '#444444']);
    $svg .= text($b['x'] + $b['w'] / 2, $b['y'] + 14, '«' . $b['stereo'] . '»', ['size' => 10, 'anchor' => 'middle', 'color' => GREY]);
    $svg .= text($b['x'] + $b['w'] / 2, $b['y'] + 31, $b['name'], ['size' => 13, 'bold' => true, 'anchor' => 'middle']);
    $y = $b['y'] + 38;
    foreach ($b['attrs'] ?: [''] as $i => $a) {
        $svg .= text($b['x'] + 8, $y + 15 * $i + 15, $a, ['size' => 10.5, 'mono' => true]);
    }
    if ($b['ops']) {
        $y += max(1, count($b['attrs'])) * 15 + 8;
        $svg .= line([[$b['x'], $y], [$b['x'] + $b['w'], $y]], ['color' => '#444444', 'width' => 1]);
        foreach ($b['ops'] as $i => $o) {
            $svg .= text($b['x'] + 8, $y + 15 * $i + 15, $o, ['size' => 10.5, 'mono' => true]);
        }
    }
    return $svg;
}

// An association line with multiplicities at both ends. $made: the start end is a filled diamond (composition).
function assoc(array $points, string $m1, string $m2, string $label = '', bool $made = false): string
{
    $n = count($points);
    $svg = line($points, ['color' => INK, 'width' => 1.2] + ($made ? ['start' => 'diamond'] : []));
    foreach ([[$points[0], $points[1], $m1, $made ? 24 : 10], [$points[$n - 1], $points[$n - 2], $m2, 10]] as [$p, $q, $m, $back]) {
        [$dx, $dy] = direction($p, $q);
        $svg .= text($p[0] + $dx * $back + ($dy != 0 ? 6 : 0), $p[1] + $dy * ($back + 6) + ($dx != 0 ? -5 : 4), $m, ['size' => 11, 'bold' => true]);
    }
    if ($label !== '') {
        $a = $points[intdiv($n, 2) - 1];
        $c = $points[intdiv($n, 2)];
        $svg .= text(($a[0] + $c[0]) / 2 + 6, ($a[1] + $c[1]) / 2 - 6, $label, ['size' => 10.5, 'italic' => true, 'color' => GREY]);
    }
    return $svg;
}

$entities = [
    // key => [name, attributes, column, row]
    'inv'  => ['Invitation', ['email: string', 'role: admin|member', '-token_hash: string', 'expires_at: datetime', 'accepted_at: datetime'], 0, 0],
    'ws'   => ['Workspace', ['id: int', 'name: string'], 1, 0],
    'mem'  => ['Membership', ['role: owner|admin|member', 'joined_at: datetime'], 2, 0],
    'user' => ['User', ['id: int', 'name: string', 'email: string', '-password_hash: string', 'avatar: string', 'bio: string', 'last_seen_at: datetime'], 4, 0],
    'att'  => ['LoginAttempt', ['email: string', 'ip: string', 'attempted_at: datetime'], 5, 0],
    'note' => ['ManagerNote', ['body: string', 'created_at: datetime'], 0, 1],
    'crs'  => ['Course', ['code: string', 'name: string', 'instructor: string'], 1, 1],
    'item' => ['CourseItem', ['type: lecture|section|', '      assignment|extra', 'title: string', 'body: text', 'due_at: datetime'], 2, 1],
    'file' => ['ItemFile', ['title: string', 'file_name: string', 'size_bytes: int'], 3, 1],
    'req'  => ['ProjectRequirement', ['text: string', 'is_done: bool'], 0, 2],
    'prj'  => ['Project', ['name: string', 'description: text', 'status: active|on_hold|done', 'starts_on: date', 'due_on: date', 'archived_at: datetime'], 1, 2],
    'ph'   => ['Phase', ['position: int', 'name: string', 'goal: text', 'starts_on: date', 'ends_on: date', 'status: not_started|', '   in_progress|done'], 2, 2],
    'task' => ['Task', ['title: string', 'description: text', 'status: todo|done', 'priority: low|normal|high', 'due_at: datetime'], 3, 2],
    'mat'  => ['ProjectMaterial', ['kind: file|link|note', 'folder: string', 'title: string', 'url: string', 'body: text', 'file_name: string'], 1, 3],
    'chk'  => ['ChecklistItem', ['text: string', 'is_done: bool'], 3, 3],
    'cmt'  => ['TaskComment', ['body: text', 'created_at: datetime'], 4, 3],
];
$cw = 230; $cpitch = 300; $cx0 = 60; $cy0 = 120;
$e = [];
foreach ($entities as $key => [$name, $attrs, $col, $rowNo]) {
    $e[$key] = uml_box($cx0 + $col * $cpitch, 0, 'entity', $name, $attrs, [], YELLOW, $cw);
}
// Rows: each row starts below the tallest box of the row above.
$rowTop = [];
$y = $cy0;
for ($r = 0; $r <= 3; $r++) {
    $rowTop[$r] = $y;
    $tallest = 0;
    foreach ($entities as $key => $info) {
        if ($info[3] === $r) {
            $e[$key]['y'] = $y;
            $tallest = max($tallest, $e[$key]['h']);
        }
    }
    $y += $tallest + 90;
}
$entitiesBottom = $y - 50;
$svg = '';
$svg .= rect(30, $cy0 - 45, $cx0 + 6 * $cpitch - 40, $entitiesBottom - $cy0 + 45, '#fffdf5', ['stroke' => '#c9a227', 'dash' => '6 4', 'r' => 8]);
$svg .= text(46, $cy0 - 22, 'Entities: one per database table (the data)', ['size' => 14, 'bold' => true, 'color' => '#7a5c00']);
$gapL = $e['ws']['x'] - 30;                // the gap left of the Workspace column
$svg .= assoc(route(port($e['ws'], 'left', 46), 'left', port($e['inv'], 'right', 46), 'right'), '1', '*', '', true);
$svg .= assoc(route(port($e['ws'], 'left', 62), 'left', port($e['note'], 'right', 50), 'right', $gapL - 10), '1', '*', '', true);
$svg .= assoc(route(port($e['ws'], 'left', 76), 'left', port($e['prj'], 'left', 50), 'left', $gapL + 15), '1', '*', '', true);
$svg .= assoc(route(port($e['ws'], 'bottom', 0.5), 'bottom', port($e['crs'], 'top', 0.5), 'top'), '1', '*', '', true);
$svg .= assoc(route(port($e['ws'], 'right', 50), 'right', port($e['mem'], 'left', 50), 'left'), '1', '*', '', true);
$svg .= assoc(route(port($e['user'], 'left', 50), 'left', port($e['mem'], 'right', 50), 'right'), '1', '*');
$svg .= assoc(route(port($e['crs'], 'right', 50), 'right', port($e['item'], 'left', 50), 'left'), '1', '*', '', true);
$svg .= assoc(route(port($e['item'], 'right', 50), 'right', port($e['file'], 'left', 50), 'left'), '1', '*', '', true);
$svg .= assoc(route(port($e['prj'], 'left', 80), 'left', port($e['req'], 'right', 80 - ($e['req']['y'] - $e['prj']['y'])), 'right'), '1', '*', '', true);
$svg .= assoc(route(port($e['prj'], 'right', 50), 'right', port($e['ph'], 'left', 50), 'left'), '1', '*', '', true);
$svg .= assoc(route(port($e['ph'], 'right', 50), 'right', port($e['task'], 'left', 50), 'left'), '0..1', '*');
$svg .= assoc(route(port($e['prj'], 'bottom', 0.5), 'bottom', port($e['mat'], 'top', 0.5), 'top'), '1', '*', '', true);
$belowC = $rowTop[3] - 40;
$svg .= assoc([port($e['prj'], 'bottom', 0.85), [$e['prj']['x'] + $e['prj']['w'] * 0.85, $belowC],
               [$e['task']['x'] + 40, $belowC], port($e['task'], 'bottom', 40)], '1', '*', '', true);
$svg .= assoc(route(port($e['task'], 'bottom', 0.6), 'bottom', port($e['chk'], 'top', 0.6 * $e['task']['w']), 'top'), '1', '*', '', true);
$svg .= assoc(route(port($e['task'], 'right', $e['task']['h'] - 20), 'right', port($e['cmt'], 'top', 40), 'top'), '1', '*', '', true);
$userDown = $e['user']['x'] + 160;
$svg .= assoc([port($e['user'], 'bottom', 160), [$userDown, $e['task']['y'] + 40], port($e['task'], 'right', 40)], '0..1', '*', 'assignee');
$teamY = $rowTop[2] - 45;
$svg .= assoc([port($e['user'], 'bottom', 60), [$e['user']['x'] + 60, $teamY], [$e['prj']['x'] + 160, $teamY], port($e['prj'], 'top', 160)],
              '*', '*', 'team (project_members)');
$svg .= text($e['att']['x'], $e['att']['y'] + $e['att']['h'] + 18, 'Used only by sign-in: no links.', ['size' => 10.5, 'italic' => true, 'color' => GREY]);
foreach ($e as $box) {
    $svg .= draw_uml($box);
}
// Controllers and helpers.
$controllers = [
    ['auth.php', ['login_page()', 'login_submit()', 'logout()', 'invite_page()', 'invite_submit()']],
    ['home.php', ['home_page()', 'upcoming()']],
    ['courses.php', ['courses_page()', 'course_create()', 'course_update()', 'course_delete()']],
    ['items.php', ['course_page()', 'item_create()', 'item_update()', 'item_delete()', 'item_file_download()', 'item_file_delete()']],
    ['projects.php', ['projects_page()', 'project_page()', 'project_create()', 'project_update()', 'project_archive()', 'project_delete()']],
    ['phases.php', ['phase_create()', 'phase_update()', 'phase_move()', 'phase_delete()', 'requirement_create()', 'requirement_toggle()']],
    ['tasks.php', ['task_page()', 'task_create()', 'task_update()', 'task_tick()', 'check_create()', 'check_toggle()', 'comment_create()']],
    ['materials.php', ['material_create()', 'material_update()', 'material_delete()', 'file_download()']],
    ['members.php', ['members_page()', 'member_invite()', 'invite_revoke()', 'member_role()', 'member_remove()']],
    ['profile.php', ['profile_page()', 'profile_save()', 'password_change()', 'avatar_file()']],
    ['manage.php', ['manage_page()', 'note_create()', 'note_delete()']],
    ['search.php', ['search_page()']],
];
$ctlTop = $entitiesBottom + 120;
$c = [];
foreach ($controllers as $i => [$name, $ops]) {
    $c[$i] = uml_box($cx0 + ($i % 6) * $cpitch, 0, 'controller', $name, [], $ops, LILAC, $cw);
}
$tallest = max(array_map(fn ($x) => $x['h'], array_slice($c, 0, 6)));
foreach ($c as $i => $box) {
    $c[$i]['y'] = $ctlTop + ($i >= 6 ? $tallest + 40 : 0);
}
$ctlBottom = max(array_map(fn ($x) => $x['y'] + $x['h'], $c)) + 30;
$svg .= rect(30, $ctlTop - 45, $cx0 + 6 * $cpitch - 40, $ctlBottom - $ctlTop + 45, '#f7f9ff', ['stroke' => '#4a6fa5', 'dash' => '6 4', 'r' => 8]);
$svg .= text(46, $ctlTop - 22, 'Controllers: app/controllers/*.php (one function per page or action, called by the router)', ['size' => 14, 'bold' => true, 'color' => '#2b4c7e']);
foreach ($c as $box) {
    $svg .= draw_uml($box);
}
$helpers = [
    ['bootstrap.php', ['db()', 'e()', 'linked()', 'url()', 'view()', 'render()', 'redirect()', 'flash()', 'valid_date()', 'icon()']],
    ['auth.php', ['current_user()', 'require_login()', 'require_role()', 'csrf_field()', 'verify_csrf()', 'is_manager()', 'can_tick()', 'can_delete_item()']],
    ['uploads.php', ['picked_files()', 'files_problem()', 'store_file()', 'send_file()', 'delete_stored_files()', 'upload_too_big()']],
];
$hTop = $ctlBottom + 120;
$hb = [];
foreach ($helpers as $i => [$name, $ops]) {
    $hb[$i] = uml_box($cx0 + (1 + $i * 1.5) * $cpitch, $hTop, 'helpers', $name, [], $ops, GREEN, $cw + 40);
}
$hBottom = max(array_map(fn ($x) => $x['y'] + $x['h'], $hb)) + 30;
$svg .= rect(30, $hTop - 45, $cx0 + 6 * $cpitch - 40, $hBottom - $hTop + 45, '#f6fbf4', ['stroke' => '#4f8a3c', 'dash' => '6 4', 'r' => 8]);
$svg .= text(46, $hTop - 22, 'Helpers: app/bootstrap.php, app/auth.php, app/uploads.php (shared by every controller)', ['size' => 14, 'bold' => true, 'color' => '#2f5d22']);
foreach ($hb as $box) {
    $svg .= draw_uml($box);
}
$midX = $cx0 + 6 * $cpitch - 100;
$svg .= line([[$midX, $ctlTop - 45], [$midX, $entitiesBottom + 2]], ['color' => INK, 'dash' => '7 5', 'end' => 'open', 'width' => 1.5]);
$svg .= text($midX - 10, ($ctlTop - 45 + $entitiesBottom) / 2 + 4, '«use»: read and write with SQL (? placeholders)', ['size' => 11, 'italic' => true, 'anchor' => 'end', 'color' => GREY]);
$svg .= line([[$midX, $ctlBottom], [$midX, $hTop - 47]], ['color' => INK, 'dash' => '7 5', 'end' => 'open', 'width' => 1.5]);
$svg .= text($midX - 8, ($ctlBottom + $hTop - 45) / 2 + 4, '«use»: every controller', ['size' => 11, 'italic' => true, 'anchor' => 'end', 'color' => GREY]);
$svgs['04_class_diagram'] = svg_page($cx0 + 6 * $cpitch + 10, $hBottom + 30, 'Campus: class diagram', $svg,
    'The code is plain PHP functions, not classes. So these are LOGICAL classes: an entity is a table, a controller is one file of functions. '
    . 'Filled diamond = made of (deleted together). - = private (never shown).');
$mm = "classDiagram\n";
foreach ($entities as [$name, $attrs]) {
    $mm .= "    class $name {\n" . implode('', array_map(fn ($a) => '        ' . str_replace('|', ' or ', trim($a)) . "\n", $attrs)) . "    }\n";
}
foreach ([['Workspace', 'Invitation'], ['Workspace', 'ManagerNote'], ['Workspace', 'Membership'], ['Workspace', 'Course'], ['Workspace', 'Project'],
          ['Course', 'CourseItem'], ['CourseItem', 'ItemFile'], ['Project', 'Phase'], ['Project', 'Task'], ['Project', 'ProjectRequirement'],
          ['Project', 'ProjectMaterial'], ['Task', 'ChecklistItem'], ['Task', 'TaskComment']] as [$a, $z]) {
    $mm .= "    $a \"1\" *-- \"*\" $z\n";
}
$mermaid['04_class_diagram'] = $mm . "    User \"1\" -- \"*\" Membership\n    Phase \"0..1\" -- \"*\" Task\n"
    . "    User \"0..1\" -- \"*\" Task : assignee\n    User \"*\" -- \"*\" Project : team\n";

// ---- 5. Site map ------------------------------------------------------------------------------------------------

// [id, label, address, kind]: kind = visitor | main | page | manager | file
$pages = [
    ['login', 'Sign in', '/login', 'visitor'], ['invite', 'Accept invitation', '/invite?token=...', 'visitor'],
    ['home', 'Home', '/', 'main'],
    ['projects', 'Projects', '/projects', 'main'], ['courses', 'Courses', '/courses', 'main'], ['members', 'Members', '/members', 'main'],
    ['profile', 'Edit profile, change password', '/profile', 'main'], ['search', 'Search', '/search?q=...', 'page'],
    ['manage', 'Manager dashboard', '/manage', 'manager'],
    ['project', 'Project page', '/project?id=N', 'main'], ['course', 'Course page', '/course?id=N', 'main'],
    ['task', 'Task page', '/task?id=N', 'page'], ['pedit', 'Edit project', '/project/edit?id=N', 'manager'],
    ['phedit', 'Edit phase', '/phase/edit?id=N', 'manager'], ['medit', 'Edit material', '/material/edit?id=N', 'manager'],
    ['pfile', 'Open a project file', '/file?id=N', 'file'],
    ['cedit', 'Edit course', '/course/edit?id=N', 'manager'], ['iedit', 'Edit item (add files)', '/item/edit?id=N', 'page'],
    ['ifile', 'Open an item file', '/item/file?id=N', 'file'],
    ['tedit', 'Edit task', '/task/edit?id=N', 'manager'],
];
$links = [['login', 'home'], ['invite', 'home'], ['home', 'projects'], ['home', 'courses'], ['home', 'members'], ['home', 'profile'],
          ['home', 'search'], ['home', 'manage'], ['projects', 'project'], ['courses', 'course'],
          ['project', 'task'], ['project', 'pedit'], ['project', 'phedit'], ['project', 'medit'], ['project', 'pfile'],
          ['course', 'cedit'], ['course', 'iedit'], ['course', 'ifile'], ['task', 'tedit']];
$col = ['login' => 0, 'invite' => 0, 'home' => 1, 'projects' => 2, 'courses' => 2, 'members' => 2, 'profile' => 2, 'search' => 2,
        'manage' => 2, 'project' => 3, 'course' => 3, 'task' => 4, 'pedit' => 4, 'phedit' => 4, 'medit' => 4, 'pfile' => 4,
        'cedit' => 4, 'iedit' => 4, 'ifile' => 4, 'tedit' => 5];
// Rows (in units of 70 px): column 4 is the longest; parents sit at the middle of their children.
$rowOf = ['task' => 0, 'pedit' => 1, 'phedit' => 2, 'medit' => 3, 'pfile' => 4, 'cedit' => 5.4, 'iedit' => 6.4, 'ifile' => 7.4,
          'tedit' => 0, 'project' => 2, 'course' => 6.4, 'projects' => 2, 'courses' => 6.4, 'members' => 8.6, 'profile' => 9.6,
          'search' => 10.6, 'manage' => 11.6, 'home' => 6.4, 'login' => 5.8, 'invite' => 7];
$bw = 210; $bh = 46; $colPitch = 290; $sx0 = 40; $sy0 = 100;
$box = [];
foreach ($pages as [$id, $label, $address, $kind]) {
    $box[$id] = ['x' => $sx0 + $col[$id] * $colPitch, 'y' => $sy0 + $rowOf[$id] * 70, 'w' => $bw, 'h' => $bh,
                 'label' => $label, 'address' => $address, 'kind' => $kind];
}
$svg = '';
$children = [];
foreach ($links as [$from, $to]) {
    $children[$from][] = $to;
}
foreach ($children as $from => $list) {
    $a = port($box[$from], 'right');
    $busX = $a[0] + ($colPitch - $bw) / 2;
    foreach ($list as $to) {
        $style = $box[$to]['kind'] === 'manager' && $from === 'home' ? ['color' => RED, 'dash' => '6 4'] : ['color' => GREY];
        $own = $box[$to]['kind'] === 'manager' && $from === 'home' ? $busX + 14 : $busX;     // the red line runs beside the bus
        $svg .= line(route($a, 'right', port($box[$to], 'left'), 'left', $own), $style + ['end' => 'fill', 'width' => 1.3]);
    }
}
$fills = ['visitor' => YELLOW, 'main' => BLUE, 'page' => BLUE, 'manager' => ROSE, 'file' => '#ffffff'];
foreach ($box as $id => $b) {
    $svg .= rect($b['x'], $b['y'], $b['w'], $b['h'], $fills[$b['kind']], ['r' => 8,
        'stroke' => $b['kind'] === 'manager' ? RED : '#4a6fa5', 'width' => $b['kind'] === 'main' ? 2.2 : 1.2,
        'dash' => $b['kind'] === 'file' ? '5 4' : null] + ($b['kind'] === 'file' ? ['dash' => '5 4'] : []));
    $svg .= text($b['x'] + $b['w'] / 2, $b['y'] + 20, $b['label'], ['size' => 12.5, 'bold' => true, 'anchor' => 'middle']);
    $svg .= text($b['x'] + $b['w'] / 2, $b['y'] + 36, $b['address'], ['size' => 11, 'mono' => true, 'anchor' => 'middle', 'color' => GREY]);
}
$legendY = $sy0 + 12.8 * 70;
$legend = [[YELLOW, '#4a6fa5', 1.2, null, 'Visitors (not signed in)'], [BLUE, '#4a6fa5', 2.2, null, 'Main page (in the menu)'],
           [BLUE, '#4a6fa5', 1.2, null, 'Inner page, every member'], [ROSE, RED, 1.2, null, 'Owner and admins only'],
           ['#ffffff', '#4a6fa5', 1.2, '5 4', 'Opens a file in a new tab']];
foreach ($legend as $i => [$fill, $stroke, $width, $dash, $label]) {
    $lx = $sx0 + $i * 250;
    $svg .= rect($lx, $legendY, 34, 22, $fill, ['r' => 5, 'stroke' => $stroke, 'width' => $width] + ($dash ? ['dash' => $dash] : []));
    $svg .= text($lx + 44, $legendY + 15.5, $label, ['size' => 12]);
}
$svg .= text($sx0, $legendY + 50, 'Every signed-in page also has the menu (Home, Projects, Courses, Members, Manage) and the search. '
    . 'A manager page asked for by a member answers 403; another team\'s id answers 404.', ['size' => 12, 'color' => GREY]);
$svgs['06_site_map'] = svg_page($sx0 + 6 * $colPitch, $legendY + 80, 'Campus: site map', $svg,
    'Every box is one address in the route table (site/public/index.php). Forms post to their own addresses (not drawn).');
$mm = "flowchart LR\n";
foreach ($pages as [$id, $label, $address]) {
    $mm .= "    {$id}[\"$label<br/>$address\"]\n";
}
foreach ($links as [$a, $z]) {
    $mm .= "    $a --> $z\n";
}
$mermaid['06_site_map'] = $mm;

// ---- 6. Write SVG and Mermaid, then PNG and PDF with Edge --------------------------------------------------

foreach (glob("$out/*.{svg,png,pdf}", GLOB_BRACE) as $old) {
    unlink($old);                                   // old pictures (the old names are not all the same as the new ones)
}
foreach (glob("$out/source/*") as $old) {
    unlink($old);                                   // the old full-Campus sources (a copy is in old-full-campus/)
}
foreach ($svgs as $name => $svg) {
    file_put_contents("$out/$name.svg", $svg);
}
foreach ($mermaid as $name => $text) {
    file_put_contents("$out/source/$name.mmd", $text);
}

$edge = array_values(array_filter(['C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
                                   'C:/Program Files/Microsoft/Edge/Application/msedge.exe'], 'is_file'))[0] ?? null;
if (!$edge) {
    exit("SVG files written. Microsoft Edge was not found, so there are no PNG or PDF files.\n");
}
$work = str_replace('\\', '/', sys_get_temp_dir()) . '/campus-diagrams';
@mkdir($work, 0775, true);
function run_edge(string $edge, string $work, string $options, string $url): void
{
    shell_exec("\"$edge\" --headless=new --disable-gpu --hide-scrollbars --user-data-dir=\"$work/profile\" "
        . "--allow-file-access-from-files --virtual-time-budget=3000 $options \"$url\" 2>NUL");
}
foreach ($svgs as $name => $svg) {
    preg_match('/width="(\d+)" height="(\d+)"/', $svg, $m);
    [$w, $h] = [(int) $m[1], (int) $m[2]];
    file_put_contents("$work/one.html", "<!doctype html><body style='margin:0;background:#fff'><img src='file:///$out/$name.svg' style='width:{$w}px;height:{$h}px;display:block'>");
    run_edge($edge, $work, "--window-size=$w,$h --force-device-scale-factor=1.5 --screenshot=\"$out/$name.png\"", "file:///$work/one.html");
    file_put_contents("$work/one.html", "<!doctype html><style>@page{size:{$w}px {$h}px;margin:0}body{margin:0}img{width:{$w}px;height:" . ($h - 2) . "px;display:block}</style><img src='file:///$out/$name.svg'>");
    run_edge($edge, $work, "--no-pdf-header-footer --print-to-pdf=\"$out/$name.pdf\"", "file:///$work/one.html");
    echo "$name: {$w} x {$h} px" . (is_file("$out/$name.png") && is_file("$out/$name.pdf") ? '' : '  (PNG or PDF MISSING)') . "\n";
}
echo "Done. Pictures in diagrams/, editable Mermaid text in diagrams/source/.\n";
