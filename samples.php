<?php
// Display-only examples. Negative IDs never overlap with auto-incremented records.
function sampleOpenings(){
 $roles=[
  ['Pixelcraft','Product Designer','Bengaluru','Hybrid',2,12,18,'Figma, Prototyping, UX Research','Design a collaborative workspace. Interview designers, prototype onboarding flows and test the new experience with small teams.'],
  ['Orbit Labs','Frontend Developer','Remote','Remote',1,8,14,'React, TypeScript, CSS','Build accessible dashboards for developers. Work with the design team on reusable components and improve page load times.'],
  ['Layers','PHP Developer','Mumbai','Hybrid',3,14,22,'PHP, Laravel, MySQL','Build APIs for project planning, optimize reporting queries and write automated tests for team workflows.'],
  ['Mintflow','Customer Success Associate','Delhi','On-site',0,4,7,'Communication, CRM, Excel','Help new merchants set up their accounts, answer questions and turn recurring issues into useful guides.'],
  ['Quanta','Data Analyst','Pune','Hybrid',2,9,15,'SQL, Python, Power BI','Analyze retail demand, validate datasets and create dashboards for regional operations teams.'],
  ['Northstar','QA Engineer','Hyderabad','Remote',1,6,11,'Playwright, API Testing, SQL','Test student and teacher workflows on mobile and desktop. Automate regression checks for new classroom features.']
 ];
 $jobs=[];
 foreach($roles as $index=>$row){
  $id=-1-$index;
  $jobs[$id]=array_combine(['company','title','city','mode','exp','pay','ceiling','skills','details'],$row)
    +['id'=>$id,'owner'=>$id,'sample'=>true,'kind'=>'Full-time','verified'=>0,'promoted'=>0,
      'extra'=>'','industry'=>'','website'=>'','bio'=>'Fictional company for this sample listing.','total'=>1];
 }
 return $jobs;
}
