"""Closed release inventory: reachable module PHP/views/assets, manifest runtime and support files.

This deliberately supports the module's literal imports/view/asset references, not arbitrary
PHP reflection. New dynamic loading must extend this inventory explicitly.
"""
import hashlib
from pathlib import PurePosixPath
import re
import zipfile

# Distribution metadata and licenses are intentional exceptions to runtime loading.
# Translation catalogs are discovered separately, without a list of supported languages.
SUPPORT = {
    'autoload.php', 'latest-version.txt', 'LICENSE', 'composer.json', 'README.md', 'CHANGELOG.md',
    'resources/data/LICENSE-world-countries.txt', 'resources/data/README.md',
}
RUNTIME_SUPPORT = {
    'manifest.json', 'NOTICE.md', 'licenses/CFT-GPL-2.0-or-later.txt',
    'licenses/Pyodide-MPL-2.0.txt', 'licenses/Python-3.14.2.txt',
    'licenses/pyodide-package.json', 'licenses/pyodide-README.md',
    'licenses/gramps-connect/LICENSE', 'licenses/gramps-connect/README.md',
    'licenses/gramps-connect/NOTICE.md',
}


def loaded_files(root):
    """Follow local PHP class names/imports, literal module view names and PHP asset references."""
    classes = {}
    for path in (root / 'src').rglob('*.php'):
        text = path.read_text(encoding='utf-8')
        namespace = re.search(r'^namespace ([^;]+);', text, re.M)
        name = re.search(r'\b(?:class|interface|enum|trait) (\w+)', text)
        if namespace and name:
            classes[namespace[1] + '\\' + name[1]] = path.relative_to(root).as_posix()
    pending = ['module.php']
    selected = set()
    while pending:
        name = pending.pop()
        if name in selected:
            continue
        selected.add(name)
        text = (root / name).read_text(encoding='utf-8')
        namespace = re.search(r'^namespace ([^;]+);', text, re.M)
        for full, path in classes.items():
            same = namespace and full.rsplit('\\', 1)[0] == namespace[1]
            if full in text or (same and re.search(r'\b' + re.escape(full.rsplit('\\', 1)[1]) + r'\b', text)):
                pending.append(path)
        for view in re.findall(r'::([a-z][a-z-]+)', text):
            path = 'resources/views/' + view + '.phtml'
            if (root / path).is_file():
                pending.append(path)
        selected.update('resources/' + asset for asset in re.findall(r"assetUrl\('([^']+)'\)", text))
        selected.update(re.findall(r'resources/data/[\w.-]+\.json', text))
    return selected


def translation_files(root):
    """Include every source, compiled catalog and template, but no editor backup files."""
    return {path.relative_to(root).as_posix() for path in (root / 'resources/lang').iterdir()
            if path.is_file() and path.suffix in {'.po', '.mo', '.pot'}}


def production_files(root, manifest):
    runtime = root / 'resources/runtime'
    expected = set(RUNTIME_SUPPORT)
    for row in manifest['files'].values():
        for representation in [row, *[row[key] for key in ['gzip', 'br'] if key in row]]:
            name = representation['file']
            path = PurePosixPath(name)
            if path.is_absolute() or '..' in path.parts or '\\' in name:
                raise ValueError('Unsafe runtime path: ' + name)
            raw = (runtime / name).read_bytes()
            if len(raw) != representation['bytes'] or hashlib.sha256(raw).hexdigest() != representation['sha256']:
                raise ValueError('Runtime checksum mismatch: ' + name)
            expected.add(name)
    actual = {p.relative_to(runtime).as_posix() for p in runtime.rglob('*')
              if p.is_file() and '__pycache__' not in p.parts and p.suffix != '.pyc'}
    if actual != expected:
        raise ValueError('Unexpected/missing runtime entries: ' + str(sorted(actual ^ expected)))
    names = SUPPORT | translation_files(root) | loaded_files(root) | {'resources/runtime/' + name for name in expected}
    for name in names:
        if not (root / name).is_file():
            raise ValueError('Missing release entry: ' + name)
    return sorted(names)


def verify_archive(target, names):
    """Reject unknown entries (including source-only JS), missing files and duplicate ZIP members."""
    expected = {'hh_contextual_family_tree/' + name for name in names}
    with zipfile.ZipFile(target) as archive:
        actual = set(archive.namelist())
        if actual - expected:
            raise ValueError('Unexpected archive entries: ' + str(sorted(actual - expected)))
        if actual != expected or len(archive.namelist()) != len(expected):
            raise ValueError('Missing or duplicate archive entries')
        if archive.testzip() is not None:
            raise ValueError('Corrupt archive')
