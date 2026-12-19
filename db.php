<?php
date_default_timezone_set('Asia/Kolkata');
$demo=PHP_SAPI==='cli-server' && in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1']) && getenv('HIRE_DEMO')==='1';
$dsn=$hosting['dsn']??(getenv('HIRE_DSN') ?: 'sqlite:'.__DIR__.'/storage/'.($demo?'demo':'portal').'.sqlite');
$db=new PDO($dsn,$hosting['user']??(getenv('HIRE_USER')?:null),$hosting['password']??(getenv('HIRE_PASSWORD')?:null),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
unset($hosting);
$sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
function run($sql,...$args){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function rows($sql,...$args){return run($sql,...$args)->fetchAll();}
function one($sql,...$args){return run($sql,...$args)->fetch()?:[];}
function val($sql,...$args){return run($sql,...$args)->fetchColumn();}
function insertId(){global $db;return (int)$db->lastInsertId();}
function install(){
 global $sqlite;
 $schema=file_get_contents(__DIR__.'/schema.sql');
 if(!$sqlite)$schema=str_replace('AUTOINCREMENT','AUTO_INCREMENT',$schema);
 foreach(explode(';',$schema) as $s)if(trim($s))run($s);
 if(!one('SELECT * FROM revisions WHERE id=1'))run('INSERT INTO revisions VALUES(1,1)');
 require __DIR__.'/migrate.php';
 upgradeMarketplace();
}
if($sqlite){run('PRAGMA busy_timeout=5000');run('PRAGMA foreign_keys=ON');}
// Existing hosted installs receive additive tables without rerunning setup.
function upgradeMarketplace(){
 if(val('SELECT 1 FROM upgrades WHERE version=4'))return;
 run('CREATE TABLE IF NOT EXISTS hiring_tasks (app INTEGER, kind VARCHAR(20), prompt TEXT, response TEXT, created BIGINT, PRIMARY KEY(app,kind))');
 run('CREATE TABLE IF NOT EXISTS referrals (code VARCHAR(32) PRIMARY KEY, uid INTEGER, job INTEGER, UNIQUE(uid,job))');
 run('CREATE TABLE IF NOT EXISTS referred_apps (app INTEGER PRIMARY KEY, code VARCHAR(32))');
 run('CREATE TABLE IF NOT EXISTS timezones (uid INTEGER PRIMARY KEY, zone VARCHAR(80))');
 run('CREATE TABLE IF NOT EXISTS job_pay (job INTEGER PRIMARY KEY,low_inr BIGINT,high_inr BIGINT,unit VARCHAR(24))');
 run('CREATE TABLE IF NOT EXISTS cv_terms (uid INTEGER PRIMARY KEY,payment INTEGER NOT NULL,ends BIGINT NOT NULL)');
 run('CREATE TABLE IF NOT EXISTS cv_unlocks (employer INTEGER, student INTEGER, period VARCHAR(7), created BIGINT, PRIMARY KEY(employer,student,period))');
 run('CREATE TABLE IF NOT EXISTS saved_searches (id INTEGER PRIMARY KEY '.($GLOBALS['sqlite']?'AUTOINCREMENT':'AUTO_INCREMENT').', uid INTEGER, filters TEXT)');
 run('CREATE TABLE IF NOT EXISTS follows (uid INTEGER, company INTEGER, PRIMARY KEY(uid,company))');
 run('CREATE TABLE IF NOT EXISTS screening_answers (app INTEGER PRIMARY KEY, answers TEXT)');
 $insert=$GLOBALS['sqlite']?'INSERT OR IGNORE':'INSERT IGNORE';
 run("$insert INTO cv_terms(uid,payment,ends) SELECT s.uid,MAX(p.id),s.expires FROM subscriptions s
 JOIN payments p ON p.uid=s.uid AND p.plan=s.plan AND p.state='Paid' AND p.amount>0 AND p.paid BETWEEN s.created-5 AND s.created
 WHERE s.state='Active' AND s.expires>? GROUP BY s.uid,s.expires",time());
 run("$insert INTO upgrades(version) VALUES(4)");
}
if($demo){
 if(!$sqlite || getenv('HIRE_DSN'))exit('Use default SQLite for demo.');
 if(!val("SELECT count(*) FROM sqlite_master WHERE name='assignments'"))install();
 if(!val('SELECT count(*) FROM users'))require __DIR__.'/seed.php';
}
function seedLiveContent(){
 global $db,$sqlite;
 try{
  if(!val("SELECT count(*) FROM ".($sqlite?"sqlite_master WHERE type='table' AND name='upgrades'":"information_schema.tables WHERE table_schema=DATABASE() AND table_name='upgrades'")))return;
  if(val('SELECT 1 FROM upgrades WHERE version=5'))return;
  $insert=$sqlite?'INSERT OR IGNORE':'INSERT IGNORE';
  $now=time();
  $hash=password_hash('Demo@12345',PASSWORD_DEFAULT);
  $db->beginTransaction();
  $accounts=[
   ['admin','admin@example.test','Admin','','Admin',''],
   ['seeker','seeker@example.test','Aarav Singh','','Product Designer','Figma, Prototyping, UX Research'],
   ['employer','employer@example.test','Riya Shah','Pixelcraft','Hiring team',''],
   ['employer','orbit@example.test','Neha Roy','Orbit Labs','Hiring team',''],
   ['employer','layers@example.test','Dev Das','Layers','Hiring team',''],
   ['employer','mint@example.test','Isha Nair','Mintflow','Hiring team',''],
   ['employer','quanta@example.test','Aman Rai','Quanta','Hiring team',''],
   ['employer','north@example.test','Mira Jain','Northstar','Hiring team',''],
  ];
  $bios=[
   'Pixelcraft'=>'We build collaborative design software for creative teams.',
   'Orbit Labs'=>'Developer tools for distributed engineering teams.',
   'Layers'=>'We make connected workspaces for modern businesses.',
   'Mintflow'=>'Simplifying payments for small businesses across India.',
   'Quanta'=>'Data infrastructure for commerce and retail.',
   'Northstar'=>'Learning products for students and educators.',
  ];
  $ownerIds=[];
  foreach($accounts as [$r,$em,$nm,$co,$hl,$sk]){
   run("$insert INTO users(role,email,pass,name,company,verified,city,website,phone,created,headline,skills,bio) VALUES(?,?,?,?,?,1,?,?,?,?,?,?,?)",
    $r,$em,$hash,$nm,$co,$co?'Bengaluru':'',$co?'https://example.test':'',$co?'Demo office':'',$now,$hl,$sk,$bios[$co]??'');
   $uid=(int)val('SELECT id FROM users WHERE email=?',$em);
   if($r==='admin')run("$insert INTO staff(uid,rankname) VALUES(?,'Super Admin')",$uid);
   if($r==='seeker')run("$insert INTO preferences(uid,discover,chat,sharecv,attributes) VALUES(?,1,1,1,'{}')",$uid);
   if($r==='employer'){
    $ownerIds[$co]=$uid;
    run("$insert INTO companies(uid,decision,attributes) VALUES(?,'Approved',?)",$uid,json_encode(['Industry'=>'Technology','Team size'=>'51–200']));
   }
  }
  $deadline=date('Y-m-d',strtotime('+60 days'));
  $jobs=[
   ['Pixelcraft','Design Systems Engineer','Bengaluru','Hybrid','Full-time',3,18,28,'Design Systems, Figma, CSS, TypeScript','Own token architecture, accessible UI primitives, and component documentation for our design workspace.'],
   ['Orbit Labs','Staff Platform Engineer','Remote','Remote','Full-time',6,32,48,'Go, Kubernetes, PostgreSQL, Terraform','Architect multi-region developer environments, observability pipelines, and zero-downtime deployment workflows.'],
   ['Layers','Growth Product Manager','Mumbai','Hybrid','Full-time',4,24,36,'Product Strategy, A/B Testing, SQL, Analytics','Drive self-serve activation, workspace onboarding funnels, and enterprise expansion experiments.'],
   ['Mintflow','Security Operations Analyst','Hyderabad','On-site','Full-time',2,14,22,'SIEM, Incident Response, Cloud Security, Python','Monitor merchant payment infrastructure, automate threat detection rules, and lead vulnerability triage.'],
   ['Quanta','Analytics Engineer','Pune','Hybrid','Full-time',2,15,24,'dbt, SQL, Snowflake, Python','Build clean retail data marts, automate data quality tests, and partner with BI teams on executive metrics.'],
   ['Northstar','Curriculum Product Designer','Delhi','Remote','Contract',2,10,16,'UX Design, Figma, EdTech, Prototyping','Design interactive lesson builders and assessment workflows for teachers and high school learners.'],
   ['Pixelcraft','Mobile UI Developer','Bengaluru','On-site','Full-time',2,14,22,'React Native, TypeScript, Animations, REST APIs','Craft fluid mobile collaboration features, offline sync, and gesture-driven canvas interactions.'],
   ['Orbit Labs','Developer Advocate','Remote','Remote','Full-time',3,20,30,'Technical Writing, TypeScript, APIs, Public Speaking','Create sample apps, run live workshops, and gather community feedback for our SDKs and CLI tools.'],
   ['Layers','Technical Writer','Mumbai','Remote','Part-time',1,6,10,'Documentation, Markdown, APIs, UX Writing','Author clear API guides, release notes, and workspace admin playbooks for global customers.'],
   ['Mintflow','Fintech Backend Intern','Hyderabad','Hybrid','Internship',0,4,6,'PHP, SQL, REST APIs, Git','Shadow senior engineers building ledger reconciliation jobs and automated integration test suites.'],
  ];
  foreach($jobs as $idx=>[$co,$title,$city,$mode,$kind,$exp,$pay,$ceiling,$skills,$details]){
   $oid=$ownerIds[$co]??0;
   if(!$oid||val('SELECT 1 FROM jobs WHERE owner=? AND title=?',$oid,$title))continue;
   run('INSERT INTO jobs(owner,title,city,mode,kind,exp,pay,ceiling,skills,details,state,blocked,deadline,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,0,?,?)',
    $oid,$title,$city,$mode,$kind,$exp,$pay,$ceiling,$skills,$details,'Open',$deadline,$now-($idx*1800));
   $jid=insertId();
   run("$insert INTO jobinfo(job,featured,sponsored,attributes) VALUES(?,0,0,?)",$jid,json_encode(['Education'=>"Bachelor's degree or equivalent",'Vacancies'=>'2']));
  }
  $adminId=(int)(val("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1")?:1);
  $cats=[
   ['cat-interview-prep','Interview Prep','Structured guides for technical and product interviews.'],
   ['cat-engineering-careers','Engineering Careers','Growth playbooks for software, platform, and data engineers.'],
   ['cat-design-product','Design & Product','Portfolio reviews, UX case studies, and PM frameworks.'],
   ['cat-hiring-playbooks','Hiring Playbooks','Practical templates for structured hiring and scorecards.'],
  ];
  foreach($cats as [$slug,$title,$desc]){
   run("$insert INTO articles(kind,slug,title,content,metadata,image,published,hits,author) VALUES('Category',?,?,?,?,?,?,0,?)",
    $slug,$title,$desc,json_encode(['Description'=>$desc]),'',$now-86400,$adminId);
  }
  $blogs=[
   ['system-design-interview-checklist','System Design Interview Checklist for Backend & Platform Roles','Interview Prep','Aarav Singh','1','A step-by-step H3 breakdown of clarifying requirements, estimating scale, and defending tradeoffs.',"## Why structure beats memorization\nInterviewers look for clear reasoning under ambiguity rather than rehearsed diagrams.\n\n### Clarify functional and non-functional scope\n- Confirm the top three user journeys before drawing a single box.\n- Ask about latency targets, read-to-write ratios, and durability guarantees.\n\n### Estimate capacity with back-of-the-envelope math\n- Convert daily active users into peak requests per second.\n- Size storage for 1 year and 5 years including indexes and backups.\n\n### Defend data model and bottleneck tradeoffs\n- Explain why you chose relational tables, a document store, or an append-only log.\n- Call out single points of failure, caching invalidation risks, and backpressure."],
   ['product-design-portfolio-h3-guide','How to Structure a Product Design Case Study That Gets Callbacks','Design & Product','Riya Shah','1','Turn long slide decks into scannable case studies with clear H3 sections and measurable outcomes.',"## Lead with the problem and outcome\nHiring managers spend under three minutes on a first portfolio pass.\n\n### Frame the user problem and constraint\n- State who struggled, what metric lagged, and what constraints shaped the project.\n- Include one artifact from early discovery rather than twenty sticky-note photos.\n\n### Show the key decision and rejected alternative\n- Walk through two competing flows and explain why one shipped.\n- Highlight accessibility, edge states, and engineering handoff details.\n\n### Report measurable impact and reflection\n- Share activation, task-completion, or support-ticket changes after launch.\n- Note what you would test differently in the next iteration."],
   ['remote-engineering-onboarding-playbook','First 30 Days in a Remote Engineering Team: A Practical Playbook','Engineering Careers','Neha Roy','','Build momentum in a distributed team with async documentation, small PRs, and crisp check-ins.',"## Ship early and document as you learn\nRemote teams rely on written clarity and small, reviewable increments.\n\n### Week 1: Environment setup and codebase mapping\n- Run the local test suite on day one and fix any stale setup note you hit.\n- Shadow two on-call or triage sessions to learn how production issues surface.\n\n### Week 2: Land a small end-to-end change\n- Pick a well-scoped bug or UI polish task that touches tests and CI.\n- Ask for a synchronous pairing session only after sharing what you already tried.\n\n### Weeks 3–4: Own a feature slice and write decisions down\n- Summarize architectural choices in a short RFC before writing large diffs.\n- Keep daily async updates focused on progress, blockers, and next steps."],
   ['structured-hiring-scorecards-for-startups','Structured Hiring Scorecards: Faster Decisions Without Bias','Hiring Playbooks','Dev Das','','Design role-specific rubrics with clear H3 criteria so every interviewer evaluates the same signals.',"## Replace gut feel with observable evidence\nConsistent scorecards shorten time-to-offer and improve candidate experience.\n\n### Define 4 core competencies before opening the role\n- Map each competency to a specific interview stage or work sample.\n- Avoid overlapping questions across interviewers.\n\n### Anchor ratings with concrete behavioral examples\n- Require verbatim evidence from the interview for every score.\n- Separate must-have skills from coachable nice-to-haves.\n\n### Run a 20-minute debrief with written pre-reads\n- Have interviewers submit scores independently before the debrief call.\n- Focus discussion only on areas where signals diverged."],
  ];
  foreach($blogs as $idx=>[$slug,$title,$cat,$author,$feat,$desc,$content]){
   run("$insert INTO articles(kind,slug,title,content,metadata,image,published,hits,author) VALUES('Blog',?,?,?,?,?,?,?,?)",
    $slug,$title,$content,json_encode(['Category'=>$cat,'Author'=>$author,'Description'=>$desc,'Featured'=>$feat]),'',$now-($idx*3600),40-$idx*5,$adminId);
  }
  $pages=[
   ['candidate-interview-guide','Candidate Guide','Career prep',"## Prepare with clarity\nUse Hirelane's job search filters, saved alerts, and career tools to target roles that match your strengths.\n\n### Before you apply\n- Tailor your headline and top 5 skills to the role's requirements.\n- Attach a clean PDF résumé and answer screening questions concisely.\n\n### During interviews\n- Use concrete project metrics and explain tradeoffs clearly.\n- Check your upcoming interview schedule and calendar invites in your dashboard."],
   ['employer-hiring-guide','Hiring Guide','Employer resources',"## Hire with structured workflows\nPost transparent salary ranges, screen candidates with custom questions, and collaborate with your recruiting team.\n\n### Writing high-signal listings\n- Include realistic experience bands, work mode, and core stack.\n- Add 2–3 focused screening questions to speed up shortlisting.\n\n### Managing your pipeline\n- Move candidates through Screening, Interview, Assessment, and Offer stages.\n- Record private scorecards after every conversation."],
  ];
  foreach($pages as [$slug,$title,$cat,$content]){
   run("$insert INTO articles(kind,slug,title,content,metadata,image,published,hits,author) VALUES('Page',?,?,?,?,?,?,10,?)",
    $slug,$title,$content,json_encode(['Category'=>$cat,'Author'=>'Hirelane Editorial','Description'=>$title]),'',$now-7200,$adminId);
  }
  run("$insert INTO upgrades(version) VALUES(5)");
  $db->commit();
 }catch(Throwable $ex){
  if(isset($db)&&$db->inTransaction())$db->rollBack();
  error_log('Hirelane seedLiveContent failed: '.$ex->getMessage());
 }
}
seedLiveContent();
