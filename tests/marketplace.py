"""Run against a disposable, clean demo on port 8080 from the project directory."""
import urllib.request as r,urllib.parse as p,http.cookiejar as c,re,sqlite3,time,hashlib,hmac,json,os
base='http://127.0.0.1:8080/?'
class Session:
 def __init__(self,user='',staff=False,pw='Demo@12345'):
  self.op=r.build_opener(r.ProxyHandler({}),r.HTTPCookieProcessor(c.CookieJar()))
  if user:self('p=stafflogin' if staff else 'p=login','login',email=user+'@example.test',password=pw)
 def __call__(self,path,act='',target=0,error='',**fields):
  page=self.op.open(base+path).read().decode()
  if act:
   fields.update(act=act,target=target,token=re.search('name="token" value="([^"]+)"',page)[1])
   page=self.op.open(base+path,p.urlencode(fields).encode()).read().decode()
   problems=re.findall('class="wrap error">(.*?)<',page)
   assert (error and any(error in x for x in problems)) or (not error and not problems),(path,act,problems)
  assert '</html>' in page or path.startswith(('p=stream','p=sitemap')),path
  return page
s=Session('seeker');h=Session('employer');a=Session('admin',True);guest=Session()
db=sqlite3.connect('storage/demo.sqlite')
def scalar(sql):return db.execute(sql).fetchone()[0]
guest('p=login','login',email='admin@example.test',password='Demo@12345',error='Invalid')
guest('p=register','register',role='admin',email='x@example.test',password='Demo@12345',error='Invalid')
for area in 'People Companies Jobs Reports Reviews Content Plans Subscriptions Coupons Payments Support Broadcast Settings Staff Audit'.split():
 assert 'Access denied' not in a('p=admin&tab='+area)
a('p=admin&tab=Staff','staff',name='Editor',email='editor@example.test',rank='Content Manager',password='Demo@12345abc')
editor=Session('editor',True,'Demo@12345abc')
assert 'Access denied' in editor('p=admin&tab=Plans')
editor('p=admin&tab=Content','active',2,error='Access denied')
print('PASS staff isolation and administration')
for section,key in [('Education','qualification'),('Experience','company'),('Project','project'),('Skill','skill'),('Certification','certificate')]:
 s('p=portfolio','entry',section=section,**{key:'Portfolio '+section})
