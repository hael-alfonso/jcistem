import json
import urllib.error
import urllib.request
from html.parser import HTMLParser
from urllib.parse import urljoin, urlsplit


class Links(HTMLParser):
    def __init__(self):
        super().__init__()
        self.assets = set()

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag in ('script', 'img', 'source') and attrs.get('src'):
            self.assets.add(attrs['src'])
        if tag == 'link' and attrs.get('rel') in ('stylesheet', 'preload', 'icon'):
            self.assets.add(attrs.get('href', ''))


base = 'http://127.0.0.1:8000'
paths = ['/', '/login', '/register', '/forgot-password', '/activities', '/get-involved',
         '/partners', '/our-chapter', '/contact', '/up',
         '/workspaces/604b78a5-0666-4a3a-96f1-8982c3a320ce/projects',
         '/workspaces/604b78a5-0666-4a3a-96f1-8982c3a320ce/tasks?mine=0']
failures = []
assets = set()
for path in paths:
    try:
        with urllib.request.urlopen(base + path, timeout=60) as response:
            body = response.read().decode('utf-8', errors='replace')
            parser = Links()
            parser.feed(body)
            assets.update(urljoin(response.url, asset) for asset in parser.assets if asset)
            print(json.dumps({'path': path, 'status': response.status,
                              'redirected_to': urlsplit(response.url).path}), flush=True)
    except Exception as error:
        failures.append({'path': path, 'error': str(error)})

for asset in sorted(assets):
    if urlsplit(asset).netloc != '127.0.0.1:8000':
        continue
    try:
        request = urllib.request.Request(asset, method='HEAD')
        with urllib.request.urlopen(request, timeout=40) as response:
            if response.status != 200:
                failures.append({'asset': asset, 'status': response.status})
    except Exception as error:
        failures.append({'asset': asset, 'error': str(error)})

print(json.dumps({'assets_checked': len(assets), 'failures': failures}), flush=True)
raise SystemExit(bool(failures))
