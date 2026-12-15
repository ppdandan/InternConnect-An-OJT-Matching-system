'use strict';
const byId = id => document.getElementById(id);
const form = byId('reportForm');
const modal = byId('reportModal');
const fields = {title:'reportTitle', type:'reportType', content:'reportContent', deadline:'deadlineDate', status:'reportStatus'};
let reports = [];

async function request(action, body) {
    const url = 'coordinator-reports.php';
    const response = body
        ? await fetch(url, {method:'POST', body})
        : await fetch(url+'?action='+action);
    const result = await response.json();
    if (!result.success) throw new Error(result.error || 'Unable to save report.');
    return result.data;
}

function edit(report = {}) {
    form.reset();
    form.dataset.id = report.report_id || '';
    modal.querySelector('h2').textContent = report.report_id ? 'Edit report' : 'New report';
    byId('reportAttachments').disabled = Boolean(report.report_id);
    byId('reportTitle').value = report.title || '';
    byId('reportType').value = report.report_type || '';
    byId('reportContent').value = report.report_content || '';
    byId('deadlineDate').value = report.deadline_date || '';
    modal.showModal();
}

async function change(action, report) {
    if (action === 'delete_report' && !confirm('Delete this draft?')) return;
    const body = new FormData();
    body.set('action', action);
    body.set('report_id', report.report_id);
    if (action === 'update_report') {
        const values = {title:report.title, type:report.report_type, content:report.report_content, deadline:report.deadline_date, status:'draft'};
        for (const [key,value] of Object.entries(values)) body.set(key,value);
    }
    await request(action,body);
    await load();
}

function render() {
    const table = byId('reportsTableBody');
    table.replaceChildren();
    const filter = byId('reportFilter').value;
    for (const report of reports) {
        if (filter !== 'all' && report.status !== filter) continue;
        const row = table.insertRow();
        for (const value of [report.title,report.report_type,report.submission_date,report.deadline_date,report.status]) {
            row.insertCell().textContent = value;
        }
        const actions = row.insertCell();
        function button(label, run) {
            const b = document.createElement('button');
            b.className = 'btn btn-primary';
            b.textContent = label;
            b.onclick = () => Promise.resolve(run()).catch(e=>alert(e.message));
            actions.append(b);
        }
        button('View',()=>alert(report.report_content));
        if (report.status === 'draft') {
            button('Edit',()=>edit(report));
            button('Delete',()=>change('delete_report',report));
        } else if (report.status === 'submitted') {
            button('Withdraw',()=>change('update_report',report));
        }
        for (const file of report.attachments) {
            const link = document.createElement('a');
            link.href = 'attachment.php?kind=report&id='+file.id;
            link.textContent = file.file_name;
            actions.append(link);
        }
    }
    if (!table.rows.length) {
        const cell = table.insertRow().insertCell();
        cell.colSpan = 6;
        cell.textContent = 'No reports found.';
    }
}

async function load() {
    reports = await request('get_reports');
    render();
}

form.onsubmit = async event => {
    event.preventDefault();
    const body = new FormData();
    body.set('action',form.dataset.id ? 'update_report' : 'create_report');
    body.set('report_id',form.dataset.id);
    for (const [key,id] of Object.entries(fields)) body.set(key,byId(id).value);
    for (const file of byId('reportAttachments').files) body.append('attachments[]',file);
    const submit = form.querySelector('[type=submit]');
    submit.disabled = true;
    try {
        await request(null,body);
        modal.close();
        byId('reportFilter').value = 'all';
        await load();
    } catch (error) { alert(error.message); }
    finally { submit.disabled = false; }
};
byId('newReportBtn').onclick = ()=>edit();
byId('reportFilter').onchange = render;
document.querySelectorAll('.close-modal').forEach(button=>button.onclick=()=>modal.close());
document.querySelectorAll('.template').forEach(button=>button.onclick=()=>edit({
    title:button.textContent.replace(' Template',''),
    report_type:button.textContent.split(' ')[0].toLowerCase(),
    report_content:'Activities completed\n\nStudent progress\n\nIssues and follow-up\n'
}));
document.querySelectorAll('.tab').forEach(tab=>tab.onclick=async ()=>{
    document.querySelectorAll('.tab,.tab-content').forEach(el=>el.classList.remove('active'));
    tab.classList.add('active');
    byId(tab.dataset.tab).classList.add('active');
    if (tab.dataset.tab !== 'department-reports') return;
    const list = document.querySelector('#department-reports .card-body');
    try {
        const data = await request('get_department_reports');
        list.textContent = data.length ? '' : 'No submitted reports.';
        for (const item of data) {
            const heading = document.createElement('h4');
            heading.textContent = item.title+' · '+item.coordinator_name;
            const content = document.createElement('p');
            content.textContent = item.report_content;
            list.append(heading,content);
        }
    } catch (error) { list.textContent = error.message; }
});
load().catch(e=>alert(e.message));
