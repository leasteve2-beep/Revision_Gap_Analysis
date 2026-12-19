import sqlite3, json
db = sqlite3.connect(':memory:')
db.executescript('''
create table user(id integer primary key, deleted int);
create table question(id integer primary key, name text, qtype text);
create table question_bank_entries(id integer primary key, idnumber text);
create table question_versions(id integer primary key, questionid int, questionbankentryid int);
create table quiz_attempts(id integer primary key, quiz int, userid int, uniqueid int, state text, preview int, timestart int, timefinish int);
create table question_attempts(id integer primary key, questionusageid int, questionid int, slot int);
create table question_attempt_steps(id integer primary key, questionattemptid int, sequencenumber int, state text);
insert into user values (7,0),(8,0),(9,0),(10,0);
''')
for qid in range(1, 12):
    entry = 9 if qid == 11 else qid
    qtype = 'multichoice' if entry <= 7 else 'shortanswer'
    db.execute('insert into question values(?,?,?)', (qid, 'Question %d%s' % (entry, ' v2' if qid == 11 else ''), qtype))
    if qid != 11: db.execute('insert into question_bank_entries values(?,?)', (qid, '1BSO_1_1.1.%d_Q%03d' % (qid, qid)))
    db.execute('insert into question_versions values(?,?,?)', (qid, qid, entry))
n=[0,0]
def attempt(aid, user, ts, tf, blanks, swap=None, state='finished', preview=0, quiz=1):
    db.execute('insert into quiz_attempts values(?,?,?,?,?,?,?,?)', (aid, quiz, user, aid*10, state, preview, ts, tf))
    for slot in range(1, 11):
        qid = 11 if (swap == slot) else slot
        st = 'gaveup' if slot in blanks else ('gradedright' if slot % 2 else 'gradedwrong')
        n[0]+=1; db.execute('insert into question_attempts values(?,?,?,?)', (n[0], aid*10, qid, slot))
        n[1]+=1; db.execute('insert into question_attempt_steps values(?,?,?,?)', (n[1], n[0], 0, 'todo'))
        n[1]+=1; db.execute('insert into question_attempt_steps values(?,?,?,?)', (n[1], n[0], 1, st))
    n[0]+=1; db.execute('insert into question_attempts values(?,?,?,?)', (n[0], aid*10, 1, 11))   # a description item
    n[1]+=1; db.execute('insert into question_attempt_steps values(?,?,?,?)', (n[1], n[0], 0, 'complete'))
attempt(1, 7, 1000, 1060, {9, 10})
attempt(2, 7, 2000, 2150, {8, 10}, swap=9)
attempt(3, 7, 3000, 3300, set())
attempt(4, 8, 1000, 1040, {2, 9})
attempt(5, 9, 1000, 1300, set())
attempt(6, 10, 1000, 1010, set(range(1, 11)))
attempt(7, 7, 4000, 4001, {1}, state='inprogress')
attempt(8, 7, 5000, 5001, {1}, preview=1)
out = {}
for name in ['positions', 'attempts', 'questions']:
    sql = open(name + '.sql').read().replace(':gapsquiz', '1').replace(':gapsfinished', "'finished'")
    cur = db.execute(sql); cols = [c[0] for c in cur.description]
    out[name] = [dict(zip(cols, r)) for r in cur.fetchall()]
json.dump(out, open('rows.json', 'w'))
pos = out['positions']
assert all(r['userid'] != 10 for r in pos), 'excluded user leaked'
assert all(r['slot'] <= 10 for r in pos), 'description item leaked into positions'
assert sum(r['numtotal'] for r in pos) == 50 and sum(r['numblank'] for r in pos) == 6
assert sorted(a['id'] for a in out['attempts']) == [1,2,3,4,5] and all(a['numtotal'] == 10 for a in out['attempts'])
q = {r['questionid']: r for r in out['questions']}
assert q[9]['numtotal'] == 4 and q[11]['numtotal'] == 1 and q[11]['entryid'] == 9
assert q[10]['numblank'] == 2 and q[9]['numblank'] == 2 and q[1]['numtotal'] == 5, q[1]
print('SKIPPED SQL OK', len(pos), 'position rows')
