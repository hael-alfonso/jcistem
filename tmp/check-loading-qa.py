import json
import time
import urllib.request

for path in ['/login', '/', '/login', '/', '/assets/css/chapter-bundle.php']:
    request = urllib.request.Request('http://127.0.0.1:8000' + path, headers={'Accept-Encoding': 'gzip'})
    started = time.monotonic()
    with urllib.request.urlopen(request, timeout=40) as response:
        body = response.read()
        print(json.dumps({'path': path, 'status': response.status, 'seconds': round(time.monotonic() - started, 3),
            'transfer_bytes': len(body), 'encoding': response.headers.get('Content-Encoding'),
            'cache_control': response.headers.get('Cache-Control'), 'etag': response.headers.get('ETag')}), flush=True)
