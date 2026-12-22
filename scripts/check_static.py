"""Static package/fixture checks. Does not execute PHP or replace PHPUnit."""
from pathlib import Path
import csv
import json
import re
import xml.etree.ElementTree as ET
from decimal import Decimal
from datetime import date

from openpyxl import load_workbook

ROOT = Path(__file__).resolve().parents[1]
header = ['reference', 'recipient_tin', 'recipient_name', 'payment_date', 'gross_amount', 'withheld_amount', 'currency']
checks = []
def ok(name): checks.append(name); print('PASS', name)
def read(path): return (ROOT/path).read_text()

manifest = json.loads(read('composer.json'))
assert manifest['require']['laravel/framework'] == '^12.0'
assert manifest['autoload']['psr-4']['App\\'] == 'app/'
ET.fromstring(read('phpunit.xml'))
ok('Composer JSON, autoload mapping, PHPUnit XML parse')

for name in ['schedule-d-template', 'schedule-d-valid', 'schedule-d-invalid']:
    with (ROOT/'samples'/f'{name}.csv').open(newline='') as f:
        rows = list(csv.reader(f))
    workbook = load_workbook(ROOT/'samples'/f'{name}.xlsx', read_only=True, data_only=False)
    spreadsheet_rows = [list(row) for row in workbook.active.iter_rows(values_only=True)]
    assert rows == spreadsheet_rows
    assert rows[0] == header
    workbook.close()
ok('Three CSV / XLSX fixture pairs match exactly, headers aligned')
with (ROOT/'samples/schedule-d-valid.csv').open(newline='') as f:
    records = list(csv.DictReader(f))
assert len(records) == 4
assert len({r['reference'] for r in records}) == 4
for row in records:
    assert row['recipient_tin'].startswith('00') and row['recipient_tin'].isdigit()
    assert date.fromisoformat(row['payment_date'])
    gross, withheld = Decimal(row['gross_amount']), Decimal(row['withheld_amount'])
    assert gross > 0 and 0 <= withheld <= gross
    assert row['currency'] in ('ETB','USD')
ok('Valid fixture has four unique synthetic records, leading zeros and consistent amounts')
with (ROOT/'samples/schedule-d-invalid.csv').open(newline='') as f:
    invalid = list(csv.DictReader(f))
assert Decimal(invalid[0]['withheld_amount']) > Decimal(invalid[0]['gross_amount'])
assert not invalid[1]['recipient_tin'].isdigit()
assert invalid[1]['currency'] not in ('ETB','USD')
wb = load_workbook(ROOT/'samples/schedule-d-formula.xlsx', read_only=True, data_only=False)
assert wb.active['C2'].data_type == 'f'
wb.close()
wb = load_workbook(ROOT/'samples/schedule-d-multiple-sheets.xlsx', read_only=True)
assert len(wb.sheetnames) == 2
wb.close()
ok('Invalid fixture, formula cell, and multi-sheet fixture contain intended negative conditions')
contract = read('app/Support/ScheduleDFields.php')
form = read('resources/views/scheduleD/form.blade.php')
for field in header:
    assert f"'{field}'" in contract
    assert f'name="{field}"' in form
ok('All seven fields in validation contract and Blade form')
controller = read('app/Http/Controllers/ScheduleDController.php')
for method in ['index','create','store','show','edit','update','destroy','template','importScheduleD']:
    assert re.search(r'public function '+method+r'\(',controller)
routes = read('routes/schedule-d.php')
assert "Route::resource('schedule-d'" in routes
assert routes.index("'schedule-d/template'") < routes.index("Route::resource")
assert routes.index("'schedule-d/import'") < routes.index("Route::resource")
allowed = {'schedule-d.'+method for method in ['index','create','store','show','edit','update','destroy','template','import']} | {'login','login.store','logout'}
for p in (ROOT/'resources/views/scheduleD').glob('*.blade.php'):
    for r in re.findall(r"route\('([^']+)'",p.read_text()):
        assert r in allowed, (p,r)
ok('Controller resource actions and view route references matched statically')
schema = read('database/migrations/2026_12_21_000001_create_schedule_ds_table.php')
model = read('app/Models/ScheduleD.php')
for f in ['reference','recipient_tin','recipient_name','payment_date','gross_minor','withheld_minor','currency']:
    assert f"'{f}'" in schema and f"'{f}'" in model
assert "unique(['customer_id', 'reference'])" in schema
assert '$this->customerId($request)' in controller
assert 'DB::transaction' in read('app/Imports/ScheduleDImport.php')
assert 'finally' in controller and "'schedule-d-imports'" in controller
ok('Model/migration names, composite uniqueness, customer scope, transactions and cleanup present')
for line in read('integration/overlay-manifest.txt').splitlines():
    assert (ROOT/line).is_file(), line
ok('All selective legacy integration manifest paths exist')
for path in ROOT.rglob('*'):
    if path.is_file():
        assert path.name != '.env'
        assert not any(x in path.parts for x in ('vendor','node_modules','.git'))
        assert path.suffix not in ('.sqlite','.log','.rar','.pdf')
ok('Deliverable excludes original environment, dependencies, databases, logs and source archive')
for ref in re.findall(r'\]\(([^)]+)\)',read('README.md')):
    if not re.match(r'https?://',ref):
        assert (ROOT/ref).exists(), ref
ok('README local links and preview images exist')
print(f'{len(checks)} static checks passed. PHP execution, dependency resolution and runtime tests NOT performed.')
