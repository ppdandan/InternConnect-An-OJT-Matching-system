import http.server, threading, functools
from playwright.sync_api import sync_playwright

handler = functools.partial(http.server.SimpleHTTPRequestHandler, directory='demo')
with http.server.ThreadingHTTPServer(('127.0.0.1',0),handler) as server, sync_playwright() as pw:
    threading.Thread(target=server.serve_forever,daemon=True).start()
    browser = pw.chromium.launch(channel='chrome')
    for width in (1366, 360):
        page = browser.new_page(viewport={'width':width,'height':800})
        page.set_default_timeout(5000)
        errors = []
        page.on('pageerror',lambda e: errors.append(str(e)))
        page.goto('http://127.0.0.1:%s/' % server.server_port)
        def click(text):
            page.get_by_role('button',name=text,exact=True).first.click()
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'),text
        click('Openings')
        page.fill('#search','frontend')
        click('Save')
        click('Apply')
        page.fill('textarea','Test application')
        click('Submit application')
        click('Coordinator')
        click('Accept')
        click('Student')
        assert 'Accepted' in page.inner_text('main')
        click('Journal')
        click('Log hours')
        page.fill('[name=hours]','4')
        page.fill('textarea','Tested an export')
        click('Submit entry')
        click('Coordinator')
        click('Journal')
        click('Verify hours')
        click('Notices')
        click('Post notice')
        page.fill('textarea','Review complete')
        click('Publish')
        page.reload()
        assert '12 h' in page.inner_text('main') and 'Review complete' in page.inner_text('main')
        click('Reset demo')
        click('Reset now')
        assert '8 h' in page.inner_text('main') and 'Review complete' not in page.inner_text('main')
        assert not errors,errors
        page.close()
    browser.close()
    server.shutdown()
