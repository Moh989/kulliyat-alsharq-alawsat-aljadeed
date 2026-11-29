#!/usr/bin/env python3
"""Authenticate, decrypt, extract, and hash-check a complete MEUC release snapshot."""
from pathlib import Path
import argparse, hashlib, hmac, json, os, shutil, sqlite3, subprocess, tarfile, tempfile

def sha(path):
    value = hashlib.sha256()
    with path.open('rb') as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b''):
            value.update(chunk)
    return value.hexdigest()

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--archive', required=True)
    parser.add_argument('--auth', required=True)
    parser.add_argument('--key-file', required=True)
    parser.add_argument('--destination', required=True)
    args = parser.parse_args()
    cipher = Path(args.archive).resolve()
    auth = json.loads(Path(args.auth).read_text())
    password = Path(args.key_file).read_bytes().strip()
    mac = hmac.new(hashlib.sha256(b'MEUC-BACKUP-AUTH-v1\0' + password).digest(), digestmod='sha256')
    with cipher.open('rb') as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b''):
            mac.update(chunk)
    if not hmac.compare_digest(mac.hexdigest(), auth['hmac_sha256']) or sha(cipher) != auth['sha256']:
        raise RuntimeError('The archive/key did not pass authentication. No files were extracted.')
    destination = Path(args.destination).resolve()
    if destination.exists():
        raise RuntimeError('Choose a new destination; existing website files are never overwritten.')
    destination.parent.mkdir(parents=True, exist_ok=True)
    openssl = '/opt/homebrew/opt/openssl@3/bin/openssl'
    if not Path(openssl).is_file():
        openssl = shutil.which('openssl')
    with tempfile.TemporaryDirectory(prefix='meuc-restore-') as scratch:
        plain = Path(scratch) / 'snapshot.tar.gz'
        subprocess.run([openssl, 'enc', '-d', '-aes-256-cbc', '-pbkdf2', '-iter', str(auth['iterations']), '-md', 'sha256', '-in', str(cipher), '-out', str(plain), '-pass', 'file:' + str(Path(args.key_file).resolve())], check=True)
        with tarfile.open(plain, 'r:gz') as tar:
            tar.extractall(destination, filter='data')
    manifest = json.loads((destination / 'manifest.json').read_text())
    site = destination / 'site'
    checked = 0
    for entry in manifest['entries']:
        path = site / entry['path']
        if entry['type'] == 'file':
            if not path.is_file() or path.stat().st_size != entry['bytes'] or sha(path) != entry['sha256']:
                raise RuntimeError('Restored file mismatch: ' + entry['path'])
            checked += 1
        elif entry['type'] == 'directory' and not path.is_dir():
            raise RuntimeError('Missing restored directory: ' + entry['path'])
        elif entry['type'] == 'symlink' and (not path.is_symlink() or os.readlink(path) != entry['target']):
            raise RuntimeError('Restored link mismatch: ' + entry['path'])
    if checked != manifest['file_count']:
        raise RuntimeError('Restored file count mismatch.')
    with sqlite3.connect('file:' + str(site / 'database/database.sqlite') + '?mode=ro', uri=True) as db:
        if db.execute('PRAGMA integrity_check').fetchone()[0] != 'ok':
            raise RuntimeError('Restored SQLite failed integrity_check.')
    result = {'snapshot': manifest['snapshot'], 'verified_files': checked, 'verified_bytes': manifest['total_bytes'], 'sqlite_integrity': 'ok', 'site': str(site)}
    (destination / 'restore-verification.json').write_text(json.dumps(result, ensure_ascii=False, indent=2) + '\n')
    print(json.dumps(result, ensure_ascii=False))

if __name__ == '__main__':
    main()
