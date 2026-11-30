# استعادة نسخة الموقع الكاملة منGitHub

افتح إصدار **Full site snapshot** في **Releases** بمستودع [كلية الشرق الاوسط الجديد](https://github.com/Moh989/kulliyat-alsharq-alawsat-aljadeed/releases)، ونزّل ملف `.tar.gz.enc` وملف `.auth.json` وملف `.manifest.json` و`SHA256SUMS`.

مفتاح الاستعادة هو ملف `.key` داخل مجلد `.github-backup-private` المحلي في فولدر الموقع الأصلي. احتفظ بنسخة منه في مكان منفصل. لا يوجد المفتاح علىGitHub؛ يحتاج فك التشفير إلى هذا الملف.

بعد التنزيل، تحقق من سلامة الملفات:

```sh
shasum -a 256 -c SHA256SUMS
```

يتطلب المساعدPython3.12 أو أحدث وOpenSSL، ويستعمل تشفيرAES-256-CBC معPBKDF2 ومصادقةHMAC-SHA256 قبل فك التشفير. اختَر مساراً جديداً للاستعادة، ثم شغّل:

```sh
python3 scripts/restore-github-backup.py \
  --archive /path/to/full-site-YYYYMMDD-HHMMSS.tar.gz.enc \
  --auth /path/to/full-site-YYYYMMDD-HHMMSS.auth.json \
  --key-file /path/to/full-site-YYYYMMDD-HHMMSS.key \
  --destination /path/to/new-restored-folder
```

يُنشأ فولدر `site` يحتوي كامل ملفات الموقع، ويُفحص كل ملف ببصمتهSHA256، وتُفحص سلامةSQLite. تظهر النتيجة في `restore-verification.json`.

داخل `site/.env` عدّل `DB_DATABASE` إلى المسار المطلق لملف `site/database/database.sqlite` في النسخة المستعادة، وعدّل `APP_URL` إلى رابط المعاينة أو الاستضافة الجديدة. احتفظ بقيمة `APP_KEY` الأصلية لتبقى المراسلات المشفرة قابلة للقراءة.

لتشغيل نسخة محلية مستقلة:

```sh
cd /path/to/new-restored-folder/site
php artisan config:clear
php artisan view:clear
php artisan serve --host=127.0.0.1 --port=8080
```

النسخة الكاملة تتضمن الصور والمرفقات وقاعدة البيانات والملفات الخاصة وإعدادات الإدارة واعتماديات`vendor` وأرشيف التعديلات والنسخ الاحتياطية والملفات المساعدة. يُستثنى من حزمة الاستعادة مجلدGit ومجلد مفاتيح التسليم المحلي فقط؛ فهما لا يمثلان محتوى الموقع.
