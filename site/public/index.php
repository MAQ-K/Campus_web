<?php
// index.php is the FRONT CONTROLLER: every request in the site arrives here.
// It looks at the method and path ("GET /courses") and runs the function listed for it.

require dirname(__DIR__) . '/app/bootstrap.php';
foreach (glob(ROOT . '/app/controllers/*.php') as $file) {   // load all controller files
    require $file;
}

// The path the visitor asked for, without the BASE folder: "/campus-web/site/courses" -> "/courses"
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = '/' . trim(substr($path, strlen(BASE)), '/');
define('PATH', $path);                                   // the menu uses it to mark the open page

// THE ROUTE TABLE: "METHOD /path" => name of the function to run.
// Each new page we build adds one line here.
$routes = [
    'GET /'        => 'home_page',
    'GET /login'   => 'login_page',
    'POST /login'  => 'login_submit',
    'POST /logout' => 'logout',
    'GET /invite'  => 'invite_page',
    'POST /invite' => 'invite_submit',
    'GET /manage'              => 'manage_page',
    'POST /manage/note'        => 'note_create',
    'POST /manage/note/delete' => 'note_delete',
    'GET /search'              => 'search_page',
    'GET /projects'        => 'projects_page',
    'POST /projects'       => 'project_create',
    'GET /project'         => 'project_page',
    'GET /project/edit'    => 'project_edit_page',
    'POST /project/update' => 'project_update',
    'POST /project/delete' => 'project_delete',
    'POST /project/archive' => 'project_archive',
    'POST /task'           => 'task_create',
    'GET /task'            => 'task_page',
    'GET /task/edit'       => 'task_edit_page',
    'POST /task/update'    => 'task_update',
    'POST /task/delete'    => 'task_delete',
    'POST /task/tick'      => 'task_tick',
    // Step 16: the rest of the Project page (plan, checklists, comments, materials).
    'POST /requirement'        => 'requirement_create',
    'POST /requirement/toggle' => 'requirement_toggle',
    'POST /requirement/delete' => 'requirement_delete',
    'POST /phase'          => 'phase_create',
    'GET /phase/edit'      => 'phase_edit_page',
    'POST /phase/update'   => 'phase_update',
    'POST /phase/move'     => 'phase_move',
    'POST /phase/delete'   => 'phase_delete',
    'POST /check'          => 'check_create',
    'POST /check/toggle'   => 'check_toggle',
    'POST /check/delete'   => 'check_delete',
    'POST /comment'        => 'comment_create',
    'POST /comment/delete' => 'comment_delete',
    'POST /material'        => 'material_create',
    'GET /material/edit'    => 'material_edit_page',
    'POST /material/update' => 'material_update',
    'POST /material/delete' => 'material_delete',
    'GET /file'             => 'file_download',
    'GET /courses'        => 'courses_page',
    'POST /courses'       => 'course_create',
    'GET /course'         => 'course_page',
    'GET /course/edit'    => 'course_edit_page',
    'POST /course/update' => 'course_update',
    'POST /course/delete' => 'course_delete',
    'POST /item'          => 'item_create',
    'GET /item/edit'      => 'item_edit_page',
    'POST /item/update'   => 'item_update',
    'POST /item/delete'   => 'item_delete',
    'GET /item/file'          => 'item_file_download',   // Step 17: open a file of a lecture/assignment...
    'POST /item/file/delete'  => 'item_file_delete',
    'GET /profile'  => 'profile_page',
    'POST /profile' => 'profile_save',
    'POST /profile/password' => 'password_change',   // Step 17
    'GET /avatar'   => 'avatar_file',
    'GET /members'         => 'members_page',
    'POST /members/invite' => 'member_invite',
    'POST /members/revoke' => 'invite_revoke',
    'POST /members/role'   => 'member_role',
    'POST /members/remove' => 'member_remove',
];

$handler = $routes[$_SERVER['REQUEST_METHOD'] . ' ' . $path] ?? 'not_found';
$handler();
