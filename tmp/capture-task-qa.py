import base64
import http.server
import json
import subprocess
import threading
import time
import urllib.request
from pathlib import Path

import websocket

root = Path(__file__).resolve().parents[1]


class Handler(http.server.SimpleHTTPRequestHandler):
    def translate_path(self, path):
        from urllib.parse import unquote, urlsplit
        route = unquote(urlsplit(path).path)
        base = root / 'public' if route.startswith('/assets/') else root / 'tmp'
        target = (base / route.lstrip('/')).resolve()
        return str(target if target.is_relative_to(base.resolve()) else base / 'missing')

    def log_message(self, *args):
        pass

    def end_headers(self):
        self.send_header('Cache-Control', 'no-store')
        super().end_headers()


server = http.server.ThreadingHTTPServer(('127.0.0.1', 8012), Handler)
threading.Thread(target=server.serve_forever, daemon=True).start()
process = subprocess.Popen([
    r'C:\Program Files\Google\Chrome\Application\chrome.exe', '--headless=new', '--disable-gpu',
    '--no-sandbox', '--remote-allow-origins=*', '--remote-debugging-port=9335',
    f'--user-data-dir={root / "tmp" / "chrome-task-qa"}', 'about:blank',
], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
    creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0))
try:
    for _ in range(100):
        try:
            pages = json.load(urllib.request.urlopen('http://127.0.0.1:9335/json', timeout=2))
            break
        except Exception:
            time.sleep(.3)
    else:
        raise RuntimeError('Chrome did not become available')
    page = next(item for item in pages if item['type'] == 'page')
    ws = websocket.create_connection(page['webSocketDebuggerUrl'], timeout=30, origin='http://localhost')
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

    def evaluate(expression):
        return send('Runtime.evaluate', {'expression': expression, 'returnByValue': True})['result'].get('value')

    send('Page.enable')
    for width in [1440, 1024, 390]:
        send('Emulation.setDeviceMetricsOverride', {'width': width, 'height': 1100, 'deviceScaleFactor': 1, 'mobile': False})
        send('Page.navigate', {'url': 'http://127.0.0.1:8012/task-ui-qa.html'})
        for _ in range(40):
            if evaluate('document.readyState') == 'complete':
                break
            time.sleep(.25)
        time.sleep(1)
        print(width, evaluate("JSON.stringify({viewport:innerWidth, width:document.documentElement.scrollWidth, filters:getComputedStyle(document.querySelector('.task-toolbar')).display, columns:getComputedStyle(document.querySelector('.task-toolbar')).gridTemplateColumns})"), flush=True)
        output = send('Page.captureScreenshot', {'format': 'png', 'captureBeyondViewport': True})
        (root / 'tmp' / f'tasks-{width}.png').write_bytes(base64.b64decode(output['data']))
    print('Preview modal:', evaluate("document.querySelector('[data-task-preview]').click(); document.querySelector('#task-preview-dialog').open"), flush=True)
    send('Emulation.setDeviceMetricsOverride', {'width': 1440, 'height': 1100, 'deviceScaleFactor': 1, 'mobile': False})
    evaluate("document.querySelector('#task-preview-dialog').close(); document.body.classList.replace('workspace-theme-light','workspace-theme-dark'); window.scrollTo(0,0)")
    time.sleep(.5)
    output = send('Page.captureScreenshot', {'format': 'png', 'captureBeyondViewport': True})
    (root / 'tmp' / 'tasks-dark.png').write_bytes(base64.b64decode(output['data']))
    evaluate("document.querySelector('[data-task-preview]').click()")
    output = send('Page.captureScreenshot', {'format': 'png'})
    (root / 'tmp' / 'tasks-preview-dark.png').write_bytes(base64.b64decode(output['data']))
    ws.close()
finally:
    process.terminate()
    server.shutdown()
