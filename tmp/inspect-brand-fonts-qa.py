from pathlib import Path
import subprocess
import sys
import types

# Use Node's bundled Brotli decoder to inspect the local WOFF2 files.
sys.modules['brotli'] = types.SimpleNamespace(decompress=lambda data: subprocess.run(
    ['node', '-e', 'const z=require("node:zlib");let b=[];process.stdin.on("data",c=>b.push(c));process.stdin.on("end",()=>process.stdout.write(z.brotliDecompressSync(Buffer.concat(b))));'],
    input=data, stdout=subprocess.PIPE, check=True).stdout)
from fontTools.ttLib import TTFont

for path in Path('public/assets/fonts').glob('*.woff2'):
    font = TTFont(path)
    print(path.name, [(r.nameID, r.toUnicode()) for r in font['name'].names if r.nameID in (1, 2, 6) and r.platformID == 3])
    print('Axes:', [(a.axisTag, a.minValue, a.maxValue) for a in font['fvar'].axes] if 'fvar' in font else 'STATIC')
    print('Weight:', font['OS/2'].usWeightClass)