assert 'Portfolio Education' in s('p=resume')
s('p=portfolio','preferences',discover='1',chat='1',private_address='Private test address')
assert 'matching candidates' in h('p=talent','searchTalent',term='Figma')
profile=h('p=candidate&id=2')
assert 'Aarav' in profile and 'Portfolio Education' in profile and 'Private test address' not in profile
h('p=candidate&id=2','pool',2,bucket='Shortlist')
h('p=candidate&id=2','invite',2,job='1',message='Hello')
assert 'Hello' in s('p=invites')
s('p=invites','answer',1,reply='Accepted')
assert scalar('select count(*) from applications')==0
s('p=chat&id=3','chat',3,body='Thanks')
assert 'Thanks' in h('p=stream&id=2')
assert scalar('SELECT seen FROM messages')>0
s('p=chat&id=3','blockPeer',3)
h('p=manage','chat',2,body='Test',error='Contact')
s('p=chat','blockPeer',3)
s('p=job&id=1','apply',1)
assert scalar('select state from invitations')=='Applied'
s('p=job&id=1','apply',1,error='Already')
print('PASS portfolio, search, invites, messages, read receipts and blocking')
article=dict(title='Fresh careers',slug='fresh-careers',kind='Blog',content='## Advice\nGo build',seo_title='Career search 2026')
editor('p=admin&tab=Content','article',mode='Draft',**article)
assert 'Go build' not in guest('p=article&slug=fresh-careers')
assert 'Go build' in editor('p=article&slug=fresh-careers')
editor('p=admin&tab=Content','article',1,mode='Publish',**article)
assert 'Fresh careers' in guest('p=blog')
assert 'Career search 2026' in guest.op.open(base[:-1]+'blog/fresh-careers').read().decode()
assert 'fresh-careers' in guest('p=sitemap')
a('p=admin&tab=Settings','settings',hero='Recruiting now',platform_name='Hirelane',company_approval='Required',job_approval='Required',daily_applications=50,messaging='On',maintenance='Off',checkout='Off',public_pricing='On')
assert 'Recruiting now' in guest('')
s('p=support','ticket',subject='Technical question',category='Technical',priority='High',body='Help me')
a('p=admin&tab=Support&id=1','reply',1,state='Resolved',body='Issue resolved')
assert 'Issue resolved' in s('p=support&id=1')
print('PASS CMS, sitemap, settings and ticket resolution')
job=dict(title='Test opening',city='Delhi',deadline='2099-01-01',mode='Remote',kind='Full-time',details='Build',skills='PHP',exp=1,pay=10,ceiling=15,state='Open')
h('p=edit','publish',error='limit reached',**job)
rules={'rule_'+k:10 for k in 'active publish search invite resume contact seats featured messages analytics trial'.split()}
a('p=admin&tab=Plans','plan',name='Testing',monthly=500,annual=5000,visible=1,**rules)
assert 'Testing' in guest('p=pricing')
a('p=admin&tab=Coupons','coupon',code='FULL',kind='Percent',amount=100,cap=2,peruser=1,validfrom='2020-01-01',expires='2099-01-01',plan=5,minimum=0)
h('p=pricing','purchase',5,cycle='monthly',code='FULL')
assert 'Testing · Active' in h('p=billing')
h('p=edit','publish',**job)
assert scalar('SELECT state FROM jobs WHERE id=13')=='Pending'
a('p=admin&tab=Jobs','moderate',13,title='Test opening',details='Build',deadline='2099-01-01',state='Open')
assert 'Test opening' in guest('q=Test')
print('PASS limit rejection, plan activation, coupon and moderation')
if os.getenv('STRIPE_WEBHOOK_SECRET')=='test_local_only':
 db.execute("INSERT INTO payments(reference,uid,plan,cycle,amount,provider,externalid,state,created) VALUES('test',3,2,'monthly',79900,'Stripe','cs_test','Pending',?)",(int(time.time()),));db.commit()
 def webhook(amount):
  raw=json.dumps(dict(type='checkout.session.completed',data=dict(object=dict(id='cs_test',payment_status='paid',amount_total=amount,currency='inr',client_reference_id='test')))).encode()
  ts=str(int(time.time()));sig=hmac.new(b'test_local_only',ts.encode()+b'.'+raw,hashlib.sha256).hexdigest()
  req=r.Request(base+'p=webhook&provider=Stripe',raw,{'Stripe-Signature':f't={ts},v1={sig}','Content-Type':'application/json'})
  return guest.op.open(req).read()
 try:webhook(1);assert False
 except r.HTTPError as exc:assert exc.code==400
 webhook(79900);webhook(79900)
 assert scalar("SELECT count(*) FROM payments WHERE state='Paid'")==1 and scalar("SELECT plan FROM subscriptions WHERE uid=3")==2
 print('PASS synthetic Stripe event, amount check and idempotency')
a('p=admin&tab=Subscriptions','subscription',3,plan=5,state='Active')
h('p=team','member',email='orbit@example.test',teamrole='Reviewer')
h('p=team','bulk',task='Assign',member=4,**{'apps[]':'1'})
reviewer=Session('orbit')
assert 'Aarav' in reviewer('p=team')
reviewer('p=team','reviewAssigned',1,task='Shortlisted',error='Access denied')
reviewer('p=team','reviewAssigned',1,task='Feedback only',note='Strong portfolio')
assert 'Strong portfolio' in h('p=thread&id=1')
assert 'Strong portfolio' not in s('p=thread&id=1')
h('p=team','removeMember',4)
assert 'Aarav' not in reviewer('p=team')
print('PASS reviewer assignment, private feedback and revocation')
# Test time-based one-time password enrollment and reauthentication
import base64,struct
security=a('p=security')
secret=base64.b32decode(re.search('<code>([A-Z2-7]+)</code>',security)[1])
def otp():
 mac=hmac.new(secret,struct.pack('>Q',int(time.time())//30),hashlib.sha1).digest()
 offset=mac[-1]&15
 return '%06d'%((struct.unpack('>I',mac[offset:offset+4])[0]&2147483647)%1000000)
a('p=security','mfa',current='Demo@12345',otp=otp())
visitor=Session()
visitor('p=stafflogin','login',email='admin@example.test',password='Demo@12345',error='Invalid')
assert 'Overview' in visitor('p=stafflogin','login',email='admin@example.test',password='Demo@12345',otp=otp())
print('PASS MFA enrollment, rejection and sign-in')
