from playwright.sync_api import sync_playwright
import os,base64
url='http://127.0.0.1:8080/?'
png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRuoAAAAASUVORK5CYII=')
def goto(p,path):p.goto(url+path)
def fill(p,**kw):
 for k,v in kw.items():p.locator('[name="'+k+'"]').first.fill(v)
def submit(p,label):
 p.get_by_role('button',name=label,exact=True).first.click()
 assert not p.locator('.error').count(),p.locator('.error').inner_text()
def upload(p,k):
 p.locator('[name='+k+']').set_input_files({'name':'photo.png','mimeType':'image/png','buffer':png})
with sync_playwright() as w:
 b=w.chromium.launch(executable_path=os.getenv('BROWSER') or None,args=['--no-sandbox'])
 p=b.new_page();a=b.new_page();s=b.new_page()
 for x in [p,a,s]:x.set_default_timeout(6500)
 goto(p,'p=register&r=employer');fill(p,name='Test Employer',email='new@example.test',company='Hiring Studio',password='Demo@12345');submit(p,'Create account')
 goto(p,'p=profile');fill(p,bio='New organization',city='Noida',website='https://example.test');submit(p,'Save profile')
 goto(p,'p=companyedit');fill(p,industry='Media',team_size='10');upload(p,'logo');upload(p,'cover');submit(p,'Submit for verification')
 goto(a,'p=stafflogin');fill(a,email='admin@example.test',password='Demo@12345');submit(a,'Sign in securely')
 goto(a,'p=admin&tab=Companies&id=9');a.select_option('[name=decision]','Approved');submit(a,'Save decision')
 goto(p,'p=edit');fill(p,title='Studio role',city='Noida',skills='Editing',details='Work with video');submit(p,'Save listing')
 goto(s,'p=register');fill(s,name='Test Seeker',email='newseeker@example.test',password='Demo@12345');submit(s,'Create account')
 goto(s,'p=profile');fill(s,skills='Editing');submit(s,'Save profile')
 goto(s,'q=Studio+role');s.locator('.job h3 a').first.click();submit(s,'Submit application')
 goto(p,'p=apps');assert 'Test Seeker' in p.inner_text('body')
 goto(a,'p=admin&tab=Content')
 a.get_by_text('Category, author & search settings').click()
 fill(a,title='Portfolio guide',slug='portfolio-guide',content='## Hiring\nBuild a portfolio',seo_title='Guide for your work')
 upload(a,'image');submit(a,'Publish now')
 s.goto(url[:-1]+'blog/portfolio-guide');assert s.title()=='Guide for your work'
 assert s.locator('img.cover').evaluate('img=>img.naturalWidth')==1
 print('PASS new employer, logo, cover, approval, listing, new seeker, application, article and featured image')
