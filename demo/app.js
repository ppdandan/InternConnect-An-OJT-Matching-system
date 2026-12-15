'use strict';
const $ = selector => document.querySelector(selector);
const main = $('main'), dialog = $('dialog'), form = $('#editor');
const key = 'internconnect.ojt-demo.v1';
const seed = () => ({
  jobs: [
    ['Northline Labs','Frontend Developer','Clark · Hybrid','Build responsive interfaces with React and CSS.'],
    ['Cedar Studio','Product Designer','Angeles City · On-site','Prototype booking flows and interview users.'],
    ['Daybreak Systems','QA Analyst','Remote','Test web features and document defects.'],
    ['Isla Digital','Data Analyst','Clark · Hybrid','Clean datasets and build SQL reports.'],
    ['Fieldnote Tech','IT Support','Angeles City · On-site','Assist staff with hardware and software setup.'],
    ['Orbit Works','Backend Developer','Remote','Develop and test APIs using PHP and MySQL.']
  ],
  saved:[1], apps:[{job:3,status:'Pending',note:'I enjoy building accessible reports with SQL.'}],
  entries:[{date:'2026-12-10',hours:8,text:'Tested the registration form on three screen sizes and filed two layout fixes.',approved:true},
           {date:'2026-12-11',hours:6,text:'Wrote test cases for exporting data and reviewed the results with my supervisor.',approved:false}],
  notices:['Submit your weekly journal by Friday. Include the work you completed and what you learned.']
});
let data = seed(), role = 'Student', page = 'Overview', timer;
try { data = JSON.parse(localStorage.getItem(key)) || data; } catch {}
const staff = () => role === 'Coordinator';
const esc = value => String(value).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;');
const today = () => new Date().toLocaleDateString('sv-SE');
const button = (label,action,id='',primary=false) =>
    `<button class="${primary?'primary':''}" data-action="${action}" data-id="${id}">${label}</button>`;
