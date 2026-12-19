# Run only against a fresh disposable local demo, like marketplace.py.
import urllib.request as r, urllib.parse as p, http.cookiejar as c
import re, sqlite3, json, time, subprocess, os, pathlib

base='http://127.0.0.1:8080/?'
class User:
 def __init__(self,user):
  self.op=r.build_opener(r.ProxyHandler({}),r.HTTPCookieProcessor(c.CookieJar()))
  self.post('stafflogin' if user=='admin' else 'login','login',email=user+'@example.test',password='Demo@12345')
 def get(self,path):
  return self.op.open(base+'p='+path).read()
 def post(self,path,act,target=0,**data):
  token=re.search('name="token" value="([^"]+)"',self.get(path).decode())[1]
  res=self.op.open(base+'p='+path,p.urlencode(dict(data,token=token,act=act,target=target)).encode()).read()
  assert b'class="wrap error"' not in res,(act,re.findall(b'class="wrap error">(.*?)<',res))
  return res

s=User('seeker')
h=User('employer')
a=User('admin')
db=sqlite3.connect('storage/demo.sqlite')
cv='a'*48+'.pdf'
content=b'%PDF-1.4 synthetic fixture'
pathlib.Path('storage',cv).write_bytes(content)
db.execute('UPDATE users SET cv=? WHERE id=2',(cv,))
db.execute('INSERT INTO jobinfo(job,attributes) VALUES(1,?)',(json.dumps({'Screening questions':'Portfolio example?'}),))
db.commit()
s.post('job&id=1','referral',1)
assert b'Your referral link' in s.get('job&id=1')
s.post('job&id=1','apply',1,answer0='Design project')
assert b'Design project' in h.get('thread&id=1')
s.post('chat&id=3','chat',3,share=1)
paths=['cv&id=1','resumeFile&id=2','asset&area=message&id=1']
def locked():
 for path in paths:assert content!=h.get(path),path
 assert b'seeker@example.test' not in h.get('thread&id=1')
locked()
a.post('admin&tab=Coupons','coupon',code='NOFEE',kind='Percent',amount=100,cap=2,peruser=1,validfrom='2020-01-01',expires='2099-01-01',plan=2,minimum=0)
h.post('pricing','purchase',2,cycle='monthly',code='NOFEE')
locked()
assert s.get('cv&id=1')==content
admin='admin&tab=Subscriptions'
a.post(admin,'subscription',3,plan=2,state='Active',expires='2099-01-01')
locked()
a.post(admin,'manualPayment',3,plan=2,cycle='monthly',reference='DEMO-ONLY',received=1)
locked()
for act,target in [('unlockMessage',1),('unlockProfile',2),('unlockApplication',1)]:
 assert h.post('thread&id=1',act,target)==content
for path in paths:assert h.get(path)==content
assert db.execute("SELECT count(*) FROM usage_log WHERE feature='resume'").fetchone()[0]==1
assert b'seeker@example.test' in h.get('thread&id=1')
for stage in ['Assessment','Offer']:
 h.post('thread&id=1','stage',1,stage=stage)
 h.post('thread&id=1','hiringTask',1,kind=stage,prompt='Test '+stage)
 assert ('Test '+stage).encode() in s.get('thread&id=1')
 s.post('thread&id=1','taskResponse',1,kind=stage,response='Interested')
 assert b'Interested' in h.get('thread&id=1')
db.execute('UPDATE cv_terms SET ends=1')
db.commit()
locked()
assert b'JobPosting' in s.get('job&id=1') and b'/jobs/1<' in s.get('sitemap')
s.post('jobs','alert',keyword='Test',filters=json.dumps({'mode':['Remote'],'exp':['Fresher'],'verified':1,'education':'BSc'}))
for mode in ['Remote','Hybrid']:
 h.post('edit','publish',title='Test '+mode,city='Delhi',mode=mode,exp=0,kind='Internship',pay=5.25,ceiling=6.5,skills='PHP',details='Sample',state='Open',deadline='2099-01-01',publish_at='2098-01-01T10:00',education='BSc')
db.execute("UPDATE jobinfo SET attributes=replace(attributes,'2098','2020') WHERE job>12")
db.commit()
for _ in range(2):
 subprocess.run([os.environ.get('PHP_BIN','php'),'cron.php'],env=dict(os.environ,HIRE_DSN='sqlite:storage/demo.sqlite'),check=True)
assert db.execute("SELECT link FROM notices WHERE message LIKE 'New opening%'").fetchall()==[('p=job&id=13',)]
assert '5.25–6.5 LPA' in s.get('job&id=13').decode()
s.post('security','timezone',zone='Europe/Paris')
assert 'profile' in json.loads(s.get('export&personal=1'))
s.post('security','erasure',confirm=1)
assert db.execute("SELECT COUNT(*) FROM tickets WHERE category='Privacy'").fetchone()[0]==1
print('PASS CV access across three routes, expiry, repeated unlocks, screening, SEO and scheduled alerts')
