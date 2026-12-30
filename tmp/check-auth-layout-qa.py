from pathlib import Path

source = Path(__file__).with_name('capture-task-qa.py').read_text()
source = source[:source.index("    send('Page.enable')")]
source = source.replace('8012', '8018').replace('9335', '9342').replace('chrome-task-qa', 'chrome-auth-check-responsive-qa')
source = source.replace("'--no-sandbox', '--remote-allow-origins=*'", "'--no-sandbox', '--disable-background-networking', '--disable-extensions', '--no-first-run', '--renderer-process-limit=2', '--remote-allow-origins=*'")
source = source.replace('    next_id = 0', '    ws.settimeout(120)\n    next_id = 0')
source = source.replace('    def send(method, params=None):', '    errors = []\n\n    def send(method, params=None):')
source = source.replace("            if message.get('id') == next_id:", """            if message.get('method') == 'Runtime.exceptionThrown':
                errors.append(message['params']['exceptionDetails'].get('text'))
            if message.get('id') == next_id:""")
source += r'''
    send('Page.enable')
    send('Runtime.enable')
    cases = [('login', 'http://127.0.0.1:8000/login'), ('register', 'http://127.0.0.1:8000/register'),
             ('login-error', 'http://127.0.0.1:8018/auth-layout-login-error-qa.html'),
             ('register-error', 'http://127.0.0.1:8018/auth-layout-register-error-qa.html')]
    results = []
    for width in [390, 320, 768, 1024, 1440]:
        send('Emulation.setDeviceMetricsOverride', {'width':width, 'height':900, 'deviceScaleFactor':1, 'mobile':width < 500})
        for name,url in cases:
            errors.clear()
            send('Page.navigate', {'url':url})
            for _ in range(240):
                if evaluate("document.readyState === 'complete' && !!document.querySelector('h1')"):
                    break
                time.sleep(.2)
            send('Runtime.evaluate', {'expression': 'document.fonts.ready', 'awaitPromise':True})
            time.sleep(.4)
            result = evaluate("""(() => {
                const visible=e=>e.getBoundingClientRect().width>0;
                const controls=[...document.querySelectorAll('.auth-field input,.auth-field select,.auth-field textarea')].filter(visible);
                const feedback=document.querySelector('.auth-feedback');
                const wrap=document.querySelector('.auth-form-wrap').getBoundingClientRect();
                const main=document.querySelector('.auth-main').getBoundingClientRect();
                const submit=document.querySelector('.auth-submit').getBoundingClientRect();
                const sameRow=(a,b)=>Math.abs(document.querySelector(a).getBoundingClientRect().top-document.querySelector(b).getBoundingClientRect().top)<1;
                return {overflow:document.documentElement.scrollWidth>innerWidth,
                    badControls:controls.filter(e=>{const r=e.getBoundingClientRect();return r.left < -1 || r.right>innerWidth+1 || r.height<48 || parseFloat(getComputedStyle(e).fontSize)<16 || !getComputedStyle(e).fontFamily.includes('Plus Jakarta Sans');}).map(e=>e.name),
                    badDescriptions:[...document.querySelectorAll('[aria-describedby]')].filter(e=>e.getAttribute('aria-describedby').split(/\\s+/).some(id=>!document.getElementById(id))).map(e=>e.name),
                    centered:Math.abs(wrap.left-main.left-(main.right-wrap.right))<2,
                    contained:submit.bottom<=main.bottom,
                    feedbackStatic:!feedback || getComputedStyle(feedback).position==='static',
                    visibleErrors:[...document.querySelectorAll('.field-error')].every(visible),
                    aligned:!document.body.classList.contains('auth-page-registration') || innerWidth<=760 || (sameRow('#auth-email','#auth-phone') && sameRow('#auth-password','#auth-password_confirmation'))};
            })()""")
            assert not result['overflow'] and not result['badControls'] and not result['badDescriptions'] and result['centered'] and result['contained'] and result['feedbackStatic'] and result['visibleErrors'] and result['aligned'], (name,width,result)
            toggles = evaluate("""(() => [...document.querySelectorAll('[data-password-toggle]')].every(b=>{
                const input=document.getElementById(b.getAttribute('aria-controls'));
                b.click(); const shown=input.type==='text' && b.getAttribute('aria-pressed')==='true';
                b.click(); return shown && input.type==='password' && b.getAttribute('aria-pressed')==='false' && parseFloat(getComputedStyle(input).paddingRight)>=52;
            }))()""")
            assert toggles and not errors, (name,width,toggles,errors)
            if width in [390,320]:
                output=send('Page.captureScreenshot', {'format':'png'})
                (root/'tmp'/f'auth-verified-{name}-{width}.png').write_bytes(base64.b64decode(output['data']))
            results.append([name,width])
            print(name,width,'PASS',flush=True)
    # Check submission states without sending a POST or creating a real account.
    for name in ['login','register']:
        send('Page.navigate', {'url':'http://127.0.0.1:8000/'+name})
        for _ in range(200):
            if evaluate("document.readyState==='complete' && !!document.querySelector('[data-auth-form]')"):
                break
            time.sleep(.2)
        result=evaluate("""(() => {
            const form=document.querySelector('[data-auth-form]'), button=form.querySelector('[type=submit]');
            window.qaSubmits=0; form.addEventListener('submit',e=>{e.preventDefault();window.qaSubmits++;},true);
            form.requestSubmit(); const invalidBlocked=window.qaSubmits===0 && !button.disabled;
            const data={login:'qa@example.test',given_name:'Ana',family_name:'Cruz',email:'qa@example.test',phone:'09171234567',username:'qa.layout',password:'LayoutExample123',password_confirmation:'LayoutExample123'};
            Object.entries(data).forEach(([name,value])=>{const input=form.elements.namedItem(name);if(input)input.value=value;});
            if(form.elements.namedItem('consent')) form.elements.namedItem('consent').checked=true;
            const valid=form.checkValidity(); form.requestSubmit();
            const busy=window.qaSubmits===1 && button.disabled && button.getAttribute('aria-busy')==='true';
            window.dispatchEvent(new Event('pageshow'));
            return {invalidBlocked,valid,busy,reset:!button.disabled && !button.hasAttribute('aria-busy')};
        })()""")
        assert all(result.values()), (name,result)
        print(name,'validation and intercepted submit states PASS',flush=True)
    workspace='/workspaces/604b78a5-0666-4a3a-96f1-8982c3a320ce'
    send('Page.navigate', {'url':'http://127.0.0.1:8000'+workspace+'/login'})
    for _ in range(200):
        if evaluate("document.readyState==='complete' && !!document.querySelector('.auth-register-link a')"):
            break
        time.sleep(.2)
    evaluate("document.querySelector('.auth-register-link a').click()")
    for _ in range(200):
        if evaluate("location.pathname.endsWith('/register') && !!document.querySelector('.auth-register-wrap')"):
            break
        time.sleep(.2)
    assert evaluate("location.pathname") == workspace+'/register'
    evaluate("document.querySelector('.auth-registration-help a').click()")
    for _ in range(200):
        if evaluate("location.pathname.endsWith('/login') && !!document.querySelector('#auth-login')"):
            break
        time.sleep(.2)
    assert evaluate("location.pathname") == workspace+'/login'
    print('Scoped forward and back navigation PASS',flush=True)
    send('Emulation.setScriptExecutionDisabled', {'value':True})
    for name in ['login','register']:
        send('Page.navigate', {'url':'http://127.0.0.1:8000/'+name})
        for _ in range(200):
            if evaluate("document.readyState==='complete' && !!document.querySelector('h1')"):
                break
            time.sleep(.2)
        assert evaluate("!!document.querySelector('form[action]') && [...document.querySelectorAll('[data-password-toggle]')].every(b=>b.hidden) && document.documentElement.scrollWidth<=innerWidth")
    print('JavaScript-disabled forms PASS',flush=True)
    (root/'tmp'/'auth-layout-checks.json').write_text(json.dumps(results,indent=2))
    ws.close()
finally:
    try:
        send('Browser.close')
        process.wait(timeout=10)
    except Exception:
        if process.poll() is None:
            process.terminate()
    server.shutdown()
'''
exec(compile(source, __file__, 'exec'))
