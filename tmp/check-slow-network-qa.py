"""Read-only browser loading checks against the live public/login pages."""
import json
import subprocess
import time
import urllib.request
from pathlib import Path
import websocket

root = Path(__file__).resolve().parents[1]
process = subprocess.Popen([
    r'C:\Program Files\Google\Chrome\Application\chrome.exe', '--headless=new', '--disable-gpu',
    '--no-sandbox', '--remote-allow-origins=*', '--remote-debugging-port=9337',
    f'--user-data-dir={root / "tmp" / "chrome-loading-qa"}', 'about:blank',
], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
    creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0))
try:
    for _ in range(100):
        try:
            pages = json.load(urllib.request.urlopen('http://127.0.0.1:9337/json', timeout=2))
            break
        except Exception:
            time.sleep(.2)
    else:
        raise RuntimeError('Chrome did not start')
    page = next(item for item in pages if item['type'] == 'page')
    ws = websocket.create_connection(page['webSocketDebuggerUrl'], timeout=60, origin='http://localhost')
    next_id = 0
    failed = []

    def send(method, params=None):
        global next_id
        next_id += 1
        ws.send(json.dumps({'id': next_id, 'method': method, 'params': params or {}}))
        while True:
            message = json.loads(ws.recv())
            if message.get('method') == 'Network.loadingFailed' and not message['params'].get('canceled'):
                failed.append(message['params']['errorText'])
            if message.get('id') == next_id:
                if 'error' in message:
                    raise RuntimeError(message['error'])
                return message.get('result', {})

    def evaluate(expression):
        return send('Runtime.evaluate', {'expression': expression, 'returnByValue': True})['result'].get('value')

    send('Page.enable')
    send('Network.enable')
    send('Network.clearBrowserCache')
    send('Network.emulateNetworkConditions', {'offline': False, 'latency': 150,
        'downloadThroughput': 125000, 'uploadThroughput': 125000, 'connectionType': 'cellular3g'})
    send('Emulation.setDeviceMetricsOverride', {'width': 1440, 'height': 900, 'deviceScaleFactor': 1, 'mobile': False})
    send('Page.addScriptToEvaluateOnNewDocument', {'source': "Object.defineProperty(navigator,'connection',{value:{downlink:1,effectiveType:'3g',saveData:false}})"})
    output = []
    workspace = '/workspaces/604b78a5-0666-4a3a-96f1-8982c3a320ce'
    for path in [workspace + '/login', workspace, workspace + '/login']:
        failed.clear()
        send('Page.navigate', {'url': 'http://127.0.0.1:8000' + path})
        for _ in range(240):
            if evaluate('document.readyState') == 'complete' and evaluate('location.pathname') == path:
                break
            time.sleep(.2)
        time.sleep(1)
        result = evaluate("""(() => {
            const n = performance.getEntriesByType('navigation')[0];
            const p = performance.getEntriesByName('first-contentful-paint')[0];
            return {path:location.pathname, status:n.responseStatus, ttfb_ms:Math.round(n.responseStart),
                fcp_ms:p ? Math.round(p.startTime) : null, load_ms:Math.round(n.loadEventEnd),
                transfer_bytes:n.transferSize + performance.getEntriesByType('resource').reduce((s,r)=>s+r.transferSize,0),
                requests:performance.getEntriesByType('resource').length + 1,
                external_resources:performance.getEntriesByType('resource').filter(r=>!r.name.startsWith(location.origin)).map(r=>r.name),
                overflow:document.documentElement.scrollWidth > innerWidth};
        })()""")
        result['failed_requests'] = failed.copy()
        output.append(result)
        print(json.dumps(result), flush=True)
    (root / 'tmp' / 'slow-network-results.json').write_text(json.dumps(output, indent=2))
    ws.close()
finally:
    process.terminate()
