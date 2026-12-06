# Loan email notification worker

From the project directory, run these checks with XAMPP MariaDB and Apache running:

```powershell
php scripts/test_loan_notifications.php
php scripts/send_loan_notifications.php --dry-run
php scripts/send_loan_notifications.php --review
curl.exe -s -o NUL -w "%{http_code}" http://localhost/vsuQrLib/scripts/send_loan_notifications.php
```

The HTTP check should return 404. Dry run lists eligibility totals without contacting SMTP or recording attempts. The worker uses the existing database and Brevo configuration. On a fresh installation, apply the existing `database/001_loan_email_notifications.sql` migration first. The local database configuration opts into throwing connection errors for this CLI worker so it can report a nonzero exit code.

## Review uncertain attempts

Run `--review` from a trusted administrator terminal. It lists every `UNCONFIRMED` attempt and every `SENDING` attempt at least one hour old, with attempt ID, loan ID, message type, and Philippine timestamp. The command is read-only.

1. Check whether a worker is still running. Use the attempt ID to locate its recipient in `loan_email_notifications` through restricted database access.
2. Compare the recipient, message type or subject, and Philippine timestamp with Brevo's transactional logs. Record the provider event ID and outcome in a restricted incident log. Relay acceptance means the message was accepted for delivery. A later bounce does not undo that acceptance.
3. Leave the record blocked when the evidence is ambiguous. A missing provider event alone is insufficient. If there is conclusive evidence, refer the attempt to the database administrator for a controlled correction. Preserve the original attempt snapshot and evidence in the incident log before any correction. Never delete the attempt or clear its delivery guard manually.

The worker leaves review records untouched. Any future write-enabled recovery interface should require administrator authorization, evidence, and an append-only audit trail.

## Windows Task Scheduler

Create a task that starts daily at midnight and repeats every hour for one day. Use a Windows account with access to XAMPP PHP and the project, and ensure MySQL is running. Set the task's overlap policy to **Do not start a new instance** and enable **Run task as soon as possible after a scheduled start is missed**. On a machine in a different timezone, schedule hourly or use the equivalent Philippine times.

| Action field | Value for this installation |
| --- | --- |
| Program/script | `C:\Users\Acer\Documents\DCRPEPITO_FILES\XAMPP\php\php.exe` |
| Add arguments | `scripts\send_loan_notifications.php --dry-run` |
| Start in | `C:\Users\Acer\Documents\DCRPEPITO_FILES\XAMPP\htdocs\vsuQrLib` |

Run the task in dry-run mode first. Remove `--dry-run` when enabling real delivery. Task Scheduler shows the process exit code. For persistent output, use the organization's scheduler log capture or a wrapper that writes stdout and stderr to a restricted path outside the web root and propagates the exit code.

Exit codes are `0` for a completed run, review, dry run, or skipped overlap, `1` for a worker error, `2` for invalid arguments, and `3` when a completed batch has failed or unconfirmed attempts.
