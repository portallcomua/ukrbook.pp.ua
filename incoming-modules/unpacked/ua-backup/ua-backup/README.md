# UA Backup for HumHub

**Version:** 1.1.0  
**Compatibility:** HumHub 1.17+  
**Publisher:** UAServer / portallcomua

UA Backup creates administrator-managed ZIP backups of a HumHub installation.

## Features

- SQL export of all database tables and records.
- Files from `protected/config`, `protected/modules`, `uploads` and `themes`.
- ZIP archives stored in `protected/runtime/ua-backup`, outside the public web root.
- Administrator-only create, list, download and delete actions.
- Live progress bar while a backup is being created.
- One-click update check and installation from the project's GitHub `main` branch.
- Previous module files are copied to a timestamped runtime folder before an update.

## Requirements

- HumHub 1.17 or newer.
- PHP ZipArchive extension.
- PDO MySQL access with permission to run `SHOW TABLES`, `SHOW CREATE TABLE` and `SELECT`.
- PHP write permission for `protected/runtime` and, for in-app updates, the module directory.
- Outbound HTTPS access to `raw.githubusercontent.com` for in-app update checks and downloads.

## Installation

1. Download the UA Backup ZIP package and extract it on your computer.
2. Copy the extracted `ua-backup` folder to your HumHub server's `protected/modules/` directory.
3. Confirm that the final file path is `protected/modules/ua-backup/Module.php`.
4. Sign in to HumHub as an administrator.
5. Open **Administration → Modules** and enable **UA Backup**.
6. Open the **UA Backup** item in the administration menu.

You do not need to run SQL commands or configure database credentials manually. The module uses the database connection already configured by HumHub.

## Create a backup

1. Open **Administration → UA Backup**.
2. Click **Create backup**.
3. Follow the live progress bar. Large sites may take several minutes.
4. When complete, download the ZIP from the **Backups** list.
5. Store at least one copy somewhere outside the hosting account.

The archive contains `database/database.sql`, the selected HumHub files and `backup-manifest.json`.

## Update the module

1. Open **Administration → UA Backup**.
2. Click **Check for updates**.
3. If a newer version is available, click **Install update** and confirm.
4. The updater downloads the approved module files from this repository over HTTPS. It does not download or execute a third-party installer.
5. If the module directory is not writable by PHP, update manually by copying the new `ua-backup` folder over the existing folder.

The in-app updater follows the repository's `main` branch. For controlled production deployments, install only after reviewing the corresponding repository changes. A timestamped copy of replaced files is kept under `protected/runtime/`.

## Restore and limitations

Automatic restore is not included in this version. To recover a site, restore the SQL database and files using your hosting control panel or database tools. Always test a backup before relying on it for disaster recovery.

The module backs up the configured database and the listed directories. It does not include server-level configuration, mail settings outside HumHub, DNS, or files stored elsewhere on the server.

## Security

- All module actions require an authenticated HumHub administrator.
- Create, delete and update operations use POST requests and HumHub CSRF protection.
- Backup files are stored outside the public web root and protected against direct web access.
- The updater accepts only a fixed allowlist of module files from the project's HTTPS GitHub raw endpoint.
