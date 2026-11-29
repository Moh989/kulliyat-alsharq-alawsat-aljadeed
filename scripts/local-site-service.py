#!/usr/bin/env python3
"""Manage this checkout's macOS launch agent without touching other MEUC services."""
import argparse
import json
import os
from pathlib import Path
import plistlib
import re
import shutil
import subprocess
import sys
import urllib.request

ROOT = Path(__file__).resolve().parent.parent
LABEL = 'local.meuc.redesign.web'
DOMAIN = f'gui/{os.getuid()}'
SERVICE = f'{DOMAIN}/{LABEL}'
TARGET = Path.home() / 'Library/LaunchAgents' / f'{LABEL}.plist'
STAGED = ROOT / 'scripts/launchd' / f'{LABEL}.plist'
LOGS = ROOT / 'storage/logs/services'
PHP = Path('/opt/homebrew/bin/php')


def run(*args, check=True):
    return subprocess.run(list(args), text=True, capture_output=True, check=check)


def validate_workspace():
    values = {}
    for line in (ROOT / '.env').read_text().splitlines():
        if '=' in line and not line.lstrip().startswith('#'):
            key, value = line.split('=', 1)
            values[key.strip()] = value.strip().strip('\"\'')
    if not (ROOT / '.meuc-local-design').is_file():
        raise RuntimeError('The local workspace marker is missing.')
    if values.get('APP_ENV') != 'local' or values.get('DB_CONNECTION') != 'sqlite' or values.get('MEUC_LOCAL_PREVIEW') != 'true':
        raise RuntimeError('This service only supports the isolated local SQLite preview.')
    if Path(values.get('DB_DATABASE', '')).resolve() != (ROOT / 'database/database.sqlite').resolve():
        raise RuntimeError('The preview must use this checkout\'s SQLite file.')
    for path in [PHP, ROOT / 'vendor/autoload.php', ROOT / 'scripts/local-preview-router.php']:
        if not path.is_file():
            raise RuntimeError(f'Required file missing: {path}')


def prepare():
    validate_workspace()
    LOGS.mkdir(parents=True, exist_ok=True)
    STAGED.parent.mkdir(parents=True, exist_ok=True)
    job = {
        'Label': LABEL,
        'ProgramArguments': [
            '/usr/bin/caffeinate', '-i', '-s', str(PHP),
            '-d', 'error_reporting=22527', '-d', 'display_errors=0',
            '-d', 'upload_max_filesize=32M', '-d', 'post_max_size=48M',
            '-S', '0.0.0.0:8000', '-t', str(ROOT / 'public'), str(ROOT / 'scripts/local-preview-router.php'),
        ],
        'WorkingDirectory': str(Path.home()),
        'EnvironmentVariables': {
            'PATH': '/opt/homebrew/bin:/usr/local/bin:/usr/bin:/bin:/usr/sbin:/sbin',
            'TZ': 'Asia/Baghdad', 'APP_ENV': 'local', 'MEUC_LOCAL_PREVIEW': 'true',
            'DB_CONNECTION': 'sqlite', 'DB_DATABASE': str(ROOT / 'database/database.sqlite'),
            'MAIL_MAILER': 'log', 'QUEUE_CONNECTION': 'sync', 'LOG_CHANNEL': 'daily',
        },
        'RunAtLoad': True, 'KeepAlive': True, 'ThrottleInterval': 5,
        'ExitTimeOut': 10, 'AbandonProcessGroup': False, 'Umask': 0o077,
        'StandardOutPath': str(LOGS / 'local-web.out.log'),
        'StandardErrorPath': str(LOGS / 'local-web.err.log'),
    }
    STAGED.write_bytes(plistlib.dumps(job, sort_keys=False))
    return job


def validate_existing():
    if TARGET.exists():
        previous = plistlib.loads(TARGET.read_bytes())
        if previous.get('Label') != LABEL or previous.get('WorkingDirectory') not in [str(ROOT / 'public'), str(Path.home())] or str(ROOT / 'scripts/local-preview-router.php') not in previous.get('ProgramArguments', []):
            raise RuntimeError('This service label belongs to another checkout; refusing to replace it.')


def loaded():
    return run('/bin/launchctl', 'print', SERVICE, check=False).returncode == 0


def status():
    result = run('/bin/launchctl', 'print', SERVICE, check=False)
    state = {'service': SERVICE, 'installed': TARGET.is_file(), 'loaded': result.returncode == 0}
    for field in ['state', 'pid', 'runs', 'last exit code']:
        match = re.search(r'^\s*' + re.escape(field) + r' = (.+)$', result.stdout, re.MULTILINE)
        if match:
            state[field] = match.group(1).strip()
    try:
        with urllib.request.urlopen('http://127.0.0.1:8000/', timeout=5) as response:
            state['http_status'] = response.status
    except Exception as error:
        state['http_status'] = None
        state['health_error'] = str(error)
    return state


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=['prepare', 'install', 'start', 'status', 'restart', 'stop', 'uninstall'])
    action = parser.parse_args().action
    if sys.platform != 'darwin':
        raise RuntimeError('This service uses macOS launchd.')
    if action == 'prepare':
        prepare()
        print(json.dumps({'prepared': str(STAGED)}, ensure_ascii=False))
        return
    if action == 'status':
        print(json.dumps(status(), ensure_ascii=False, indent=2))
        return
    validate_workspace()
    validate_existing()
    if action in ['stop', 'uninstall']:
        run('/bin/launchctl', 'disable', SERVICE)
        if loaded():
            run('/bin/launchctl', 'bootout', SERVICE)
        if action == 'uninstall' and TARGET.exists():
            TARGET.unlink()
    elif action == 'install':
        prepare()
        unchanged = TARGET.exists() and TARGET.read_bytes() == STAGED.read_bytes()
        if loaded() and not unchanged:
            run('/bin/launchctl', 'bootout', SERVICE)
        TARGET.parent.mkdir(parents=True, exist_ok=True)
        if not unchanged:
            shutil.copyfile(STAGED, TARGET)
            TARGET.chmod(0o600)
        run('/bin/launchctl', 'enable', SERVICE)
        if not loaded():
            run('/bin/launchctl', 'bootstrap', DOMAIN, str(TARGET))
    elif action in ['start', 'restart']:
        if not TARGET.is_file():
            raise RuntimeError('Run install first.')
        run('/bin/launchctl', 'enable', SERVICE)
        if not loaded():
            run('/bin/launchctl', 'bootstrap', DOMAIN, str(TARGET))
        if action == 'restart':
            run('/bin/launchctl', 'kickstart', '-k', SERVICE)
    print(json.dumps({'action': action, **status()}, ensure_ascii=False, indent=2))


if __name__ == '__main__':
    try:
        main()
    except subprocess.CalledProcessError as error:
        print((error.stderr or error.stdout or str(error)).strip(), file=sys.stderr)
        sys.exit(error.returncode or 1)
    except Exception as error:
        print(str(error), file=sys.stderr)
        sys.exit(1)
