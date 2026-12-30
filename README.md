# Xenbel Notification Manager for Gravity Forms

Independent WordPress add-on. **Gravity Forms is a separate commercial dependency.** This add-on is free, requires no account and is unaffiliated with the makers of Gravity Forms.

Suppose several departments use the same support inbox. Link the relevant static To addresses to one directory record. When support moves, review the affected forms and change that record once. Identical unlinked addresses stay unchanged.

## Install

Candidate 1.0.1 is prepared for directory re-review. Requires WordPress 6.5+, PHP 8.1+ and Gravity Forms 3.0.2.6+. Use maintained versions and test on a disposable site first. See the [tested combinations](docs/development.md).

**Moving from the Xenbel preview?** Follow the [migration steps](docs/user-guide.md#switching-preview-builds) before removing the old plugin.

1. Install and activate your authorized copy of Gravity Forms.
2. Once published, download the named plugin ZIP and checksum from [Releases](https://github.com/XenMars/xenbel-notification-manager-for-gravity-forms/releases). During development run `python3 scripts/package.py` and use the file in dist. GitHub source archives include development files.
3. Verify with `shasum -a 256 -c *.sha256` in the download directory. Upload the ZIP under Plugins → Add Plugin → Upload Plugin. Activate it.
4. As an administrator with Forms editing access, open Forms → Notification Manager. Review Health Check before making changes.

![Dashboard with counts linked to notification and audit lists](docs/dashboard.png)

## Workflow

- **Notifications** filters and sorts recipients, events, headers and subjects. Expand Edit or test for simple edits, a recipient picker or a test preview. Select rows to confirm a status change. Export only when you can secure the downloaded CSV.
- **Recipients** stores explicit links to single static To addresses. Changes made directly in the native editor can cause a conflict. Inspect and unlink before relinking.
- **Search & Replace** previews exact addresses and domains. Select only the intended changes, then confirm. Undo checks current values before restoring the latest batch.
- **Health Check** reports likely issues and links to the editor. A clean check cannot establish delivery.
- **Settings** controls recovery time, export and uninstall behavior.

![Notifications for the Contact us form with search, filters and managed, field-based and static destinations.](docs/notifications.png)

## Review changes before saving

![One selected address change and one unchecked change in the replacement preview](.wordpress-org/screenshot-5.png)

[Recipients](docs/recipients.png) · [Search & Replace](.wordpress-org/screenshot-4.png) · [Health Check](.wordpress-org/screenshot-6.png) · [Settings](.wordpress-org/screenshot-7.png) · [Test mail preview](.wordpress-org/screenshot-8.png)

## Boundaries and privacy

Work in groups of 50 forms, 15 rows per page and at most 300 notifications or changes per preview. Use the native editor for conditions, new routes or complex values. No custom merge tags, public lookup, delivery logging, SMTP configuration or network management. A site with its own access policy should connect the authorization filter described in [development](docs/development.md).

Test on a local mail sink. Inspect the single address and plain text preview including unresolved tokens. Mail leaves through site transport when enabled. Normal form feeds are never run. The directory and temporary changed values are private site options. Copies in CSV downloads, browser history and backups are under site operator control. See the [user guide](docs/user-guide.md) for retention and limitations.

## Development and help

Use Python 3.9+, PHP 8.4 and Composer 2. Run `composer install`, `php tests/mock.php`, `vendor/bin/phpcs --standard=WordPress-Core *.php includes` and `python3 scripts/package.py`. No compiler or vendor directory is needed at runtime.

Read [development and real integration tests](docs/development.md), [contributing](CONTRIBUTING.md), [review evidence](docs/wordpress-org-review.md), [release process](docs/releasing.md) and [changes](CHANGELOG.md). Report reproducible problems through [issues](https://github.com/XenMars/xenbel-notification-manager-for-gravity-forms/issues) using synthetic data. Follow [security reporting](SECURITY.md) for vulnerabilities.

[GPL-2.0-or-later](LICENSE). Copyright 2026 Kseniia Beliaeva.
