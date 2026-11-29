#!/usr/bin/env python3
"""Create an isolated HTTP QA copy; the active preview is never edited by these tests."""
from pathlib import Path
import datetime,json,os,shutil,sqlite3
root=Path(__file__).resolve().parent.parent
assert (root/'.meuc-local-design').exists()
target=Path('/private/tmp')/('meuc-admin-controls-'+datetime.datetime.now().strftime('%Y%m%d-%H%M%S'))
target.mkdir();(target/'.meuc-admin-test').write_text(str(root))
for part in ['app','framework/views','framework/sessions','framework/cache','logs','public']:(target/part).mkdir(parents=True,exist_ok=True)
s=sqlite3.connect(root/'database/database.sqlite');d=sqlite3.connect(target/'database.sqlite');s.backup(d);d.close();s.close();os.chmod(target/'database.sqlite',0o600)
for path in (root/'storage/app').glob('meuc-*'):
 if path.is_file():shutil.copy2(path,target/'app'/path.name)
for name in ['institutional-documents','post-attachments','editorial-archive','editorial-proposals','meuc-department-sliders']:
 private=root/'storage/app'/name
 if private.exists():shutil.copytree(private,target/'app'/name)
for path in (root/'public').iterdir():
 if path.name=='uploads':shutil.copytree(path,target/'public/uploads')
 else:(target/'public'/path.name).symlink_to(path,target_is_directory=path.is_dir())
print(json.dumps({'test_root':str(target),'port':8001}))
