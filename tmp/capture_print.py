import base64
import json
import subprocess
import time
import urllib.request
from pathlib import Path

import websocket

root = Path(__file__).resolve().parents[1]
chrome = Path(r'C:\Program Files\Google\Chrome\Application\chrome.exe')
process = subprocess.Popen([
    str(chrome), '--headless=new', '--disable-gpu', '--no-sandbox',
    '--allow-file-access-from-files', '--remote-allow-origins=*',
    '--remote-debugging-port=9333',
    f'--user-data-dir={root / "tmp" / "chrome-report-cdp"}',
    'about:blank',
], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
   creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0))
try:
    for _ in range(50):
        try:
            pages = json.load(urllib.request.urlopen('http://127.0.0.1:9333/json', timeout=1))
            break
        except Exception:
            time.sleep(.2)
    else:
        raise RuntimeError('Chrome debugging port did not open')
    page = next(p for p in pages if p['type'] == 'page')
    ws = websocket.create_connection(page['webSocketDebuggerUrl'], timeout=10, origin='http://localhost')
    next_id = 0

    def send(method, params=None):
        global next_id
        next_id += 1
        ws.send(json.dumps({'id': next_id, 'method': method, 'params': params or {}}))
        while True:
            message = json.loads(ws.recv())
            if message.get('id') == next_id:
                if 'error' in message:
                    raise RuntimeError(message['error'])
                return message.get('result', {})

    send('Page.enable')
    send('Emulation.setDeviceMetricsOverride', {'width': 1400, 'height': 1200, 'deviceScaleFactor': 1, 'mobile': False})
    send('Emulation.setEmulatedMedia', {'media': 'print'})
    send('Page.navigate', {'url': (root / 'tmp' / 'completion-report-static.html').as_uri()})
    time.sleep(2)
    output = send('Page.captureScreenshot', {'format': 'png', 'captureBeyondViewport': True})
    (root / 'tmp' / 'completion-report-print-layout.png').write_bytes(base64.b64decode(output['data']))
    ws.close()
finally:
    process.terminate()
