# UA Backup for HumHub

Version 1.0.0.

- ZIP archive with SQL export of the configured HumHub database.
- Includes protected/config, protected/modules, uploads and themes.
- Stores archives under protected/runtime/ua-backup (outside the public web root).
- Admin-only create, list, download and delete actions; POST actions use CSRF protection.

Requirements: HumHub 1.17+, PHP ZipArchive, PDO MySQL and permission to run SHOW TABLES, SHOW CREATE TABLE and SELECT.

Install by unpacking the folder ua-backup into protected/modules/ua-backup, then enable it under Administration > Modules.

Important: automated restore is not included in 1.0.0. It will be added only after testing the archive and restore flow on the actual hosting stack. Keep an off-server copy.
