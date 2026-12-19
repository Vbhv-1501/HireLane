"""Build a clean first-install archive or update the installed site over explicit FTPS."""
import ftplib
import hashlib
import io
import os
from pathlib import Path
import secrets
import ssl
import sys
import time
import zipfile

root = Path(__file__).resolve().parents[1]
deploy = root / 'deploy'


def payload():
    files = {
        '.htaccess': (deploy / 'htdocs.htaccess').read_bytes(),
        'private/.htaccess': (deploy / 'deny.htaccess').read_bytes(),
        'private/storage/.htaccess': (deploy / 'deny.htaccess').read_bytes(),
        'private/discovery.php': (root / 'discovery.php').read_bytes(),
        'private/board.php': (root / 'board.php').read_bytes(),
        'private/db.php': (root / 'db.php').read_bytes(),
        'private/plans.php': (root / 'plans.php').read_bytes(),
        'private/core.php': (root / 'core.php').read_bytes(),
        'private/urls.php': (root / 'urls.php').read_bytes(),
        'private/samples.php': (root / 'samples.php').read_bytes(),
        'private/routes.php': (root / 'routes.php').read_bytes(),
        'private/schema.sql': (root / 'schema.sql').read_bytes(),
        'private/setup.php': (deploy / 'setup.php').read_bytes(),
        'private/public/index.php': (root / 'public/index.php').read_bytes(),
    }
    for path in (root / 'public').iterdir():
        if path.suffix in {'.css', '.js', '.svg', '.ttf', '.jpg', '.png', '.webp', '.ico', '.webmanifest'} or path.name in {'robots.txt', 'Inter-OFL.txt', 'OFL.txt'}:
            files[path.name] = path.read_bytes()
    for path in sorted(root.glob('*.php')):
        if path.name in {'check.php', 'cron.php', 'install.php', 'seed.php', 'hosting-config.php', 'pending-config.php', 'setup-key.php', 'setup.php'}:
            continue
        files['private/' + path.name] = path.read_bytes()
    files['index.php'] = (deploy / 'index.php').read_bytes()
    return files


def package():
    folder = root / 'release'
    folder.mkdir(exist_ok=True)
    key_path = folder / 'setup-key.txt'
    if not key_path.exists():
        key_path.write_text(secrets.token_urlsafe(32), encoding='ascii')
    key = key_path.read_bytes().strip()
    if len(key) < 32:
        raise ValueError('Missing or invalid local setup key')
    digest = hashlib.sha256(key).hexdigest()
    files = payload()
    files['private/setup-key.php'] = f"<?php return '{digest}';".encode()
    with zipfile.ZipFile(folder / 'Hirelane-InfinityFree.zip', 'w', zipfile.ZIP_DEFLATED) as archive:
        for name, data in files.items():
            archive.writestr(name, data)
    print('Packaged', len(files), 'files in release/')


def update():
    password = os.environ.get('INFINITYFREE_FTP_PASSWORD')
    if not password:
        sys.exit('Set INFINITYFREE_FTP_PASSWORD in GitHub Actions secrets after initial installation.')
    files = payload()
    # Publish the PHP entry points and their views before large static assets.
    priority = ['private/discovery.php', 'private/db.php', 'private/plans.php',
                'private/core.php', 'private/webhook.php', 'private/ui.php',
                'private/views.php', 'private/workspace.php', 'private/tools-view.php',
                'index.php']
    remaining = [(name, files.pop(name)) for name in priority if name in files]
    remaining.extend(files.items())
    attempts = 0
    step = 'connect'
    try:
        while remaining:
            try:
                step = 'connect'
                with ftplib.FTP_TLS(context=ssl.create_default_context(), timeout=60) as ftp:
                    ftp.connect('ftpupload.net', 21)
                    step = 'authenticate'
                    ftp.login('if0_43453770', password)
                    ftp.prot_p()
                    step = 'check installation'
                    ftp.cwd('/hirelane.rf.gd/htdocs')
                    ftp.voidcmd('TYPE I')
                    if not ftp.size('private/hosting-config.php'):
                        sys.exit('Run the first-time installer before updating.')
                    while remaining:
                        name, data = remaining[0]
                        step = 'upload ' + name
                        temp = name.rsplit('/', 1)[0] + '/' if '/' in name else ''
                        temp += 'hl-stage-' + secrets.token_hex(8) + '.php'
                        ftp.storbinary('STOR ' + temp, io.BytesIO(data))
                        step = 'publish ' + name
                        ftp.rename(temp, name)
                        remaining.pop(0)
                        attempts = 0
                        print('Updated', name, flush=True)
                break
            except ssl.SSLCertVerificationError:
                raise
            except (ftplib.error_temp, TimeoutError, EOFError, ConnectionError, ssl.SSLEOFError):
                if not remaining:
                    return
                attempts += 1
                if attempts >= 4:
                    raise
                time.sleep(5 * attempts)
    except ftplib.all_errors as error:
        # Only surface the FTP status number, never the server response or credentials.
        code = str(error)[:3]
        status = code if code.isdigit() else type(error).__name__
        print(f'::error::FTPS failed during {step} ({status}). {len(remaining)} files remaining.')
        raise SystemExit(1) from None


if __name__ == '__main__':
    if sys.argv[1:] == ['--update']:
        update()
    elif not sys.argv[1:]:
        package()
    else:
        sys.exit('Usage: python deploy/package.py [--update]')
