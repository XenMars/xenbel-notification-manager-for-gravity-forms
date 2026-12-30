"""Build reproducible WordPress packages with Python 3."""
import hashlib
import pathlib
import re
import sys
import zipfile
import datetime

root = pathlib.Path(__file__).resolve().parents[1]
slug = 'xenbel-notification-manager'
version = (root / 'VERSION').read_text().strip()
target = sys.argv[1] if len(sys.argv) == 2 else version
def semver(text):
    if not re.fullmatch(r'(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)', text):
        raise SystemExit('Expected numeric SemVer')
    return tuple(map(int, text.split('.')))
if semver(target) < semver(version) or len(sys.argv) > 2:
    raise SystemExit('Invalid bump')
main = slug + '.php'
for key in ('Requires PHP', 'Requires at least'):
    header = re.search(r'^ \* ' + key + r': (.+)$', (root / main).read_text(), re.M)
    if not header or key + ': ' + header.group(1) not in (root / 'readme.txt').read_text().splitlines():
        raise SystemExit('Inconsistent ' + key)
if not re.fullmatch(r'\d+\.\d+', re.search(r'^ \* Requires at least: (.+)$', (root / main).read_text(), re.M).group(1)):
    raise SystemExit('Use a WordPress major version such as 6.5')
if ' * Text Domain: ' + slug not in (root / main).read_text().splitlines():
    raise SystemExit('Text domain must match the plugin directory')
changes = {}
for name, markers in {
        main: [' * Version: {}\n', "const VERSION = '{}';"],
        'readme.txt': ['Stable tag: {}\n', '== Changelog ==\n\n= {} =\n', '== Upgrade Notice ==\n\n= {} =\n'],
        'CHANGELOG.md': ['## [{}] - ']
}.items():
    path = root / name
    text = path.read_text()
    for marker in markers:
        old = marker.format(version)
        if text.count(old) != 1:
            raise SystemExit('Version mismatch in ' + name)
        if target != version:
            if name == 'CHANGELOG.md':
                text = text.replace('## [Unreleased]', '## [Unreleased]\n\n## [' + target + '] - ' + datetime.date.today().isoformat())
            elif marker.startswith('== '):
                text = text.replace(old, marker.format(target) + '\n= ' + version + ' =\n')
            else:
                text = text.replace(old, marker.format(target))
    changes[path] = text
if target != version:
    for path, text in changes.items():
        path.write_text(text)
    (root / 'VERSION').write_text(target+'\n')
    sys.exit(0)
files = [main, 'LICENSE', 'readme.txt', 'uninstall.php', 'admin.css'] + [
    'includes/'+name+'.php' for name in ('actions','model','screen','views')]
dist = root / 'dist'
dist.mkdir(exist_ok=True)
output = dist / (slug + '-' + version + '.zip')
with zipfile.ZipFile(output, 'w') as package:
    for name in sorted(files):
        path = root / name
        if not path.resolve().is_relative_to(root):
            raise SystemExit('Unsafe input')
        info = zipfile.ZipInfo(slug + '/' + name)
        info.external_attr = 0o100644 << 16
        package.writestr(info, path.read_bytes(), zipfile.ZIP_DEFLATED)
if output.stat().st_size >= 10_000_000:
    raise SystemExit('Package too large')
checksum = hashlib.sha256(output.read_bytes()).hexdigest() + '  ' + output.name
output.with_suffix('.zip.sha256').write_text(checksum+'\n')
print(checksum)
