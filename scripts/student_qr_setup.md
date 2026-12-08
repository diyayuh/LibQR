# Student QR setup

1. Apply `database/003_student_qr_identities.sql` to the VSU QRLibrary database before deploying the PHP changes. The migration creates a table keyed by the existing signed integer `users.user_id`. It leaves student profiles and circulation records intact.
2. Configure the key in PHP. Keep the existing key if this database already has QR identities. For a new database, generate a 64-character hexadecimal value with `openssl rand -hex 32`. Keep the key out of Git and back it up separately from the database.

   - **InfinityFree:** Edit the existing `config/deployment.php` on the server. In its returned array, add `'student_qr_key' => 'YOUR_EXISTING_64_CHARACTER_HEX_KEY',` alongside `host`, `dbname`, `username`, and `password`. Preserve all existing database values.
   - **Windows XAMPP:** For a project at `XAMPP/htdocs/vsuQrLib`, create `XAMPP/vsu-qrlibrary-student-qr.php` outside `htdocs`, containing `<?php return ['student_qr_key' => 'YOUR_EXISTING_64_CHARACTER_HEX_KEY'];`. Apache and CLI PHP read the same file. If the installation uses `config/deployment.php`, add the key to that file instead.
   - Remove the QR `SetEnv` directive from Apache or `.htaccess` if present. Keep any unrelated directives.

3. Apply `database/004_student_session_version.sql` once before deploying the account administration upgrade. The column allows password resets and account status changes to revoke older Student sessions. Existing account IDs, passwords, and QR identities are preserved.
4. Run `php scripts/backfill_student_qr.php` if existing eligible accounts still need identities and the CLI can reach the target database. The script reads the PHP configuration for that installation. It also covers inactive accounts and can be rerun without replacing existing identities. Pending registrations receive their identities after email verification.
5. Ensure the web PHP installation has OpenSSL and GD enabled. If `vendor/autoload.php` or the locked packages are missing from the server, run `composer install --no-dev` locally and upload the complete `vendor/` directory.

The QR uses a random 256-bit token. The database enforces one identity per account and unique SHA-256 lookup hashes. The original token is encrypted with AES-256-GCM and decrypted when an Admin or the student requests the assigned QR. Students can show their QR after completing password setup. In Borrow Book, staff scan a book copy, scan the student's QR, review the loan dates, and confirm the transaction. Borrowing scan sessions expire after 15 minutes. Returns use the existing book-copy workflow.

Changing only the configured key prevents the app from displaying, downloading, or printing existing identities. Copies already issued can still be scanned because verification uses the stored token hash. To rotate the encryption key while preserving issued codes, decrypt the existing tokens with the old key and re-encrypt those same tokens with the new key. Replacing the tokens and their hashes invalidates the previously issued codes.
