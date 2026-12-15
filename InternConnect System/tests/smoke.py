"""Exercise a disposable, newly imported database only."""
import http.cookiejar, re, subprocess, time, urllib.request, urllib.parse, uuid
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
    def visit(page, **data):
        body = urllib.parse.urlencode(data).encode() if data else None
        response = client.open('http://127.0.0.1:8871/'+page+'.php', body, timeout=10)
        html = response.read().decode()
        assert not re.search(r'Fatal error|Warning:|Parse error|Database connection error|SQLSTATE',html), page
        return response.url, html
    credentials = dict(email=uuid.uuid4().hex+'@example.invalid',password='Fictional-test-912',role=role)
    visit('login',mode='register',name='Test '+role,program='BSCS',confirm_password=credentials['password'],**credentials)
    url, html = visit('login',mode='login',**credentials)
    assert url.endswith('verify-otp.php'), url
    otp = re.search(r'<strong>(\d{6})</strong>',html).group(1)
    dashboard = 'std_dashboard' if role=='student' else 'coordinator-dashboard'
    assert visit('verify-otp',otp=otp)[0].endswith(dashboard+'.php')
    return visit

with server():
    student = account('student')
    staff = account('coordinator')
    for visit, pages in [(student,'std_dashboard company bookmark applications documents journal profile resources announcements feedback'),
                         (staff,'coordinator-dashboard coordinator-company coordinator-applications coordinator-progress coordinator-reports coordinator-announcements')]:
        for page in pages.split():
            print('Testing',page,flush=True)
            url, html = visit(page)
            assert url.endswith(page+'.php') and '</html>' in html.lower(), page
    assert student('coordinator-dashboard')[0].endswith('login.php')
