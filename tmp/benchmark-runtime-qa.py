import json
import subprocess
import time
import urllib.request
from pathlib import Path

root = Path(__file__).resolve().parents[1]
process = subprocess.Popen([
    r'C:\xampp\php\php.exe', '-d', 'opcache.enable_cli=1', '-d', 'opcache.validate_timestamps=1',
    '-d', 'opcache.revalidate_freq=0', '-S', '127.0.0.1:8016', '-t', str(root / 'public'),
    str(root / 'tmp' / 'runtime-qa-router.php'),
], cwd=root, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
    creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0))
try:
    for _ in range(40):
        try:
            with urllib.request.urlopen('http://127.0.0.1:8016/__runtime_qa', timeout=2) as response:
                print('Runtime:', response.read().decode(), flush=True)
            break
        except Exception:
            time.sleep(.25)
    else:
        raise RuntimeError('Preview server did not start')
    for path in ['/login', '/login', '/', '/']:
        start = time.monotonic()
        with urllib.request.urlopen('http://127.0.0.1:8016' + path, timeout=60) as response:
            body = response.read()
            print(json.dumps({'path': path, 'status': response.status, 'seconds': round(time.monotonic() - start, 3), 'bytes': len(body)}), flush=True)
    with urllib.request.urlopen('http://127.0.0.1:8016/__runtime_qa', timeout=3) as response:
        print('Runtime:', response.read().decode(), flush=True)
finally:
    process.terminate()
