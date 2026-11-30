#!/usr/bin/env python3
"""Cache the public lecture index and attachments using only the official HTTPS host.

The old index exposes a private LAN origin. Never request it: keep the published
storage path on academic.meuc.edu.iq. A missing upstream attachment stays missing.
"""
import argparse
import concurrent.futures
import hashlib
import html
import json
import re
import subprocess
from pathlib import Path
from urllib.parse import quote, unquote, urlsplit

SOURCE = 'https://academic.meuc.edu.iq/showlectures'


def fetch(url, target):
    result = subprocess.run(['curl', '--silent', '--show-error', '--location',
        '--proto', '=https', '--proto-redir', '=https', '--max-time', '90',
        '--max-filesize', '33554432', '--retry', '2', '--output', str(target),
        '--write-out', '%{http_code}', url], capture_output=True, text=True)
    return int(result.stdout or 0), result.returncode


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('directory', type=Path)
    args = parser.parse_args()
    args.directory.mkdir(parents=True, exist_ok=True)
    index = args.directory / 'index.html'
    if not index.exists():
        status, code = fetch(SOURCE, index)
        if status != 200 or code:
            raise RuntimeError('Could not read the public lecture index')
    markup = index.read_text()
    rows = []
    for match in re.finditer(r'<div class="lecture-card" data-entry-id="(\d+)">(.*?)(?=<div class="lecture-card"|<!-- Pagination)', markup, re.S):
        body = match[2]
        text = lambda pattern: html.unescape(re.search(pattern, body, re.S)[1]).strip()
        original = text(r'<a href="([^"]+)"')
        path = unquote(urlsplit(original).path)
        if not re.fullmatch(r'/storage/\d+/[^/]+\.(?:pdf|docx?|pptx?)', path, re.I):
            raise RuntimeError('Unexpected attachment path')
        rows.append({'source_id': int(match[1]), 'sort_order': len(rows) + 1,
            'title_ar': text(r'<h3[^>]*>(.*?)</h3>'),
            'lecturer': re.sub(r'^التدريسي\s+', '', text(r'<p[^>]*class="lecture-teacher"[^>]*>(.*?)</p>')),
            'url': 'https://academic.meuc.edu.iq' + quote(path, safe='/')})
    if not rows or len({r['source_id'] for r in rows}) != len(rows):
        raise RuntimeError('Empty or duplicated lecture index')

    def attachment(row):
        ext = Path(urlsplit(row['url']).path).suffix.lower()
        name = 'lecture-' + str(row['source_id']) + ext
        target = args.directory / name
        status, code = fetch(row['url'], target)
        row['http_status'] = status
        if status == 200 and code == 0:
            data = target.read_bytes()
            valid = (ext == '.pdf' and data.startswith(b'%PDF-')) or (ext in ['.docx', '.pptx'] and data.startswith(b'PK\x03\x04')) or (ext in ['.doc', '.ppt'] and data.startswith(bytes.fromhex('D0CF11E0A1B11AE1')))
            if not valid:
                raise RuntimeError('Unexpected attachment contents: ' + str(row['source_id']))
            row.update(file=name, bytes=len(data), sha256=hashlib.sha256(data).hexdigest())
        else:
            target.unlink(missing_ok=True)
            row['file'] = None
            row['unavailable_reason'] = 'upstream_404' if status == 404 else 'upstream_error'
        print(json.dumps({'id': row['source_id'], 'status': status, 'bytes': row.get('bytes', 0)}), flush=True)
        return row

    with concurrent.futures.ThreadPoolExecutor(max_workers=4) as pool:
        rows = list(pool.map(attachment, rows))
    manifest = {'source': SOURCE, 'index_sha256': hashlib.sha256(index.read_bytes()).hexdigest(), 'lectures': rows}
    (args.directory / 'manifest.json').write_text(json.dumps(manifest, ensure_ascii=False, indent=2) + '\n')
    print(json.dumps({'lectures': len(rows), 'downloaded': sum(bool(r['file']) for r in rows), 'missing': [r['source_id'] for r in rows if not r['file']]}))


if __name__ == '__main__':
    main()
