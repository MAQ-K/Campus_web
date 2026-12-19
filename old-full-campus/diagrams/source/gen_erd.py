import json, subprocess
S=json.load(open('/home/claude/build/schema.json'));T=S['tables']
GROUP={'Accounts & access':['users','workspaces','workspace_members','invitations','password_resets','remember_tokens','login_attempts'],
'Courses':['semesters','courses','course_items','item_assignees','item_progress'],
'Projects':['projects','project_members','phases','tasks','checklist_items','project_requirements'],
'Communication & files':['announcements','announcement_reads','comments','events','attachments'],
'Manager & logs':['activity_log','manager_notes','telegram_sent']}
COL={'Accounts & access':'#F4C7C3','Courses':'#C9DAF8','Projects':'#D9EAD3','Communication & files':'#FFF2CC','Manager & logs':'#E6E6E6'}
HIDE={'created_at','updated_at'}
def node(name,cols_filter=None,color='#ddd',hide_meta=True):
    t=T[name];pk=set(t['pk']);fk={c for c,_,_ in t['fks']}
    rows=''
    for c,ty in t['cols']:
        if cols_filter is not None and c not in cols_filter: continue
        if cols_filter is None and hide_meta and (c in HIDE): continue
        tag='PK' if c in pk else ('FK' if c in fk else '')
        if c in pk and c in fk: tag='PK,FK'
        b1,b2=('<B>','</B>') if c in pk else ('','')
        rows+=f'<TR><TD ALIGN="LEFT" WIDTH="34">{('<FONT POINT-SIZE="8" COLOR="#7a1f1f">'+tag+'</FONT>') if tag else ' '}</TD><TD ALIGN="LEFT">{b1}{c}{b2}</TD><TD ALIGN="LEFT"><FONT POINT-SIZE="8" COLOR="#555555">{ty}</FONT></TD></TR>'
    return f'{name} [label=<<TABLE BORDER="1" CELLBORDER="0" CELLSPACING="0" CELLPADDING="2"><TR><TD COLSPAN="3" BGCOLOR="{color}"><B>{name}</B></TD></TR>{rows}</TABLE>>];\n'
def color_of(n):
    for g,l in GROUP.items():
        if n in l: return COL[g]
def build(names,out,title,extra='',ws_edges=(),filt=None,skip_targets=('workspaces',),skip_creator=True,rankdir='LR',cluster=True,note=''):
    d=f'digraph G {{\n graph [rankdir={rankdir},fontname=Helvetica,labelloc=t,fontsize=22,label="{title}",pad=0.4,nodesep=0.3,ranksep=0.8,splines=polyline,compound=true];\n node [shape=plain,fontname=Helvetica,fontsize=10];\n edge [fontname=Helvetica,fontsize=8,color="#444444",dir=both,arrowtail=tee,arrowhead=crow];\n'
    if cluster:
        for g,l in GROUP.items():
            ls=[n for n in l if n in names]
            if not ls: continue
            d+=f' subgraph "cluster_{g}" {{ label="{g}";fontsize=14;style="rounded,dashed";color="#999999";\n'
            for n in ls: d+='  '+node(n,(filt or {}).get(n),color_of(n))
            d+=' }\n'
    else:
        for n in names: d+=' '+node(n,(filt or {}).get(n),color_of(n))
    for n in names:
        for c,rt,rc in T[n]['fks']:
            if rt not in names or (rt in skip_targets and n not in ws_edges): continue
            if skip_creator and rt=='users' and c in('created_by','invited_by'): continue
            if filt and n in filt and c not in filt[n]: continue
            nullable='NULL' in ''  # placeholder
            d+=f' {rt} -> {n};\n'
    d+=extra
    if note: d+=f' note [shape=note,fontsize=10,label="{note}",style=filled,fillcolor="#FFFBE6"];\n'
    d+='}\n'
    open(out+'.dot','w').write(d)
    subprocess.run(['dot','-Tpdf',out+'.dot','-o',out+'.pdf'],check=True)
    subprocess.run(['dot','-Tpng','-Gdpi=70',out+'.dot','-o',out+'.png'],check=True)
O='/mnt/user-data/outputs/campus-web/diagrams/'
EXTRA='''
 attachments -> course_items [style=dashed,arrowhead=none,arrowtail=crow,label="attachable_type=course_item",fontsize=8];
 attachments -> projects [style=dashed,arrowhead=none,arrowtail=crow,label="attachable_type=project",fontsize=8];
 comments -> course_items [style=dashed,arrowhead=none,arrowtail=crow,label="commentable_type",fontsize=8];
 comments -> tasks [style=dashed,arrowhead=none,arrowtail=crow,fontsize=8];
 comments -> announcements [style=dashed,arrowhead=none,arrowtail=crow,fontsize=8];
 { rank=same; login_attempts; telegram_sent; manager_notes; activity_log; }
 users -> login_attempts [style=invis]; users -> telegram_sent [style=invis];
 users -> manager_notes [style=invis];
 tasks -> activity_log [style=invis];
'''
# Final ERD: all 26 tables
build(list(T.keys()),O+'05_final_erd','Campus - Final ERD (26 tables, taken from database/migrations 001-014)',rankdir='TB',cluster=False,ws_edges=('workspace_members','invitations'),
 extra=EXTRA,
 note='Every content table also has workspace_id -> workspaces.id and created_by -> users.id.\\lThese edges are not drawn so the diagram stays readable.\\lattachments and comments are polymorphic: (attachable_type, attachable_id) / (commentable_type, commentable_id)\\lpoint to course_items, projects, tasks or announcements. Crow foot = many, bar = one.\\l')
print('ok')
