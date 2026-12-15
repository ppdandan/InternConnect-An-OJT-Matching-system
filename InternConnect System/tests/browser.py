"""Run against the disposable database following smoke.py."""
import subprocess, time
from playwright.sync_api import sync_playwright

base = 'http://127.0.0.1:8872/'
proc = subprocess.Popen(['php','-S','127.0.0.1:8872','-t','public'])
try:
    time.sleep(1)
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(channel='chrome')
        for role in ('student','coordinator'):
            page = browser.new_page()
            errors = []
            page.on('pageerror',lambda e: errors.append(str(e)))
            page.set_default_timeout(12000)
            page.goto(base)
            page.click('a[href*="register"]')
            if role=='coordinator':
                page.locator('.role-tab').last.click()
            page.fill('#name','Browser '+role)
            email = role+'@browser.invalid'
            page.fill('#email',email)
            page.select_option('#program','BSCS')
            page.fill('[name=password]','Browser-demo-124')
            page.fill('[name=confirm_password]','Browser-demo-124')
            page.click('button[name=register]')
            if role=='coordinator':
                page.locator('.role-tab').last.click()
            page.fill('#email',email)
            page.fill('[name=password]','Browser-demo-124')
            page.click('button[name=login]')
            page.fill('#otp',page.locator('strong').inner_text())
            page.click('button[type=submit]')
            page.wait_for_url('**/*dashboard.php')
            if role=='coordinator':
                page.goto(base+'coordinator-reports.php')
                page.click('#newReportBtn')
                page.fill('#reportTitle','Browser report')
                page.select_option('#reportType','weekly')
                page.fill('#deadlineDate','2027-01-01')
                page.fill('#reportContent','Test content')
                page.click('#reportForm button[type=submit]')
                page.get_by_text('Browser report',exact=True).wait_for()
                page.get_by_text('Edit',exact=True).click()
                page.select_option('#reportStatus','submitted')
                page.click('#reportForm button[type=submit]')
                page.get_by_text('Withdraw',exact=True).wait_for()
            else:
                page.goto(base+'announcements.php')
                page.fill('#announcement-search','unmatched-text')
                page.locator('.no-results').wait_for()
                page.goto(base+'applications.php?company_id=1')
                page.locator('#newApplicationModal').wait_for()
                assert page.input_value('#companySelect')=='1'
            assert not errors, errors
            page.close()
        browser.close()
finally:
    proc.terminate()
    proc.wait()
