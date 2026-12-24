=== Xenbel Notification Manager for Gravity Forms ===
Contributors: xenbelyaeva
Tags: notifications, gravity forms, email, recipients
Requires at least: 7.2
Tested up to: 7.2
Requires PHP: 8.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Audit form notifications, manage shared recipients and preview address changes across forms.

== Description ==

Independent add-on requiring [Gravity Forms](https://www.gravityforms.com/) 3.1.0.3 or later, a separate commercial plugin. No additional account or license is needed for this add-on.

Use Forms > Notification Manager to inspect destinations, review a CSV export, preview test messages or investigate broken field references. Link individual static To addresses to a shared recipient. Preview exact address or domain replacements before applying selected changes.

The administrator directory stores names, addresses and explicit links in site options. The latest batch can retain changed field values including message text for 24 hours by default. Cleanup uses WP-Cron. Exported files remain under your control. Tests send plain text to the confirmed address through site mail. No tracking or remote service is added.

== Installation ==

1. Install and activate Gravity Forms separately.
2. Upload the installable ZIP under Plugins > Add Plugin and activate it.
3. Open Forms > Notification Manager as a site administrator with Gravity Forms editing access.

== Frequently Asked Questions ==

= Does disabling the add-on break delivery? =

Linked addresses remain native email literals. Deactivation discards undo data. Uninstall retains the directory unless removal was selected in Settings.

= Can I use recipient merge tags? =

No. Use the picker for a single static To address. Edit routing and dynamic destinations in Gravity Forms.

= What does a successful test mean? =

The site accepted the message for transport. Delivery is unverified. Some custom mail configurations block testing.

== Changelog ==

= 1.0.0 =
* Initial notification overview, recipient directory, health checks, preview, replacement and undo.
