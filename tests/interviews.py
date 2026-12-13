import urllib.request as r,urllib.parse as p,http.cookiejar as c,re,sqlite3,time
base='http://127.0.0.1:8080/?'
def client(role):
 op=r.build_opener(r.ProxyHandler({}),r.HTTPCookieProcessor(c.CookieJar()))
 def req(path,act='',target=0,**fields):
  page=op.open(base+path).read().decode()
  if act:
   fields.update(act=act,target=target,token=re.search('name="token" value="([^"]+)"',page)[1])
   page=op.open(base+path,p.urlencode(fields).encode()).read().decode()
   assert 'class="wrap error"' not in page,re.findall('class="wrap error">(.*?)<',page)
  assert '</html>' in page
  return page
 req('p=stafflogin' if role=='admin' else 'p=login','login',email=role+'@example.test',password='Demo@12345')
 return req
s=client('seeker');h=client('employer');a=client('admin')
t='p=thread&id=1'
assert 'Application submitted' in s('p=job&id=1','apply',1)
assert 'Hiring pipeline' in h('p=manage')
assert 'Interview scheduled' in h(t,'stage',1,stage='Interview',starts='2099-10-10T10:10',location='Room 7',note='Job test')
assert 'Room 7' in s('p=interviews')
assert 'Confirmed' in s(t,'rsvp',1,reply='Confirmed',version=1)
assert 'Confirmed' in h('p=interviews')
assert 'Private evaluation' in h(t,'private_note',1,body='Private evaluation')
assert 'Private evaluation' not in s(t)
assert 'Access denied' in a(t)
assert 'Reschedule requested' in s(t,'rsvp',1,reply='Reschedule requested',version=2)
assert 'Awaiting reply' in h(t,'stage',1,stage='Interview',starts='2099-10-11T10:10',location='Room 8')
assert 'Room 8' in s('p=interviews')
assert 'Offer' in h(t,'stage',1,stage='Offer')
assert 'No interviews' in s('p=interviews')
print('PASS')
