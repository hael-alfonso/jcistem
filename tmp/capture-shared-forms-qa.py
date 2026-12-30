"""Exercise real Blade output with isolated synthetic data and no live writes."""
from pathlib import Path

source = Path(__file__).with_name('capture-task-qa.py').read_text()
source = source[:source.index("    send('Page.enable')")]
source = source.replace('8012', '8014').replace('9335', '9338').replace('chrome-task-qa', 'chrome-shared-forms-qa')
source += '''
    send('Page.enable')
    checks = []
    for width in [1440, 390, 320]:
        send('Emulation.setDeviceMetricsOverride', {'width': width, 'height': 1000, 'deviceScaleFactor': 1, 'mobile': False})
        for view in ['chapter-account', 'chapter-member-form', 'chapter-settings', 'auth-login', 'auth-register', 'contact']:
            send('Page.navigate', {'url': f'http://127.0.0.1:8014/shared-{view}-qa.html'})
            for _ in range(80):
                if evaluate('document.readyState') == 'complete' and evaluate("!!document.querySelector('form')"):
                    break
                time.sleep(.15)
            time.sleep(.3)
            for theme in (['light', 'dark'] if view.startswith('chapter') else ['light']):
                if theme == 'dark':
                    evaluate("document.body.classList.replace('workspace-theme-light','workspace-theme-dark')")
                result = evaluate("""(() => {
                    const inputs = [...document.querySelectorAll('input:not([type=hidden]), select, textarea')].filter(e => e.getBoundingClientRect().width && !e.closest('.auth-trap, .contact-honeypot'));
                    const errors = [...document.querySelectorAll('.field-error')].filter(e => e.textContent.trim());
                    const references = inputs.flatMap(e => (e.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
                    const ids = [...document.querySelectorAll('[id]')].map(e => e.id);
                    return {overflow:document.documentElement.scrollWidth > innerWidth,
                        duplicateIds: ids.filter((id,i) => ids.indexOf(id) !== i),
                        clipped:inputs.filter(e => {const r=e.getBoundingClientRect(); return r.left < -1 || r.right > innerWidth+1;}).map(e => e.name),
                        hiddenErrors:errors.filter(e => {const r=e.getBoundingClientRect(); return r.height < 5 || r.width < 5 || getComputedStyle(e).visibility === 'hidden';}).length,
                        missingReferences:references.filter(id => !document.getElementById(id))};
                })()""")
                passed = not (result['overflow'] or result['duplicateIds'] or result['clipped'] or result['hiddenErrors'] or result['missingReferences'])
                print(width, view, theme, 'PASS' if passed else json.dumps(result), flush=True)
                checks.append(passed)
                if width in [1440, 320] and view in ['chapter-account', 'chapter-settings', 'auth-login', 'auth-register', 'contact']:
                    output = send('Page.captureScreenshot', {'format': 'png'})
                    (root / 'tmp' / f'shared-{view}-{width}-{theme}.png').write_bytes(base64.b64decode(output['data']))
            if view == 'auth-register':
                pattern = evaluate("""(() => {const e=document.querySelector('[name=username]'); e.value='ana.cruz-01'; const good=!e.validity.patternMismatch; e.value='bad user'; const rejects=e.validity.patternMismatch; e.value=''; return {good,rejects};})()""")
                assert pattern == {'good':True, 'rejects':True}, pattern
            if view == 'chapter-member-form' and width == 1440:
                evaluate("document.querySelector('.account-remove-panel').open=true; document.querySelector('[name=reason]').value='Synthetic reason for checking confirmation.'; window.__submissions=[]; document.addEventListener('submit',e=>{e.preventDefault();window.__submissions.push(e.submitter.textContent.trim());}); document.querySelector('.account-remove-panel [data-confirm]').click()")
                assert evaluate("document.querySelector('#confirm-dialog').open && document.activeElement.matches('[data-dialog-cancel]')"), 'Confirmation did not open with safe focus'
                evaluate("document.querySelector('[data-dialog-cancel]').click()")
                assert evaluate('window.__submissions.length') == 0, 'Dismissal submitted a form'
                evaluate("document.querySelector('.account-remove-panel [data-confirm]').click(); document.querySelector('[data-dialog-confirm]').click()")
                assert evaluate('window.__submissions') == ['Remove account'], 'Confirmation lost the original action'
                print('Deletion confirmation: safe focus, cancel, and one intercepted submission PASS', flush=True)
    assert all(checks), 'Shared form layout failed'
    print(f'PASS: {len(checks)} viewport/theme checks and username validation.', flush=True)
    ws.close()
finally:
    process.terminate()
    server.shutdown()
'''
exec(compile(source, __file__, 'exec'))
