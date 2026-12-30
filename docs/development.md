# Development

## Tested baseline

| Component | Local | Public CI |
| --- | --- | --- |
| WordPress | 6.5, 6.5.15, 6.8.13, 6.9.12, 7.0.9 and 7.2 with SQLite Database Integration 3.2.1 | 7.2 with MySQL |
| PHP | 8.1.29, 8.2.20, 8.3.9, 8.4.27 | 8.1–8.3 lint and mocks, 8.4 full checks |
| Gravity Forms | 3.0.2.6, 3.1.0.3, 3.3.0 and inactive | absent, synthetic model tests |
| Plugin Check | 2.2.0 | 2.2.0 |
| WP-CLI | 3.0.1 | 3.0.1 |

Candidate 1.0.1 was tested on 6.5 and 7.2 with Gravity Forms 3.3.0. Other rows document 1.0.0 tests. Use maintained versions for public sites.

| WordPress | PHP | Gravity Forms |
| --- | --- | --- |
| 6.5 | 8.1.29 | 3.3.0 |
| 7.2 | 8.4.27 | 3.3.0 |
| 6.5.15 | 8.1.29 | 3.0.2.6 |
| 6.8.13 | 8.2.20 | 3.1.0.3 |
| 6.9.12 | 8.3.9 | 3.3.0 |
| 7.0.9 | 8.1.29 | 3.3.0 |
| 7.2 | 8.4.27 | 3.1.0.3 |

Other combinations remain unverified. Gravity Forms is commercial and installed separately. Its slug cannot be used as a directory-resolved core dependency. The bootstrap checks classes and version during admin menu registration. No frontend form scan or send filter is installed.

## Architecture

- The root PHP file registers the submenu, scoped stylesheet, expiry hook and deactivation cleanup. The manager page reuses registered gform_admin, gform_admin_components and gform_settings styles when available. Its optional GFCommon::gf_header() call renders the host masthead and runs the host settings header buttons filter. Recheck the masthead and styles after host upgrades. uninstall.php handles single-site deletion.
- includes/model.php checks manage_options plus Gravity Forms full access or edit permission and passes the form ID into capability checks. Use the **xenbel_nm_can_manage_form** filter (boolean, integer form ID, user ID) to enforce additional site-specific boundaries. Return false to veto access. Test every custom permissions integration before deployment. GFAPI reads the form. GFFormsModel lists non-trashed IDs and flushes its request cache before writes.
- includes/screen.php handles input, export, confirmation and navigation. includes/views.php renders the six views. No JavaScript, external calls, REST or AJAX endpoints are required. Preview is rebuilt on POST. A WordPress nonce binds the user, operation, inputs and computed plan. A submitted subset selects server-computed rows only.
- includes/actions.php writes only the notification collection through GFFormsModel::save_form_notifications. GFAPI::update_form_property updates ordinary form columns and rejects the notifications key in this version. Verify these model methods on every dependency upgrade. The add-on serializes its own writes with a temporary option, verifies notification hashes before saving and reads back the collection. Gravity Forms provides no atomic compare-and-swap with native editors. Avoid simultaneous saves. Multi-form work can partially succeed. Run Undo before further changes.
- Non-autoloaded site options **xenbel_nm_directory** (UUID records and form/notification → recipient UUID links for To only), **xenbel_nm_settings**, **xenbel_nm_busy** and **xenbel_nm_undo** store no entries. Each snapshot row contains identifiers, changed values, a fingerprint and binding or route context. A changed message can contain personal information. The **xenbel_nm_expire** single event clears recovery data. Directory deletion is opt-in.
- Duplicating a form or notification creates a new key. No association is inferred. Native recipient tags are intentionally unsupported. In 3.1.0.3 GFNotification::is_valid_notification_email accepted `{recipient:sales-manager}`, but GFCommon::replace_variables returned it unchanged and GFCommon::is_valid_email rejected it. A literal destination therefore survives deactivation. Test mail constructs new arguments and resets the envelope in a temporary final wp_mail filter. Use a trusted transport. The local environment allows pre_wp_mail interception for tests.

## Local verification

Use a disposable single-site installation with WP_DEBUG enabled, WP_DEBUG_DISPLAY disabled, WP_ENVIRONMENT_TYPE set to local, administrator ID 1 and no real mail transport. Disable PHP sendmail and capture mail in a local-only must-use plugin with `add_filter( 'pre_wp_mail', '__return_true', PHP_INT_MAX );`. Never use production data. From the repository run the following with WP-CLI configured for that installation.

```sh
composer install
vendor/bin/phpcs --standard=WordPress-Core *.php includes
php tests/mock.php
python3 scripts/package.py
wp plugin install "$PWD"/dist/*.zip --activate
wp plugin install plugin-check --version=2.2.0 --activate
slug=xenbel-notification-manager
wp plugin check "$slug"
wp plugin check "$slug" --require="$(wp eval 'echo WP_PLUGIN_DIR;')/plugin-check/cli.php"
```

Verify the dependency notice and unrelated screens first. Install your authorized Gravity Forms package manually. The following test **resets the add-on directory and recovery data and creates two synthetic forms**. Run only in a fresh lab.

```sh
wp plugin activate gravityforms
XENBEL_DISPOSABLE=yes wp eval-file "$PWD/tests/integration.php" --user=1
```

Inspect all six tabs, native links, preview confirmations and CSV. Check another user and a denied form. Repeat with inactive Gravity Forms. Deactivate the add-on and compare the native notifications. Reactivate, enable cleanup, uninstall and compare them again. Inspect debug output privately. Destroy the disposable site. Never publish proprietary packages, mail, logs or database copies.
