from pathlib import Path

source = Path(__file__).with_name('capture-task-qa.py').read_text()
source = source[:source.index("    send('Page.enable')")]
source = source.replace('8012', '8016').replace('9335', '9340').replace('chrome-task-qa', 'chrome-error-audit-qa')
source = source.replace('    def send(method, params=None):', '    observed = []\n\n    def send(method, params=None):')
source = source.replace("            if message.get('id') == next_id:", """            if message.get('method') in ('Runtime.exceptionThrown', 'Log.entryAdded', 'Network.loadingFailed'):
                observed.append(message)
            if message.get('method') == 'Network.responseReceived' and message['params']['response']['status'] >= 400:
                observed.append(message)
            if message.get('id') == next_id:""")
source += '''
    send('Page.enable')
    send('Runtime.enable')
    send('Log.enable')
    send('Network.enable')
    checks = []
    for name, url in [
        ('landing', 'http://127.0.0.1:8000/'),
        ('login', 'http://127.0.0.1:8000/login'),
        ('register', 'http://127.0.0.1:8000/register'),
        ('contact', 'http://127.0.0.1:8000/contact'),
        ('pms-fixture', 'http://127.0.0.1:8016/project-actions-active-qa.html')]:
        observed.clear()
        send('Page.navigate', {'url': url})
        for _ in range(240):
            if evaluate("document.readyState === 'complete' && !!document.querySelector('h1')"):
                break
            time.sleep(.25)
        evaluate("document.querySelectorAll('form').forEach(f => f.checkValidity())")
        time.sleep(1)
        info = evaluate("({title:document.title, fonts:document.fonts.check('400 16px \\\"Plus Jakarta Sans\\\"'), heading:!!document.querySelector('h1')})")
        errors = []
        for item in observed:
            method, params = item['method'], item['params']
            if method == 'Runtime.exceptionThrown':
                errors.append(params['exceptionDetails'].get('exception', {}).get('description', params['exceptionDetails']['text']))
            elif method == 'Log.entryAdded' and params['entry']['level'] == 'error':
                errors.append(params['entry']['text'])
            elif method == 'Network.responseReceived':
                errors.append(str(params['response']['status']) + ': ' + params['response']['url'])
            elif method == 'Network.loadingFailed' and not params.get('canceled'):
                errors.append(params['errorText'])
        result = {'page': name, 'errors': errors, **info}
        checks.append(result)
        print(json.dumps(result), flush=True)
    (root/'tmp'/'error-audit-browser.json').write_text(json.dumps(checks, indent=2))
    assert all(c['heading'] and not c['errors'] for c in checks), checks
    ws.close()
finally:
    process.terminate()
    server.shutdown()
'''
exec(compile(source, __file__, 'exec'))
