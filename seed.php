<?php
$db->beginTransaction();
$brands=['Pixelcraft','Orbit Labs','Layers','Mintflow','Quanta','Northstar'];
$hash=password_hash('Demo@12345',PASSWORD_DEFAULT);
foreach(['admin','seeker','employer','orbit','layers','mint','quanta','north'] as $i=>$login){
 run('INSERT INTO users(role,email,pass,name,company,verified,created,headline,skills,bio) VALUES(?,?,?,?,?,?,?,?,?,?)',
 $i<2?$login:'employer',$login.'@example.test',$hash,['Admin','Aarav Singh','Riya Shah','Neha Roy','Dev Das','Isha Nair','Aman Rai','Mira Jain'][$i],$brands[$i-2]??'',1,time(),$i===1?'Product Designer':'Hiring team',$i===1?'Figma, Prototyping, UX Research':'',$i>1?['We build collaborative design software for creative teams.','Developer tools for distributed engineering teams.','We make connected workspaces for modern businesses.','Simplifying payments for small businesses across India.','Data infrastructure for commerce and retail.','Learning products for students and educators.'][$i-2]:'');
}
$data=[
[3,'Senior Product Designer','Bengaluru','Hybrid',3,18,28,'Figma, UX Research, Prototyping, Design Systems','Own the onboarding experience for our collaborative design platform. Interview customers, map user journeys and test prototypes with engineering partners.'],
[4,'Frontend Developer','Remote','Remote',2,12,20,'React, TypeScript, JavaScript, CSS','Build an accessible developer dashboard and improve page speed. Ship reusable React components with automated browser tests.'],
[5,'Product Manager','Mumbai','On-site',4,22,35,'Product Strategy, Analytics, Roadmapping','Lead our collaboration product from discovery to launch. Define success metrics and prioritise enterprise feedback.'],
[6,'Backend Engineer','Hyderabad','Hybrid',2,15,24,'PHP, MySQL, Laravel, Redis','Build payment APIs and maintain reconciliation workers. Improve database queries and integration tests.'],
[7,'Data Analyst','Pune','On-site',1,8,14,'SQL, Python, Power BI','Turn retail datasets into clear insights and dashboards for our partners.'],
[8,'UX Design Intern','Delhi','Remote',0,3,5,'Figma, Wireframing, User Testing','Work with a mentor to prototype learning tools and conduct usability tests.'],
[3,'Full Stack Developer','Bengaluru','Hybrid',2,12,22,'PHP, JavaScript, MySQL','Develop team workspaces and role-based permissions across the product.'],
[4,'DevOps Engineer','Chennai','Remote',3,18,30,'AWS, Docker, Terraform','Automate deployments and monitor our cloud infrastructure.'],
[5,'Content Designer','Mumbai','Hybrid',1,7,12,'UX Writing, Figma, Content Strategy','Create our in-product voice guide and rewrite complex onboarding flows.'],
[6,'Customer Success Associate','Delhi','On-site',0,4,7,'CRM, Communication, Excel','Guide merchants through onboarding and resolve account questions.'],
[7,'Machine Learning Engineer','Pune','Hybrid',5,28,45,'Python, SQL, MLOps','Deploy demand forecasts and monitor model drift.'],
[8,'QA Engineer','Noida','Remote',1,6,11,'Playwright, API Testing, SQL','Develop test plans for our student and teacher applications.']];
foreach($data as $i=>$d)run('INSERT INTO jobs(owner,title,city,mode,exp,pay,ceiling,skills,details,kind,state,deadline,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',...array_merge($d,[$i===5?'Internship':($i===8?'Contract':'Full-time'),'Open',date('Y-m-d',strtotime('+45 days')),time()-[720,2400,7200,12000,20000,28000,50000,90000,130000,200000,260000,350000][$i]]));
$db->commit();
run("INSERT INTO preferences(uid,discover,chat,sharecv,attributes) VALUES(2,1,1,1,'{}')");
run("UPDATE users SET city='Bengaluru',website='https://example.test',phone='Demo office' WHERE role='employer'");
foreach(rows("SELECT id FROM users WHERE role='employer'") as $co)run("INSERT INTO companies(uid,decision,attributes) VALUES(?,'Approved',?)",$co['id'],json_encode(['Industry'=>'Technology','Team size'=>'51–200']));
require __DIR__.'/migrate.php';
