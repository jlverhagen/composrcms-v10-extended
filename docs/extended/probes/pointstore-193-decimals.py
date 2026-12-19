"""Compare the actual Pointstore quote to a deterministic Decimal oracle."""
import decimal
import json
from pathlib import Path
import random
import subprocess
import sys

root = Path(__file__).resolve().parents[3]
rng = random.Random(193)
rows = [(p, str(rate)) for rate in (3, 8, 40, 100, 200, 201, 1000, 20000)
        for p in range(1, 251)]
rows += [(rng.randint(1, 2147483647), str(decimal.Decimal(rng.randint(100000, 999999999)).scaleb(-rng.randint(0, 6))))
         for _ in range(3000)]
code = r"""
define('POINTSTORE_RACE_FIXTURE', true);
require 'docs/extended/probes/pointstore-to-main-isolated.php';
reset_fixture();
foreach (json_decode(stream_get_contents(STDIN), true) as list($points, $rate)) {
    $quote = pointstore_money_quote($points);
    echo ($quote === null ? '-' : $quote[0]), "\n";
}
"""
run = subprocess.run([sys.argv[1], '-d', 'allow_url_fopen=0', '-d', 'open_basedir=' + str(root),
                      '-r', code, '--', str(root)], cwd=root, check=True,
                     input=json.dumps(rows), text=True, capture_output=True)
values = run.stdout.splitlines()
if run.stderr or len(values) != len(rows):
    raise RuntimeError((run.stderr, len(values)))
for (points, rate), result in zip(rows, values):
    amount = (decimal.Decimal(points) / decimal.Decimal(rate)).quantize(
        decimal.Decimal('0.01'), rounding=decimal.ROUND_HALF_UP)
    if result != str(amount):
        raise ValueError((points, rate, amount, result))
print(sys.argv[1], len(values), 'quotes matched')
