"""Exercise a disposable, newly imported database only."""
import json, http.cookiejar, re, subprocess, time, urllib.request, urllib.parse, uuid
from contextlib import contextmanager

@contextmanager
def server():
    proc = subprocess.Popen(['php','-d','display_errors=1','-S','127.0.0.1:8871','-t','public'])
    try:
        time.sleep(1)
        yield
    finally:
        proc.terminate()
        proc.wait()

def account(role):
    client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def visit(page, upload=None, query='', **data):
        body = urllib.parse.urlencode(data).encode() if data else None
        request = urllib.request.Request('http://127.0.0.1:8871/'+page+'.php'+query, body)
        if upload:
            boundary = uuid.uuid4().hex
            parts = [f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n' for k,v in data.items()]
            parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{upload}"; filename="test.pdf"\r\nContent-Type: application/pdf\r\n\r\n%PDF-1.4\n%%EOF\r\n--{boundary}--\r\n')
            request.data = ''.join(parts).encode()
            request.add_header('Content-Type','multipart/form-data; boundary='+boundary)
        response = client.open(request,timeout=10)
        html = response.read().decode()
        if re.search(r'Fatal error|Warning:|Parse error|Database connection error|SQLSTATE',html): failures.append(page)
        return response.url, html
    credentials = dict(email=uuid.uuid4().hex+'@example.invalid',password='Fictional-test-912',role=role)
    visit('login',mode='register',name='Test '+role,program='BSCS',confirm_password=credentials['password'],**credentials)
    url, html = visit('login',mode='login',**credentials)
    assert url.endswith('verify-otp.php'), url
    otp = re.search(r'<strong>(\d{6})</strong>',html).group(1)
    dashboard = 'std_dashboard' if role=='student' else 'coordinator-dashboard'
    assert visit('verify-otp',otp=otp)[0].endswith(dashboard+'.php')
    return visit

failures = []
with server():
    student = account('student')
    staff = account('coordinator')
    student('profile',full_name='Demo Student',contact_number='09000000000',address='Test',course='BSCS',year_level='4')
    staff('coordinator-company',add_company=1,name='Demo Company',industry='Software',skills='PHP, Design',location='Angeles',description='Demo placement',slots_available=2,contact_email='demo@example.invalid',status='active')
    staff('coordinator-announcements',title='Test notice',content='Test announcement')
    assert 'Demo Company' in student('company',query='?location=Angeles&required_skill=PHP&slot_available=1')[1]
    assert 'Demo Company' not in student('company',query='?required_skill=nonexistent')[1]
    student('company',company_id=1,action='bookmark')
    assert 'Demo Company' in student('bookmark')[1]
    assert 'Test notice' in student('announcements')[1]
    student('documents',upload='resume')
    student('applications',upload='resume',submit_application=1,company_id=1,position_id=1,notes='Testing placement')
    assert 'Demo Company' in staff('coordinator-applications')[1]
    token = re.search(r'name="review_token" value="([0-9a-f]+)"',staff('coordinator-applications')[1]).group(1)
    staff('update-application-status',review_token=token,application_id=1,status='Accepted',start_date='2026-12-01',end_date='2027-02-01')
    assert 'Accepted' in student('applications')[1]
    student('journal',action='create',title='First day',hours='7.5',start_date='2026-12-01',end_date='2026-12-01',content='Test reflection',status='submitted')
    assert 'Test reflection' in staff('coordinator-progress')[1]
    result = staff('coordinator-reports',action='create_report',title='Demo',type='weekly',deadline='2027-01-01',content='Test report',status='draft')[1]
    assert json.loads(result)['success']
    for visit, pages in [(student,'std_dashboard company bookmark applications documents journal profile resources announcements feedback'),
                         (staff,'coordinator-dashboard coordinator-company coordinator-applications coordinator-progress coordinator-reports coordinator-announcements')]:
        for page in pages.split():
            print('Testing',page,flush=True)
            url, html = visit(page)
            assert url.endswith(page+'.php') and '</html>' in html.lower(), page
    assert '7.50 hours' in student('std_dashboard')[1]
    assert '7.50 hours' in staff('coordinator-progress')[1]
    assert '%PDF' in staff('attachment',query='?kind=application&id=1')[1]
    assert 'Testing placement' in staff('application-detail',query='?id=1')[1]
    assert 'Test reflection' in staff('coordinator-student-detail',query='?id=1')[1]
    assert 'Demo Company' in student('company_detail',query='?id=1')[1]
    assert 'Demo' in staff('coordinator-reports',query='?action=get_reports')[1]
    staff('resources',action='add_resource',upload='resource_file',title='Handbook',description='Demo guide',access_level='all')
    assert 'Handbook' in student('resources')[1]
    assert '%PDF' in student('attachment',query='?kind=resource&id=1')[1]
    student('feedback',submit_feedback=1,company=1,rating=5,positive_comments='Good support',improvement_comments='More desks',would_recommend='yes')
    assert 'Good support' in student('get_feedback_details',query='?id=1')[1]
    other = account('student')
    for page,query in [('attachment','?kind=application&id=1'),('application-detail','?id=1'),('get_feedback_details','?id=1')]:
        try:
            other(page,query=query)
        except urllib.error.HTTPError as error:
            assert error.code in (403,404)
        else:
            raise AssertionError('Unexpected access to '+page)
    other('logout')
    assert other('std_dashboard')[0].endswith('login.php')
    assert not failures, failures
    assert student('coordinator-dashboard')[0].endswith('login.php')
