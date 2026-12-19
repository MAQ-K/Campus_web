import re, glob, sys, subprocess
SRC='/mnt/user-data/uploads/campus/database/migrations/'
tables={}  # name -> {cols:[(name,type)], pk:[], fks:[(col,reftable,refcol)]}
order=[]
for f in sorted(glob.glob(SRC+'*.sql')):
    sql=re.sub(r'--[^\n]*','',open(f).read())
    for m in re.finditer(r'CREATE TABLE (\w+) \((.*?)\)\s*ENGINE',sql,re.S):
        name,body=m.group(1),m.group(2)
        t={'cols':[],'pk':[],'fks':[],'uniq':[]}
        # split on commas not inside parens
        parts=[];d=0;cur=''
        for ch in body:
            if ch=='(':d+=1
            if ch==')':d-=1
            if ch==',' and d==0: parts.append(cur.strip());cur=''
            else: cur+=ch
        parts.append(cur.strip())
        for p in parts:
            if not p: continue
            if p.startswith('PRIMARY KEY'):
                t['pk']=re.findall(r'\w+',re.search(r'\((.*?)\)',p).group(1))
            elif p.startswith('FOREIGN KEY'):
                c,rt,rc=re.search(r'\((\w+)\) REFERENCES (\w+)\((\w+)\)',p).groups()
                t['fks'].append((c,rt,rc))
            elif p.startswith('INDEX') or p.startswith('UNIQUE'): pass
            else:
                n,ty=p.split()[:2]
                ty=re.sub(r'\s+',' ',ty)
                if 'PRIMARY KEY' in p: t['pk']=[n]
                if ' UNIQUE' in p: t['uniq'].append(n)
                e=re.search(r'ENUM\((.*?)\)',p)
                if e: ty='ENUM('+e.group(1).replace("'",'').replace(' ','')+')'
                t['cols'].append([n,ty])
        tables[name]=t;order.append(name)
# ALTER patches (read from migrations 004,009,011,012,014)
def addcol(tb,col,ty,after=None):
    cols=tables[tb]['cols']
    if after:
        i=[c[0] for c in cols].index(after)+1
        cols.insert(i,[col,ty])
    else: cols.append([col,ty])
addcol('users','bio','VARCHAR(300)',after='avatar')
addcol('users','last_seen_at','DATETIME',after='bio')
addcol('attachments','folder','VARCHAR(60)',after='kind')
addcol('attachments','body','MEDIUMTEXT',after='url')
for c in tables['attachments']['cols']:
    if c[0]=='kind': c[1]='ENUM(file,link,note)'
for c in tables['tasks']['cols']:
    if c[0]=='status': c[1]='ENUM(todo,done)'
import json
json.dump({'tables':tables,'order':order},open('/home/claude/build/schema.json','w'),indent=1)
print(len(tables),'tables:',', '.join(order))
