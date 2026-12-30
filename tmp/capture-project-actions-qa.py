"""Use the existing isolated screenshot harness with project fixtures."""
from pathlib import Path
import sys

widths = [int(value) for value in sys.argv[1:]] or [1920, 1536, 1440, 1401, 1024, 700, 390, 320]

source = Path(__file__).with_name('capture-task-qa.py').read_text()
source = source[:source.index("    send('Page.enable')")]
source = source.replace('8012', '8013').replace('9335', '9336').replace('chrome-task-qa', 'chrome-project-actions-qa')
source += '''
    send('Page.enable')
    checks = []
    for width in widths:
        send('Emulation.setDeviceMetricsOverride', {'width': width, 'height': 1200, 'deviceScaleFactor': 1, 'mobile': False})
        for folder in ['cancelled', 'active', 'completed', 'removed']:
            send('Page.navigate', {'url': f'http://127.0.0.1:8013/project-actions-{folder}-qa.html'})
            for _ in range(80):
                if evaluate('document.readyState') == 'complete' and evaluate("!!document.querySelector('.project-table-actions')"):
                    break
                time.sleep(.15)
            time.sleep(.3)
            result = evaluate("""(() => {
                const rows = [...document.querySelectorAll('.project-table-actions')].map(group => {
                    const cell = group.closest('td').getBoundingClientRect();
                    const buttons = [...group.querySelectorAll('.project-table-action')].map(button => {
                        const r = button.getBoundingClientRect();
                        return {text:button.innerText.trim(), top:r.top, bottom:r.bottom, left:r.left, right:r.right, height:r.height};
                    });
                    return {horizontal:buttons.every(b => Math.abs(b.top - buttons[0].top) < 1),
                        fits:buttons.every(b => b.left >= cell.left - 1 && b.right <= cell.right + 1), buttons};
                });
                return {overflow:document.documentElement.scrollWidth > innerWidth, rows};
            })()""")
            print(width, folder, 'PASS' if not result['overflow'] and all(r['horizontal'] and r['fits'] for r in result['rows']) else json.dumps(result), flush=True)
            checks.append(not result['overflow'] and all(r['horizontal'] and r['fits'] for r in result['rows']))
            if folder == 'cancelled' and width in [1920, 390, 320]:
                evaluate("document.querySelector('.project-table').scrollIntoView({block:'start'})")
                time.sleep(.2)
                output = send('Page.captureScreenshot', {'format': 'png'})
                (root / 'tmp' / f'project-actions-{width}.png').write_bytes(base64.b64decode(output['data']))
    send('Emulation.setDeviceMetricsOverride', {'width': 1920, 'height': 1200, 'deviceScaleFactor': 1, 'mobile': False})
    send('Page.navigate', {'url': 'http://127.0.0.1:8013/project-actions-active-qa.html'})
    time.sleep(1)
    print('Cancel modal opens:', evaluate("document.querySelector('[data-project-dialog-open]').click(); document.querySelector('dialog[id^=project-cancel-dialog]').open"), flush=True)
    evaluate("document.querySelector('dialog[id^=project-cancel-dialog]').close(); document.body.classList.replace('workspace-theme-light','workspace-theme-dark'); document.querySelector('.project-table').scrollIntoView({block:'start'})")
    time.sleep(.3)
    output = send('Page.captureScreenshot', {'format': 'png'})
    (root / 'tmp' / 'project-actions-dark.png').write_bytes(base64.b64decode(output['data']))
    assert all(checks), 'Some project controls wrapped or overflowed'
    print(f'PASS: {len(checks)} viewport/folder combinations', flush=True)
    ws.close()
finally:
    process.terminate()
    server.shutdown()
'''
exec(compile(source, str(__file__), 'exec'))
