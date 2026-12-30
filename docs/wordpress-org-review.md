# Directory review record

Submitted 1.0.0 on 2026-12-24. Prepared 1.0.1 for the existing review on 2026-12-30. Directory approval and the requested slug are pending.

## Official material

- [Developer FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/)
- [Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/)
- [Common issues](https://developer.wordpress.org/plugins/wordpress-org/common-issues/)
- [Header requirements](https://developer.wordpress.org/plugins/plugin-basics/header-requirements/)
- [Plugin readmes](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/)
- [Submission page](https://wordpress.org/plugins/developers/add/)
- [Plugin Check](https://wordpress.org/plugins/plugin-check/)
- [Readme Validator](https://wordpress.org/plugins/developers/readme-validator/)
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/)
- [Gravity Forms docs](https://docs.gravityforms.com/)
- [Notification settings](https://docs.gravityforms.com/notifications-settings-reference/)
- [Notification object](https://docs.gravityforms.com/notifications-object/)
- [GFAPI writes](https://docs.gravityforms.com/updating-forms-with-the-gfapi/)
- [Notification filters](https://docs.gravityforms.com/gform_notification/)

## FAQ and directory checklist

| Review area | Evidence and remaining work |
| --- | --- |
| Ownership, name, URL and trademark (guidelines 1, 4, 17) | Original independent add-on. The revised name starts with Xenbel. Public directory lookup returned no plugin for the proposed slug. Author site responded over HTTPS. The installed Gravity Forms plugin renders its own settings header. There is no bundled logo or claim of endorsement. The author confirmed [xenbelyaeva](https://profiles.wordpress.org/xenbelyaeva/) and the public profile matches the plugin author. The final slug awaits directory confirmation. |
| Licensing, responsibility and readable code (1–4) | LICENSE and PHP header, original PHP and CSS. No binary assets, dependencies or proprietary sources in the ZIP. Track dependency compatibility and reports via SECURITY.md. |
| Functional free product, services, privacy and code origin (5–8) | No trial, premium code, remote scripts, automatic updates, remote assets, tracking or external account. Commercial Gravity Forms is installed separately. Test mail is explicit. Confirm eligibility of the commercial dependency with reviewers. See user guide for stored data and deletion. |
| Administration, attribution, spam, links and dashboard (9–12) | One scoped submenu. Compatibility guidance appears only in the plugin’s own metadata row. The dashboard alert stays inside the manager. No frontend credits, ads, modification of public forms, unsolicited contacts or review prompts. |
| Libraries, packaging and release discipline (13–16) | Uses WordPress APIs and local CSS. No bundled libraries, generated code or keyword stuffing. Build allowlist in scripts/package.py. SVN access, limited release commits and numeric tags apply only after approval. |
| Directory administration (18 and FAQ) | Monitor the verified account mailbox, answer reviewers, fix issues promptly and follow directory decisions. Check availability again before submission. |
| Input, authorization and output | includes/screen.php verifies capability, operation nonce and signed preview. includes/model.php enforces object access. includes/actions.php uses allowlisted destinations, read-back and undo. No direct database queries, public endpoints or entry access. See tests/integration.php. |
| Internationalization and prefix | Literal matching text domain. Namespaced PHP, xenbel_nm_ options and filter, xenbel-notification-manager page and stylesheet. Header, directory and main file use the same proposed slug. See releasing.md for reassignment. |
| Readme and headers | Numeric candidate 1.0.1, matching changelog and dependencies. No Requires Plugins header for the non-directory dependency. Minimums are a conservative engineering choice. |

## Executed checks

The [support matrix](development.md) lists actual environments. Local WP_DEBUG enabled with blocked outbound HTTP and captured mail. Public CI uses the package without Gravity Forms. See [Actions](https://github.com/XenMars/xenbel-notification-manager-for-gravity-forms/actions/workflows/checks.yml).

- PHP lint, PHPCS WordPress-Core ruleset, mock tests, version and checksum check. This is a style subset of WPCS. Plugin Check adds security and directory checks.
- Installed the ZIP. Official Plugin Check 2.2.0 default CLI and CLI with plugin-check/cli.php loaded before WordPress both reported no findings. The first pass flagged exception escaping, request method sanitization and unslashing, and a short hook prefix. Fixed all four without disabling checks. Static CLI alone cannot cover runtime checks. Neither mode replaces exercising the admin screens.
- Real Gravity Forms fixtures covered explicit links, independent same-address notifications, permissions, static, field and routed destinations, merge tags, inactive notifications, preservation of metadata, stale previews, selective changes, failed write recovery, later edits, isolated mail, audit immutability, formula and header inputs. Custom tags were rejected as a design choice after the native validator and expansion experiment documented in development.md.
- Deactivation cleared recovery values and the scheduled event. Uninstall retained directory data by default and removed it on opt-in. Native notification hashes remained identical across deactivation, reinstallation without Gravity Forms, reactivation and removal. A restricted editor was denied and both forged and expired nonces produced HTTP 403.
- Chrome on synthetic forms exercised all tabs, tab navigation, page two, empty search, native editor, test preview, forged requests, replacement, undo, status, filtered CSV and 390px viewport. No real recipient or feed was used. The native Gravity Forms editor emitted a browser permissions-policy warning for unload. No JavaScript is shipped by the add-on.
- Environment diagnostics included WordPress update warnings from deliberately blocked external HTTP, a Gravity Forms WP-CLI mcp-adapter argument collision and Composer E_STRICT deprecations from the local tool. No add-on fatal errors in the final run.
- The official online validator accepted the Contributors and Screenshots sections of the public readme. Only the optional donation link note remains. The readme includes an initial Upgrade Notice.
- Archive inventory under one slug directory (nine files) includes the main PHP, uninstall.php, admin.css, LICENSE, readme.txt and includes/{model,actions,screen,views}.php. No archives, dev files, dotfiles or listing images. Run the documented checksum check against the local sidecar.

## December 30 follow-up

The proposed slug is `xenbel-notification-manager`. The main file, translation domain, archive directory, page, style handle, navigation and filter forms use the new identifier. The PHP namespace and existing prefixed storage keys remain stable. Headers and runtime now accept WordPress 6.5. Verified both Plugin Check modes, the readme validator, all six admin views and missing-dependency behavior. Switched from 1.0.0 on WordPress 7.2 with unchanged form, recipient and settings data. The previous build cannot be installed on base 6.5 because it required 6.5.15.

## Previous preview audit

The legacy basename guard prevents duplicate loading and protects shared settings when uninstalling the new build while the old one is active. Compared forms, settings and recipient data before and after switching builds on disposable sites. Follow the [migration instructions](user-guide.md#switching-preview-builds) to avoid the old cleanup routine. Tested the dashboard and simulated an outdated dependency on each local combination. Also tested a missing dependency. The Plugins warning remained scoped to that screen.

Rejected empty or nested selection values after sanitization. The final test-mail filter now removes itself before downstream handoff. A regression test checks unrelated mail arguments during interception. Neither configuration checks nor simulated mail prove delivery. Rebuilt after aligning version headers and resolving input warnings. Both Plugin Check modes reported no errors.

The listing uses maintainer-supplied icons and AI-generated banner artwork at both standard and high resolutions. Confirm asset rights before publication.

## Manual steps outstanding

Confirm access to the WordPress.org contact mailbox. Review name and notices, repeat checks after any edits and confirm release evidence. Check third-party permissions and mail integrations on any target site. Versions below the listed minimums, full assistive technology testing, multisite, a previous stable upgrade and delivery to an external mailbox are outside the verified matrix. No production testing. The protected release requires the tested SHA and repository owner review.

Upload the updated ZIP to the existing submission and explicitly request the new slug in the original review thread. Keep the contact mailbox monitored. Wait for approval and the assigned slug before following the separate SVN procedure.

## Admin interface update

See the [Gravity Forms community review](gravity-forms-review.md) for the current interface, submission image sizes and support links. Settings contains two optional links. Neither sends form data or adds content to public pages. The [eight numbered images](../.wordpress-org/) show the six current screens, a selective replacement and a test message preview. They use synthetic data in an isolated WordPress installation. No real mail was sent.
