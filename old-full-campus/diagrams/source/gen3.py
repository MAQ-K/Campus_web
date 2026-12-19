import subprocess, os, shutil
import gen_erd_mod as G
O='/mnt/user-data/outputs/campus-web/diagrams/'; S=O+'source/'
def render(dot,base,dpi=100):
    open(S+base+'.dot','w').write(dot)
    subprocess.run(['dot','-Tpdf',S+base+'.dot','-o',O+base+'.pdf'],check=True)
    subprocess.run(['dot','-Tsvg',S+base+'.dot','-o',O+base+'.svg'],check=True)
    subprocess.run(['dot','-Tpng',f'-Gdpi={dpi}',S+base+'.dot','-o',O+base+'.png'],check=True)

# ---------- 02 initial ERD ----------
filt={'users':['id','name','email','password_hash'],'workspaces':['id','name'],
 'workspace_members':['workspace_id','user_id','role'],
 'invitations':['id','workspace_id','email','role','token_hash','invited_by'],
 'semesters':['id','workspace_id','name'],
 'courses':['id','workspace_id','semester_id','code','name','instructor'],
 'course_items':['id','course_id','type','title','due_at','status'],
 'projects':['id','workspace_id','semester_id','name','status','due_on'],
 'project_members':['project_id','user_id'],
 'tasks':['id','project_id','assignee_id','title','status','due_at'],
 'announcements':['id','workspace_id','title','is_pinned']}
extra='''
 { rank=same; users; workspaces; }
'''
G.build(list(filt),O+'02_initial_erd','Campus - Initial ERD (core tables only: who, courses, projects)',
        filt=filt,ws_edges=tuple(filt),skip_targets=('workspaces',),rankdir='TB',cluster=False,extra=extra,
        note='Initial version: keys and the main columns only. Crow foot = many, bar = one.\\lMore tables (files, comments, events, logs) are added in the final ERD.\\l')
for ext in ('dot',): shutil.move(O+'02_initial_erd.dot',S+'02_initial_erd.dot')
shutil.move(O+'05_final_erd.dot',S+'05_final_erd.dot') if os.path.exists(O+'05_final_erd.dot') else None

