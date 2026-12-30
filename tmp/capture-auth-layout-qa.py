from pathlib import Path
import sys

phase = sys.argv[1] if len(sys.argv) > 1 else 'before'
source = Path(__file__).with_name('capture-task-qa.py').read_text()
source = source[:source.index("    send('Page.enable')")]
source = source.replace('8012', '8017').replace('9335', '9341').replace('chrome-task-qa', 'chrome-auth-layout-qa')
source += '''
    send('Page.enable')
    for width in [1440, 390]:
        send('Emulation.setDeviceMetricsOverride', {'width':width, 'height':1000, 'deviceScaleFactor':1, 'mobile':False})
        for name in ['login', 'register']:
            send('Page.navigate', {'url':'http://127.0.0.1:8000/' + name})
            for _ in range(200):
                if evaluate("document.readyState === 'complete' && !!document.querySelector('h1')"):
                    break
                time.sleep(.2)
            time.sleep(.5)
            output = send('Page.captureScreenshot', {'format':'png', 'captureBeyondViewport':True})
            (root/'tmp'/f'auth-layout-{phase}-{name}-{width}.png').write_bytes(base64.b64decode(output['data']))
            print(name,width,evaluate("JSON.stringify({page:document.documentElement.scrollWidth, viewport:innerWidth, form:document.querySelector('.auth-form-wrap').getBoundingClientRect().width, height:document.documentElement.scrollHeight})"),flush=True)
    ws.close()
finally:
    process.terminate()
    server.shutdown()
'''
exec(compile(source, __file__, 'exec'))