const tag = text => `<span class="tag" data-state="${text}">${text}</span>`;
const panel = content => `<section>${content || '<div class="entry">Nothing here yet.</div>'}</section>`;
const job = i => {
    const [company,title,location] = data.jobs[i];
    return `<div class="job"><span class="icon">${esc(company.slice(0,2).toUpperCase())}</span><div><h3>${esc(title)}</h3><small>${esc(company)} · ${esc(location)}</small></div></div>`;
};
function save(message) {
    try { localStorage.setItem(key,JSON.stringify(data)); }
    catch { $('#notice').textContent='Storage unavailable · Changes last until reload'; }
    render();
    clearTimeout(timer);
    $('#toast').textContent=message;
    timer=setTimeout(()=>$('#toast').textContent='',2400);
}
function applications(limit=data.apps.length) {
    return panel(data.apps.slice(0,limit).map((a,i)=>{
        let actions='';
        if (a.status==='Pending') actions=staff()
          ? button('Decline','decline',i)+button('Accept','accept',i,true)
          : button('Withdraw','withdraw',i);
        return `<div class="entry"><div class="line">${job(a.job)}${tag(a.status)}</div>
         <p>${staff()?'Mia Santos · ':''}${esc(a.note)}</p><div class="actions">${actions}</div></div>`;
    }).join(''));
}
function listings(query='') {
    const html=data.jobs.map((item,i)=>{
        const saved=data.saved.includes(i);
        if ((page==='Saved'&&!saved)||!item.join(' ').toLowerCase().includes(query.toLowerCase())) return '';
        const application=data.apps.find(a=>a.job===i&&a.status!=='Withdrawn');
        return `<article>${job(i)}<p>${esc(item[3])}</p><div class="actions">${staff()?button('Edit listing','edit',i):
            button(saved?'Unsave':'Save','save',i)+(application?tag(application.status):button('Apply','apply',i,true))}</div></article>`;
    }).join('');
    $('#list').innerHTML=html||'<p>No listings found. Try another search or save an opening.</p>';
}
function render() {
    const pages=['Overview','Openings',...staff()?[]:['Saved'],'Applications','Journal','Notices'];
    document.querySelectorAll('[data-role]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.role===role));
    $('nav').innerHTML=pages.map(p=>`<button data-action="go" data-id="${p}" aria-current="${page===p}">${p}</button>`).join('');
    const pending=data.apps.filter(a=>a.status==='Pending').length;
    const hours=data.entries.reduce((sum,e)=>sum+(e.approved?e.hours:0),0);
    const waiting=data.entries.filter(e=>!e.approved).length;
    const heading=(title,action='')=>`<div class="line"><h2>${title}</h2>${action}</div>`;
    if(page==='Overview'){
        const stats=staff()?[['Openings',data.jobs.length],['To review',pending],['New logs',waiting]]:
          [['Openings',data.jobs.length],['Saved',data.saved.length],['Applications',data.apps.length]];
        main.innerHTML=`<div class="hero line"><div><small>${role.toUpperCase()} WORKSPACE</small>
          <h1>${staff()?'Placement review':'Welcome back, Mia.'}</h1>
          <p>${staff()?'Review Mia Santos’s applications and verify her journal hours.':'Explore opportunities in Pampanga and track your on-the-job training.'}</p>
          ${button(staff()?'Review applications →':'Browse openings →','go',staff()?'Applications':'Openings')}</div>
          <div class="meter" style="--value:${Math.min(100,hours/4.8)}%"><b>${hours} h</b><span>of 480 verified</span></div></div>
          <div class="grid stats">${stats.map(([k,v])=>`<article><small>${k}</small><b>${v}</b></article>`).join('')}</div>
          ${heading('Recent applications',button('View all','go','Applications'))}${applications(2)}
          ${heading('Latest notice')}${panel('<div class="entry">'+esc(data.notices[0])+'</div>')}`;
    } else if(page==='Openings'||page==='Saved'){
        main.innerHTML=heading(page,staff()?button('Add listing','add','',true):'')+
          '<label>Search openings<input id="search" type="search" placeholder="Role, company, skill or location"></label><div class="grid" id="list"></div>';
        listings();
        $('#search').oninput=e=>listings(e.target.value);
    } else if(page==='Applications') main.innerHTML=heading(staff()?'Applications from Mia Santos':'My applications')+applications();
    else if(page==='Journal'){
        main.innerHTML=heading('Training journal',staff()?'':button('Log hours','log','',true))+
          `<p>${hours} of 480 hours verified · ${waiting} awaiting review</p>`+
          panel(data.entries.map((e,i)=>`<div class="entry"><div class="line"><h3>${esc(e.date)} · ${e.hours} hours</h3>${tag(e.approved?'Verified':'Pending')}</div><p>${esc(e.text)}</p>${staff()&&!e.approved?button('Verify hours','verify',i,true):''}</div>`).join(''));
    } else main.innerHTML=heading('Notices',staff()?button('Post notice','post','',true):'')+
      panel(data.notices.map(n=>`<div class="entry"><small>OJT coordinator</small><p>${esc(n)}</p></div>`).join(''));
}
function promptForm(title,fields,label,submit) {
    form.innerHTML=`<h2>${title}</h2><p>Use fictional details only. Changes stay in this browser.</p>${fields}
        <div class="actions"><button type="button" id="cancel">Cancel</button><button class="primary">${label}</button></div>`;
    $('#cancel').onclick=()=>dialog.close();
    form.onsubmit=e=>{
        e.preventDefault();
        const values=Object.fromEntries([...new FormData(form)].map(([k,v])=>[k,v.trim()]));
        if(Object.values(values).some(v=>!v)) return;
        dialog.close();
        submit(values);
    };
    dialog.showModal();
}
const notes = label => `<label>${label}<textarea name="text" maxlength="500" required></textarea></label>`;
document.addEventListener('click',event=>{
    const b=event.target.closest('button');
    if(!b)return;
    if(b.dataset.role){role=b.dataset.role;page='Overview';render();return;}
    if(b.id==='reset')return promptForm('Restore sample records?','<p>This clears your demo changes.</p>','Reset now',()=>{
        data=seed();role='Student';page='Overview';save('Demo restored');
    });
    const {action,id}=b.dataset,i=Number(id);
    switch(action){
      case 'go':page=id;render();break;
      case 'save':{
        const query=$('#search').value;
        data.saved=data.saved.includes(i)?data.saved.filter(n=>n!==i):[...data.saved,i];
        save('Saved list updated');$('#search').value=query;listings(query);break;
      }
      case 'apply':return promptForm(esc(data.jobs[i][1]),notes('Why are you interested?'),'Submit application',v=>{
        data.apps.unshift({job:i,note:v.text,status:'Pending'});page='Applications';save('Application submitted');
      });
      case 'accept':case 'decline':case 'withdraw':
        data.apps[i].status={accept:'Accepted',decline:'Declined',withdraw:'Withdrawn'}[action];
        save('Application updated');break;
      case 'log':return promptForm('Log training hours',`<label>Date<input type="date" name="date" value="${today()}" max="${today()}" required></label>
        <label>Hours<input type="number" name="hours" min="0.25" max="24" step="0.25" required></label>`+notes('What did you work on?'),'Submit entry',v=>{
        data.entries.unshift({...v,hours:Number(v.hours),approved:false});save('Sent for review');
      });
      case 'verify':data.entries[i].approved=true;save('Hours verified');break;
      case 'post':return promptForm('New notice',notes('Message'),'Publish',v=>{data.notices.unshift(v.text);save('Notice published');});
      case 'add':case 'edit':{
        const values=action==='edit'?data.jobs[i]:[];
        return promptForm('Internship listing',['Company','Role','Location','Description'].map((label,k)=>
          `<label>${label}<input name="field${k}" required maxlength="120" value="${esc(values[k]||'')}"></label>`).join(''),'Save listing',v=>{
            data.jobs[action==='edit'?i:data.jobs.length]=Object.values(v);save('Listing saved');
        });
      }
    }
});
render();