# ---------- 01 use case ----------
uc=r'''digraph UC {
 graph [rankdir=LR,fontname=Helvetica,fontsize=22,label="Campus - Use case diagram",labelloc=t,pad=0.4,nodesep=0.35,ranksep=1.6,splines=true];
 node [fontname=Helvetica,fontsize=11];
 edge [fontname=Helvetica,fontsize=9,color="#555555",arrowhead=none];
 node [shape=plaintext];
 visitor [label=<<TABLE BORDER="0"><TR><TD>&#9786;</TD></TR><TR><TD><B>Visitor</B><BR/>(not signed in)</TD></TR></TABLE>>];
 member  [label=<<TABLE BORDER="0"><TR><TD>&#9786;</TD></TR><TR><TD><B>Member</B></TD></TR></TABLE>>];
 admin   [label=<<TABLE BORDER="0"><TR><TD>&#9786;</TD></TR><TR><TD><B>Admin</B><BR/>(manager)</TD></TR></TABLE>>];
 owner   [label=<<TABLE BORDER="0"><TR><TD>&#9786;</TD></TR><TR><TD><B>Owner</B><BR/>(manager)</TD></TR></TABLE>>];
 subgraph cluster_sys { label="Campus system"; style="rounded"; color="#444444"; fontsize=14;
  node [shape=ellipse,style=filled,fillcolor="#FFFFFF",width=2.4];
  subgraph cluster_a { label="Accounts"; style=dashed; color="#aaaaaa";
   u_login [label="Sign in"]; u_invite [label="Accept invite\n(register + set password)"]; u_reset [label="Reset password\nwith link"]; u_out [label="Sign out"]; u_err [label="Show error\n(wrong password,\ntoo many tries)",style="filled,dashed",fillcolor="#FFF2CC"]; }
  subgraph cluster_b { label="Everyone signed in"; style=dashed; color="#aaaaaa";
   u_home [label="View home dashboard"]; u_courses [label="Browse courses"]; u_course [label="View a course\nand its items"];
   u_study [label="Mark lecture\nas studied"]; u_projects [label="View projects\nand tasks"]; u_task [label="Tick own assigned task"];
   u_members [label="View members"]; u_prof [label="Edit own profile"]; u_search [label="Search"]; }
  subgraph cluster_c { label="Managers only (owner, admin)"; style=dashed; color="#B3141B"; fontcolor="#B3141B";
   m_dash [label="Open manager\ndashboard",fillcolor="#F8D7D9"]; m_course [label="Add / edit / archive\ncourse",fillcolor="#F8D7D9"];
   m_proj [label="Add / edit project,\nphases and tasks",fillcolor="#F8D7D9"]; m_inv [label="Invite a member",fillcolor="#F8D7D9"];
   m_role [label="Change role /\nmake reset link",fillcolor="#F8D7D9"]; m_ann [label="Post announcement",fillcolor="#F8D7D9"]; m_valid [label="Validate form\n(CSRF + rules)",style="filled,dashed",fillcolor="#FFF2CC"]; }
  o_rem [label="Remove a member",fillcolor="#F4C7C3"];
 }
 visitor -> u_login; visitor -> u_invite; visitor -> u_reset;
 member -> u_out; member -> u_home; member -> u_courses; member -> u_course; member -> u_study; member -> u_projects; member -> u_task; member -> u_members; member -> u_prof; member -> u_search;
 admin -> m_dash; admin -> m_course; admin -> m_proj; admin -> m_inv; admin -> m_role; admin -> m_ann;
 owner -> o_rem;
 admin -> member [arrowhead=empty,label="is a",style=dashed,constraint=false];
 owner -> admin [arrowhead=empty,label="is an",style=dashed,constraint=false];
 u_err -> u_login [style=dashed,arrowhead=open,label="<<extend>>",fontsize=8];
 m_course -> m_valid [style=dashed,arrowhead=open,label="<<include>>"];
 m_inv -> m_valid [style=dashed,arrowhead=open,label="<<include>>"];
 m_proj -> m_valid [style=dashed,arrowhead=open,label="<<include>>"];
}'''
render(uc,'01_use_case')
open(O+'01_use_case.dot','w') if False else None
print('done')

# ---------- 06 site map ----------
core='fillcolor="#C9DAF8",penwidth=2'
sm=r'''digraph SM {
 graph [rankdir=TB,fontname=Helvetica,fontsize=22,label="Campus - Site map (the 7 chosen pages in blue)",labelloc=t,pad=0.4,nodesep=0.35,ranksep=0.7,splines=polyline];
 node [shape=box,style="rounded,filled",fillcolor="#EEEEEE",fontname=Helvetica,fontsize=11,margin="0.15,0.08"];
 edge [fontname=Helvetica,fontsize=9,color="#555555"];
 login [label="Login\n/login",fillcolor="#F4C7C3"]; invite [label="Accept invite\n/invite?token=...\n(registration)",fillcolor="#F4C7C3"]; reset [label="Reset password\n/reset?token=...",fillcolor="#F4C7C3"];
 home [label="HOME / Dashboard\n/",CORE]; courses [label="COURSES\n/courses",CORE]; course [label="COURSE\n/course?id=N\n(tabs: lectures, sections,\nassignments, extra)",CORE];
 item [label="Item page\n/item?id=N\n(files, comments)"]; itemform [label="Item form (popup)\n/items/new, /items/edit"]; cform [label="Course form (popup)\n/courses/new, /courses/edit\nmanagers only",fillcolor="#F8D7D9"];
 projects [label="Projects list\n/projects",fillcolor="#C9DAF8"]; project [label="PROJECT\n/project?id=N\n(brief, phases, tasks, timeline)",CORE]; task [label="Task page\n/task?id=N"];
 members [label="MEMBERS\n/members",CORE]; profile [label="EDIT PROFILE\n/profile",CORE]; manage [label="MANAGER DASHBOARD\n/manage\nowner and admin only",fillcolor="#F8D7D9",penwidth=2,color="#B3141B"];
 ann [label="Announcements\n/announcements"]; cal [label="Calendar\n/calendar"]; search [label="Search\n/search"]; events [label="Events\n/events"];
 mpop [label="Manager popups\n/content/new, /invites/new,\n/notifications/new",fillcolor="#F8D7D9"]; err [label="403 / 404 pages",fillcolor="#FFFFFF"];
 login -> home [label="success"]; invite -> login [label="password set"]; reset -> login;
 home -> courses; home -> projects; home -> members; home -> profile; home -> ann; home -> cal; home -> search; home -> events;
 home -> manage [style=dashed,color="#B3141B",label="managers"];
 courses -> course; course -> item; course -> itemform [style=dashed]; courses -> cform [style=dashed,color="#B3141B"];
 projects -> project; project -> task; home -> project [style=dotted];
 members -> profile [label="edit profile"]; manage -> mpop [style=dashed,color="#B3141B"]; manage -> members; manage -> ann;
 home -> err [style=invis];
}'''.replace('CORE',core)
render(sm,'06_site_map')

