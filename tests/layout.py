from playwright.sync_api import sync_playwright
import os
url='http://127.0.0.1:8080/?'
with sync_playwright() as w:
 b=w.chromium.launch(executable_path=os.getenv('BROWSER') or None,args=['--no-sandbox'])
 for role,paths in [('guest',['','p=pricing','p=stafflogin']),('seeker',['p=hub','p=portfolio','p=profile','p=chat&id=3']),('employer',['p=manage','p=talent','p=edit','p=billing']),('admin',['p=admin','p=admin&tab=Content','p=admin&tab=Subscriptions','p=admin&tab=Plans'])]:
  p=b.new_page()
  if role!='guest':
   p.goto(url+('p=stafflogin' if role=='admin' else 'p=login'))
   p.fill('[name=email]',role+'@example.test');p.fill('[name=password]','Demo@12345');p.locator('form button.primary').first.click()
  for path in paths:
   p.goto(url+path)
   for width in (1360,820,390):
    p.set_viewport_size(dict(width=width,height=900));p.reload()
    p.evaluate("document.fonts.ready")
    delta=p.evaluate("document.documentElement.scrollWidth-innerWidth")
    if delta>1:print('overflow',role,path,width,delta)
    if os.getenv('SHOTS') and path==paths[0] and width!=820:p.screenshot(path=f'/tmp/{role}{width}.png')
