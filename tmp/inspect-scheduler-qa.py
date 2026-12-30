import ctypes
import json
import subprocess
import xml.etree.ElementTree as ET

print('Elevated:', bool(ctypes.windll.shell32.IsUserAnAdmin()), flush=True)
namespace = {'t': 'http://schemas.microsoft.com/windows/2004/02/mit/task'}
for task in ['JCISTEM Laravel Scheduler', 'JCISTEM Project Archive', 'JCISTEM PMS Reminders']:
    result = subprocess.run(['schtasks', '/Query', '/TN', task, '/XML'], capture_output=True, text=True, timeout=30)
    if result.returncode:
        print(task, result.stderr.strip(), flush=True)
        continue
    root = ET.fromstring(result.stdout)
    values = {path: root.findtext('t:' + path.replace('/', '/t:'), namespaces=namespace)
              for path in ['Actions/Exec/Command', 'Actions/Exec/Arguments', 'Actions/Exec/WorkingDirectory',
                           'Principals/Principal/LogonType', 'Settings/Enabled']}
    print(task, json.dumps(values), flush=True)
