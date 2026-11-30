#!/usr/bin/env python3
"""Freeze all website files and a consistent SQLite backup; encrypt a complete release artifact."""
from pathlib import Path
from datetime import datetime, timezone
from zoneinfo import ZoneInfo
import argparse, hashlib, hmac, json, os, secrets, shutil, sqlite3, subprocess, tarfile

ROOT = Path(__file__).resolve().parent.parent
LOCAL_ONLY = {'.git', '.github-backup-private'}

def digest(path):
    result = hashlib.sha256()
    with path.open('rb') as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b''):
            result.update(chunk)
    return result.hexdigest()

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--output', required=True)
    args = parser.parse_args()
    output = Path(args.output).resolve()
    if output.parent != Path('/private/tmp') or not output.name.startswith('meuc-github-export-'):
        raise RuntimeError('Export must use a new task directory under /private/tmp.')
    if output.exists() or not (ROOT / '.meuc-local-design').is_file():
        raise RuntimeError('An unused export directory and marked local website are required.')
    snapshot = 'full-site-' + datetime.now(ZoneInfo('Asia/Baghdad')).strftime('%Y%m%d-%H%M%S')
    output.mkdir(mode=0o700)
    site = output / 'site'
    site.mkdir()
    (output / '.meuc-github-export').write_text(str(ROOT))
    copied = 0
    for directory, dirs, files in os.walk(ROOT, followlinks=False):
        here = Path(directory)
        if here == ROOT:
            dirs[:] = [name for name in dirs if name not in LOCAL_ONLY]
        relative = here.relative_to(ROOT)
        target = site / relative
        target.mkdir(parents=True, exist_ok=True)
        shutil.copystat(here, target)
        for name in list(dirs):
            source = here / name
            if source.is_symlink():
                (target / name).symlink_to(os.readlink(source), target_is_directory=True)
                dirs.remove(name)
        for name in files:
            source = here / name
            destination = target / name
            rel = source.relative_to(ROOT).as_posix()
            if rel in {'database/database.sqlite', 'database/database.sqlite-wal', 'database/database.sqlite-shm', 'database/database.sqlite-journal'}:
                continue
            if source.is_symlink():
                destination.symlink_to(os.readlink(source))
                continue
            for attempt in range(3):
                before = source.stat()
                shutil.copy2(source, destination)
                after = source.stat()
                if before.st_size == after.st_size and before.st_mtime_ns == after.st_mtime_ns:
                    break
            else:
                raise RuntimeError('File remained busy during snapshot: ' + rel)
            copied += 1
            if copied % 4000 == 0:
                print('Copied', copied, 'files', flush=True)
    database = site / 'database/database.sqlite'
    with sqlite3.connect(ROOT / 'database/database.sqlite') as source, sqlite3.connect(database) as destination:
        source.backup(destination)
        if destination.execute('PRAGMA integrity_check').fetchone()[0] != 'ok':
            raise RuntimeError('SQLite integrity check failed.')
    shutil.copystat(ROOT / 'database/database.sqlite', database)
    entries = []
    for path in sorted(site.rglob('*')):
        rel = path.relative_to(site).as_posix()
        if path.is_symlink():
            entries.append({'path': rel, 'type': 'symlink', 'target': os.readlink(path)})
        elif path.is_dir():
            entries.append({'path': rel, 'type': 'directory', 'mode': path.stat().st_mode & 0o777})
        else:
            entries.append({'path': rel, 'type': 'file', 'bytes': path.stat().st_size, 'sha256': digest(path), 'mode': path.stat().st_mode & 0o777})
    files = [entry for entry in entries if entry['type'] == 'file']
    manifest = {'snapshot': snapshot, 'captured_at_utc': datetime.now(timezone.utc).isoformat(), 'source': str(ROOT),
                'file_count': len(files), 'total_bytes': sum(entry['bytes'] for entry in files),
                'excluded_delivery_metadata': sorted(LOCAL_ONLY), 'sqlite_snapshot': 'SQLite online backup, integrity_check=ok', 'entries': entries}
    manifest_path = output / (snapshot + '.manifest.json')
    manifest_path.write_text(json.dumps(manifest, ensure_ascii=False, indent=2) + '\n')
    print('Snapshot complete:', len(files), 'files,', manifest['total_bytes'], 'bytes', flush=True)
    archive = output / (snapshot + '.tar.gz')
    with tarfile.open(archive, 'w:gz', compresslevel=4) as tar:
        tar.add(site, arcname='site')
        tar.add(manifest_path, arcname='manifest.json')
    print('Archive compressed:', archive.stat().st_size, 'bytes', flush=True)
    key_dir = ROOT / '.github-backup-private'
    key_dir.mkdir(mode=0o700, exist_ok=True)
    os.chmod(key_dir, 0o700)
    key_path = key_dir / (snapshot + '.key')
    fd = os.open(key_path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    password = secrets.token_urlsafe(48).encode()
    with os.fdopen(fd, 'wb') as stream:
        stream.write(password + b'\n')
    cipher = output / (snapshot + '.tar.gz.enc')
    openssl = '/opt/homebrew/opt/openssl@3/bin/openssl'
    if not Path(openssl).is_file():
        openssl = shutil.which('openssl')
    subprocess.run([openssl, 'enc', '-aes-256-cbc', '-pbkdf2', '-iter', '600000', '-md', 'sha256', '-salt', '-in', str(archive), '-out', str(cipher), '-pass', 'file:' + str(key_path)], check=True)
    mac = hmac.new(hashlib.sha256(b'MEUC-BACKUP-AUTH-v1\0' + password).digest(), digestmod='sha256')
    with cipher.open('rb') as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b''):
            mac.update(chunk)
    auth = {'archive': cipher.name, 'bytes': cipher.stat().st_size, 'sha256': digest(cipher), 'hmac_sha256': mac.hexdigest(),
            'encryption': 'AES-256-CBC', 'kdf': 'PBKDF2-HMAC-SHA256', 'iterations': 600000, 'authentication': 'HMAC-SHA256; domain-separated key'}
    auth_path = output / (snapshot + '.auth.json')
    auth_path.write_text(json.dumps(auth, indent=2) + '\n')
    if cipher.stat().st_size >= 2 * 1024**3:
        raise RuntimeError('Encrypted archive requires release asset splitting.')
    checksums = output / 'SHA256SUMS'
    checksums.write_text(''.join(digest(path) + '  ' + path.name + '\n' for path in [cipher, manifest_path, auth_path]))
    archive.unlink()
    state = {'snapshot': snapshot, 'output': str(output), 'site': str(site), 'key_file': str(key_path),
             'archive': str(cipher), 'manifest': str(manifest_path), 'authentication': str(auth_path), 'checksums': str(checksums),
             'files': len(files), 'bytes': manifest['total_bytes'], 'encrypted_bytes': cipher.stat().st_size}
    (ROOT / 'storage/app/github-backup-state.json').write_text(json.dumps(state, ensure_ascii=False, indent=2) + '\n')
    print(json.dumps({key: value for key, value in state.items() if key != 'key_file'}, ensure_ascii=False), flush=True)

if __name__ == '__main__':
    main()
