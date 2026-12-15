"""Prepare private W16 probes from the W13 checks, without touching earlier evidence."""
from pathlib import Path
import sys

src = Path(__file__).resolve().parent
out = Path(sys.argv[1])
for name, target in [('upgrade', 'run'), ('verify', 'verify')]:
    code = (src / ('w13-' + name + '.py')).read_text()
    def change(old, new):
        global code
        assert code.count(old) == 1, old
        code = code.replace(old, new)
    change("build/'packages'", "build/'build'")
    change("-quick-w12c'", "-quick-w16'")
    if name == 'upgrade':
        change('pre=d.parents[1]/d.name', "pre=d.parents[1]/('fresh-roles-'+v+'-quick-w12c')")
        change('e83d87777c2c215ff6f9ff07f40eb71db0f0ff47adf76773ba10163d15d0e3e2',
               '50531752cf29f7dbdfd7a849530afe7c20216ed14b4bc7f70225dfadf192d6a1')
    else:
        change('pre=w/n', "pre=w/f'fresh-roles-{v}-quick-w12c'")
        change("r=w/'upgrade31'", "r=build/'upgrade31'")
        start = code.index("    if v=='85' and 'Traceback' in log:")
        end = code.index("        assert log.endswith('W13 PASS '", start)
        code = code[:start] + code[end+4:]
    compile(code, target, 'exec')
    with (out / (target + '.py')).open('x') as f:
        f.write(code)
