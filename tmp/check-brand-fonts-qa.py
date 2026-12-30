"""Check the actual rendered fonts on live public pages and an isolated PMS fixture."""
from pathlib import Path

source = Path(__file__).with_name('capture-task-qa.py').read_text()
source = source[:source.index("    send('Page.enable')")]
source = source.replace('8012', '8015').replace('9335', '9339').replace('chrome-task-qa', 'chrome-brand-fonts-qa')
source += '''
    send('Page.enable')
    send('Network.enable')
    send('DOM.enable')
    send('CSS.enable')
    workspace = '/workspaces/604b78a5-0666-4a3a-96f1-8982c3a320ce'
    cases = [('landing', 'http://127.0.0.1:8000' + workspace),
             ('login', 'http://127.0.0.1:8000' + workspace + '/login'),
             ('pms', 'http://127.0.0.1:8015/project-actions-active-qa.html')]
    def rendered_fonts(selector):
        root_id = send('DOM.getDocument')['root']['nodeId']
        node_id = send('DOM.querySelector', {'nodeId': root_id, 'selector': selector})['nodeId']
        assert node_id, selector
        return send('CSS.getPlatformFontsForNode', {'nodeId': node_id})['fonts']
    checks = []
    for mode in ['normal', 'slow-data-saver', 'no-javascript']:
        send('Network.clearBrowserCache')
        send('Emulation.setScriptExecutionDisabled', {'value': mode == 'no-javascript'})
        send('Network.emulateNetworkConditions', {'offline':False, 'latency':150 if mode == 'slow-data-saver' else 0,
            'downloadThroughput':125000 if mode == 'slow-data-saver' else -1,
            'uploadThroughput':125000 if mode == 'slow-data-saver' else -1, 'connectionType':'cellular3g' if mode == 'slow-data-saver' else 'wifi'})
        script_id = send('Page.addScriptToEvaluateOnNewDocument', {'source': "Object.defineProperty(navigator,'connection',{value:{downlink:.8,effectiveType:'3g',saveData:true}})"})['identifier'] if mode == 'slow-data-saver' else None
        for width in [1440, 390]:
            send('Emulation.setDeviceMetricsOverride', {'width':width, 'height':1000, 'deviceScaleFactor':1, 'mobile':False})
            for name,url in cases:
                send('Page.navigate', {'url':url})
                for _ in range(200):
                    if evaluate("document.readyState === 'complete' && !!document.querySelector('h1')"):
                        break
                    time.sleep(.2)
                time.sleep(.3)
                heading_fonts = rendered_fonts('h1')
                custom = [f for f in heading_fonts if f['isCustomFont'] and f['familyName'] == 'Plus Jakarta Sans']
                assert custom, (mode, name, heading_fonts)
                result = evaluate("""(() => {
                    const faces=[...document.fonts].filter(f=>f.family.replaceAll(/['\"]/g,'')==='Plus Jakarta Sans');
                    const controls=[...document.querySelectorAll('button,input:not([type=hidden]),select,textarea')].filter(e=>e.getBoundingClientRect().width);
                    const fontFiles=performance.getEntriesByType('resource').filter(r=>r.name.includes('.woff2'));
                    return {ready:faces.some(f=>f.status==='loaded'),
                        wrongControls:controls.filter(e=>!getComputedStyle(e).fontFamily.includes('Plus Jakarta Sans')).map(e=>e.name || e.textContent.trim().slice(0,30)),
                        dataSaver:document.documentElement.classList.contains('data-saver'),
                        overflow:document.documentElement.scrollWidth>innerWidth,
                        fontTransfers:fontFiles.map(r=>({url:r.name,bytes:r.transferSize})),
                        externalFonts:performance.getEntriesByType('resource').filter(r=>r.name.includes('fonts.google')).map(r=>r.name)};
                })()""")
                assert result['ready'] and not result['wrongControls'] and not result['externalFonts'] and not result['overflow'], (mode,name,width,result)
                if mode == 'slow-data-saver':
                    assert result['dataSaver'], (mode,name,'lost lighter image preference')
                checks.append([mode,name,width])
                print(mode, name, width, 'PASS', 'actual Plus Jakarta Sans', flush=True)
                if mode == 'normal':
                    output=send('Page.captureScreenshot',{'format':'png'})
                    (root/'tmp'/f'brand-font-{name}-{width}.png').write_bytes(base64.b64decode(output['data']))
                if mode != 'no-javascript':
                    evaluate("""(() => {const d=document.createElement('div');d.id='qa-brand-weights';[300,400,600,700].forEach(w=>{const e=document.createElement('span');e.id='qa-weight-'+w;e.style.font=''+w+' 24px \\\"Plus Jakarta Sans\\\"';e.textContent='JCI Carmona 123 ';d.appendChild(e);});document.body.appendChild(d);})()""")
                    send('Runtime.evaluate', {'expression': "document.fonts.ready.then(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))))", 'awaitPromise':True})
                    for weight in [300,400,600,700]:
                        assert any(f['isCustomFont'] and f['familyName']=='Plus Jakarta Sans' for f in rendered_fonts(f'#qa-weight-{weight}')), (weight,name,mode)
        if script_id:
            send('Page.removeScriptToEvaluateOnNewDocument', {'identifier':script_id})
    print(f'PASS: {len(checks)} live/public and synthetic/PMS viewport scenarios, including slow data-saving and JavaScript-disabled loading.',flush=True)
    (root/'tmp'/'brand-font-checks.json').write_text(json.dumps(checks,indent=2))
    ws.close()
finally:
    process.terminate()
    server.shutdown()
'''
exec(compile(source, __file__, 'exec'))
