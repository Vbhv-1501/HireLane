# Hirelane on InfinityFree

This package targets the domain hirelane.rf.gd and account if0_43453770. The domain needs working HTTPS, PHP 8.2+, PDO MySQL, sessions, URL rewriting and support for directory access restrictions. Treat this as a staging installation until the checks in STATUS.md are complete.

## First upload

1. Change any password shared in chat. In InfinityFree, check the current MySQL and FTP credentials after changing the hosting password. Enable SSL for hirelane.rf.gd.
2. In MySQL Databases create an empty database with suffix `hirelane`. Copy the actual name shown. The installer uses `sql105.infinityfree.com` on port 3306 and the account username. If your panel shows a different host, change deploy/setup.php and rebuild first.
3. Run `python deploy/package.py` from the project root to generate the two local files in release/ if needed. Keep setup-key.txt private. Back up existing site files and data before uploading.
4. Open File Manager → hirelane.rf.gd → htdocs. Use the upload-and-extract option for Hirelane-InfinityFree.zip or unzip locally and upload all its contents, including the hidden .htaccess files. Check that index.php, .htaccess and private/ sit directly inside htdocs. Remove any uploaded ZIP after extraction. Keep private/.htaccess and private/storage/.htaccess intact.
5. Check that https://hirelane.rf.gd/private/schema.sql is denied and that HTTPS works before entering credentials. Stop if the schema downloads. Visit https://hirelane.rf.gd/?p=setup and paste the contents of setup-key.txt, the full database name, the MySQL password and new Super Admin credentials. No manual SQL import is needed. The installer writes private/hosting-config.php and disables setup. Never share this file. If installation fails after creating tables, inspect the error and use a fresh empty database for a retry.
6. Sign in at https://hirelane.rf.gd/?p=stafflogin and enable two-factor authentication under Security. Keep the project root, Git files, tests, local storage, keys, deployment scripts and local launchers off the host. No Composer vendor directory is bundled. PDF text extraction and CLI cron tasks are excluded.

## Updates

In GitHub → Settings → Secrets and variables → Actions → New repository secret, add `INFINITYFREE_FTP_PASSWORD` with the current **FTP** password from the hosting panel. Confirm the FTP hostname is ftpupload.net, port 21, username if0_43453770 and the domain path is /hirelane.rf.gd/htdocs. Run the workflow once from Actions → Deploy Hirelane to InfinityFree → Run workflow on main. Check its log. A missing secret skips the transfer.

Future pushes to main start the same workflow. Local commits require a push. The workflow uses explicit FTPS and uploads the packaged code and assets only. It leaves the installed configuration, setup key, database and user uploads in place. The application creates its version 4 tables on first use. The uploader does not remove obsolete files or roll back a partial deployment. Back up the database and private/storage/ before upgrades. If an update fails, review the Actions log, resolve the cause and rerun. Never disable TLS certificate checks. Protect main and review changes to workflows and deployment scripts.
