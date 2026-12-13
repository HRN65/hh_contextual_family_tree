"""Inspect the four PDFs from tests/browser/print-pdf.cjs (development dependency: pypdf)."""
import json
from pathlib import Path
import sys
import unicodedata

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / 'build/pdf-tools'))
from pypdf import PdfReader
from pypdf.generic import ContentStream

folder = ROOT / 'build/issue25'
cases = json.loads((folder / 'pdf-cases.json').read_text(encoding='utf-8'))
results = []
normalize = lambda text: ''.join(unicodedata.normalize('NFKC', text).split())
for case in cases:
    reader = PdfReader(folder / case['file'])
    assert len(reader.pages) == 1, (case['file'], 'must fit on a single page')
    page = reader.pages[0]
    width, height = float(page.mediabox.width), float(page.mediabox.height)
    expected = (841.89, 595.28) if case['format'] == 'A4 landscape' else (595.28, 419.53)
    assert all(abs(a - b) < 1 for a, b in zip((width, height), expected)), case['file']
    baselines = []

    def position(text, cm, tm, font, size):
        if text.strip():
            baselines.append((cm[0] * tm[4] + cm[2] * tm[5] + cm[4],
                              cm[1] * tm[4] + cm[3] * tm[5] + cm[5]))

    text = page.extract_text(visitor_text=position)
    for value in ['Kontext-Familienbaum', 'Fiktiver Prüfbaum – Großfamilie', 'Borges, J. (2019)',
                  '10.1177/1473871619845095', *case['requiredText']]:
        assert normalize(value) in normalize(text), (case['file'], value)
    assert baselines and all(0 <= x <= width and 0 <= y <= height for x, y in baselines), case['file']
    assert len(page.images) == 0, (case['file'], 'must not rasterize chart or legend')
    operations = ContentStream(page.get_contents(), reader).operations
    paths = sum(operator in (b'm', b'l', b'c', b're') for _, operator in operations)
    assert paths > 0, (case['file'], 'vector paths missing')
    fonts = []
    for ref in page['/Resources']['/Font'].values():
        font = ref.get_object()
        for descendant in font.get('/DescendantFonts', [font]):
            descendant = descendant.get_object()
            descriptor = descendant.get('/FontDescriptor')
            assert descriptor, (case['file'], 'font descriptor missing')
            descriptor = descriptor.get_object()
            assert any(key in descriptor for key in ['/FontFile', '/FontFile2', '/FontFile3']), case['file']
        fonts.append(str(font.get('/BaseFont')))
    assert fonts, (case['file'], 'no embedded text fonts')
    results.append({**case, 'pages': 1, 'pagePoints': [width, height], 'embeddedFonts': fonts,
                    'textExtractable': True, 'textBaselinesInsidePage': True,
                    'vectorPathOperations': paths, 'rasterImages': 0})
print(json.dumps(results, ensure_ascii=False, indent=2))
(folder / 'pdf-results.json').write_text(json.dumps(results, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