# ---------- 04 class diagram ----------
def cls(name,stereo,attrs,methods,color):
    esc=lambda x: x.replace('|','\\|').replace('<<','\u00ab').replace('>>','\u00bb').replace('<','\\<').replace('>','\\>')
    stereo=esc(stereo); attrs=[esc(a) for a in attrs]; methods=[esc(m) for m in methods]
    a='\\l'.join(attrs)+'\\l' if attrs else ''
    m='\\l'.join(methods)+'\\l' if methods else ''
    return f' {name} [label="{{{stereo}\\n{name}|{a}|{m}}}",fillcolor="{color}"];\n'
E='#FFF2CC';C='#C9DAF8';H='#D9EAD3'
cd='digraph CD {\n graph [rankdir=TB,fontname=Helvetica,fontsize=20,label="Campus - Class diagram (logical classes: Campus is written with plain PHP functions, so each class groups related functions and table rows)",labelloc=t,pad=0.4,nodesep=0.35,ranksep=0.9,splines=polyline];\n node [shape=record,style=filled,fontname=Helvetica,fontsize=10];\n edge [fontname=Helvetica,fontsize=9,color="#444444"];\n'
cd+=cls('User','<<entity>>',['+id: int','+name: string','+email: string','-password_hash: string','+avatar: string','+bio: string','+last_seen_at: datetime'],[],E)
cd+=cls('WorkspaceMember','<<entity>>',['+workspace_id: int','+user_id: int','+role: owner | admin | member'],['+is_manager(): bool'],E)
cd+=cls('Invitation','<<entity>>',['+id: int','+email: string','+role: admin | member','-token_hash: char(64)','+expires_at: datetime','+accepted_at: datetime'],[],E)
cd+=cls('Semester','<<entity>>',['+id: int','+name: string','+is_current: bool'],[],E)
cd+=cls('Course','<<entity>>',['+id: int','+code: string','+name: string','+instructor: string','+color: string','+archived_at: datetime'],[],E)
cd+=cls('CourseItem','<<entity>>',['+id: int','+type: lecture | section | assignment | extra','+title: string','+body_md: text','+due_at: datetime','+status: string'],[],E)
cd+=cls('Project','<<entity>>',['+id: int','+name: string','+status: active | on_hold | done','+due_on: date'],[],E)
cd+=cls('Phase','<<entity>>',['+id: int','+position: int','+name: string','+status: string'],[],E)
cd+=cls('Task','<<entity>>',['+id: int','+title: string','+status: todo | done','+priority: string','+due_at: datetime'],['+is_assignee(): bool'],E)
cd+=cls('AuthController','<<controller>> auth.php',[],['+login_page()','+login_submit()','+logout_submit()','+invite_page() / invite_submit()','+reset_page() / reset_submit()'],C)
cd+=cls('DashboardController','<<controller>> dashboard.php',[],['+dashboard_page()'],C)
cd+=cls('CourseController','<<controller>> courses.php, items.php',[],['+courses_page()','+course_page()','+course_form_page()','+course_save()','+course_archive()','+item_save() / item_delete()'],C)
cd+=cls('ProjectController','<<controller>> projects.php, tasks.php',[],['+projects_page()','+project_page()','+project_save()','+task_save()','+task_status()','+phase_save()'],C)
cd+=cls('MemberController','<<controller>> members.php',[],['+members_page()','+member_invite()','+member_role()','+member_reset()','+member_remove()'],C)
cd+=cls('ProfileController','<<controller>> profile.php',[],['+profile_page()','+profile_save()','+avatar_file()'],C)
cd+=cls('ManageController','<<controller>> manage.php',[],['+manage_page()','+manage_note_add()','+notify_send()'],C)
cd+=cls('Security','<<helpers>> bootstrap.php',[],['+require_login(): user','+require_role(...roles)','+verify_csrf()','+csrf_field()','+e(value): string','+db(): PDO  (prepared statements)','+can_delete() / can_remove()','+attempt_login(email, pw)'],H)
cd+=''' User -> WorkspaceMember [arrowhead=none,taillabel="1",headlabel="0..*"];
 Invitation -> WorkspaceMember [style=dashed,arrowhead=open,label="creates"];
 Semester -> Course [arrowhead=none,taillabel="1",headlabel="0..*"];
 Semester -> Project [arrowhead=none,taillabel="1",headlabel="0..*"];
 Course -> CourseItem [arrowhead=none,taillabel="1",headlabel="0..*"];
 Project -> Phase [arrowhead=none,taillabel="1",headlabel="0..*"];
 Project -> Task [arrowhead=none,taillabel="1",headlabel="0..*"];
 Phase -> Task [arrowhead=none,taillabel="0..1",headlabel="0..*"];
 User -> Task [arrowhead=none,label="assignee",taillabel="0..1",headlabel="0..*"];
 User -> Project [arrowhead=none,label="team (project_members)",taillabel="0..*",headlabel="0..*"];
 User -> CourseItem [arrowhead=none,label="studied / assigned",taillabel="0..*",headlabel="0..*"];
 AuthController -> User [style=dashed,arrowhead=open,label="uses"]; AuthController -> Invitation [style=dashed,arrowhead=open];
 AuthController -> Security [style=dashed,arrowhead=open];
 CourseController -> Course [style=dashed,arrowhead=open,label="CRUD"]; CourseController -> CourseItem [style=dashed,arrowhead=open];
 ProjectController -> Project [style=dashed,arrowhead=open,label="CRUD"]; ProjectController -> Task [style=dashed,arrowhead=open]; ProjectController -> Phase [style=dashed,arrowhead=open];
 MemberController -> WorkspaceMember [style=dashed,arrowhead=open,label="manages"]; MemberController -> Invitation [style=dashed,arrowhead=open];
 ProfileController -> User [style=dashed,arrowhead=open,label="updates"];
 ManageController -> Task [style=dashed,arrowhead=open,label="reads"]; ManageController -> User [style=dashed,arrowhead=open];
 DashboardController -> Course [style=dashed,arrowhead=open,label="reads"]; DashboardController -> Project [style=dashed,arrowhead=open];
 CourseController -> Security [style=dashed,arrowhead=open]; ProjectController -> Security [style=dashed,arrowhead=open]; MemberController -> Security [style=dashed,arrowhead=open]; ProfileController -> Security [style=dashed,arrowhead=open]; ManageController -> Security [style=dashed,arrowhead=open]; DashboardController -> Security [style=dashed,arrowhead=open];
 { rank=same; AuthController; DashboardController; CourseController; ProjectController; MemberController; ProfileController; ManageController; }
}'''
render(cd,'04_class_diagram')
print('ok2')
