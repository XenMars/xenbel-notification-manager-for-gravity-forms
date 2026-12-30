# Administrator guide

Work on a staging copy with synthetic forms, an independent backup and a local mail capture service. Avoid concurrent edits during writes. Only site administrators with Gravity Forms editing or full access should use this screen.

## Switching preview builds

The plugin folder changed from either `notification-manager-for-gravity-forms` or `xenbel-notification-manager-for-gravity-forms` to `xenbel-notification-manager`. WordPress treats these as separate plugins. Back up the database, finish any Undo and turn off uninstall cleanup in the old build. Deactivate and remove that build before installing the new ZIP. The directory, links and settings share the original option keys. Deactivation clears the temporary undo snapshot. If both builds are active, the new one pauses. Leave cleanup disabled until the old files are gone.

## Dashboard

Check Plugins for missing dependencies or incompatible versions. The manager dashboard highlights errors in active notifications for the current batch. Follow Review errors to open the filtered Health Check. No background scan, delivery monitoring or alert email runs.

Open Forms → Notification Manager. If empty, create a form first. Click Forms for the list, a notification state for matching rows, or a severity for findings. Each group covers up to 50 accessible non-trashed forms, including inactive ones. A notification can remain enabled on an inactive form. Switch groups to continue. Recipient totals are site-wide.

![Dashboard with six forms and three levels of audit findings](dashboard.png)

## Notifications

Search by form, ID, name, displayed email or subject. Select form and state filters, sort and press Filter. Reset filters also clears recipient focus. Page controls show 15 rows at a time. Tab to the table region and use horizontal scrolling on small screens.

![Notification filters and three destinations for the Contact us form](notifications.png)

Expand Edit or test. Change a plain address list or static subject, preview the difference and confirm. For conditions, tags or field destinations use Native editor. Select rows on one page, choose Enable or Disable and preview the batch. Check each reported result. A new write can replace previous recovery data.

Export downloads all filtered rows in this group as UTF-8 CSV. Import columns as text. Leading formula characters are protected. Delete downloads when finished. Searches can appear in browser or server URL history.

For a test use an address you control. Preview the synthetic form title, ID, entry number and documentation IP. Inspect every remaining literal placeholder, then confirm. The plain text body can contain private template content. No entries are read. Routing, original addresses, files, sender and copy headers are omitted. Some mail customizations prevent isolation and block sending. Handoff is separate from delivery.

![Test preview with a single synthetic address and a plain text body](../.wordpress-org/screenshot-8.png)

## Recipients

![Directory with a new record form and two explicit links](recipients.png)

1. Create Operations with slug `operations` and synthetic address `ops@example.org`. Preview and confirm. The generated ID and slug stay fixed.
2. Pick Operations under two single static To destinations and confirm each link. Leave a third identical literal unlinked.
3. Change Operations to `desk@example.org`. Verify the two locations and confirm. Open the count or individual locations to verify. Use individual links for other groups.
4. A conflicting native change blocks the directory update. Review the native setting and unlink explicitly to preserve it. To reassign, unlink then select another record. Remove unused records only after unlinking all locations. For a trashed form, restore it first or remove the stale association from Recipients.

## Search & Replace

Choose Email or Domain, enter the old and new values, select forms and fields and preview. Address matching is literal and case sensitive. Domain matching ignores case and requires a complete host after @. Replacing example.test leaves sub.example.test unchanged. Routing changes target the destination only. Subject and message searches are opt-in and replace address tokens in plain text. Tags, HTML attributes, shortcodes and unsafe markup are skipped. Managed To values require directory review.

![Two forms selected for a change to the To field](../.wordpress-org/screenshot-4.png)

In this example, both Event booking and Partnerships send mail to `desk@example.org`. Leave Event booking checked and clear Partnerships to change only the event desk address.

![Only the Event booking change is selected for confirmation](../.wordpress-org/screenshot-5.png)

Review exclusions, deselect unrelated fields and confirm. Reload and preview again after a stale result. On partial failure, inspect affected rows and use Undo latest batch before another write. Undo restores only matching results and reports conflicts. Resolve remaining conflicts manually against the native editor or backup. Successful directory updates are reversed by editing the directory again.

## Health Check

Run again after changes. Errors identify likely broken active destinations. Warnings include possible staging mailboxes, duplicates and missing routes. Advisories include external senders and inactive configurations. Check conditional logic and custom delivery with the relevant provider. No mailbox is queried.

![Audit showing a missing field, duplicate address, staging addresses and an external sender](../.wordpress-org/screenshot-6.png)

## Settings

Settings can disable export, choose 1, 24 (default) or 72 hours for new snapshots and opt into directory deletion on uninstall. By default recipients and settings survive removal. Recovery values expire logically at the deadline and WP-Cron removes them at the next run. Ensure cron runs. Deactivation cancels cleanup and clears recovery data immediately. Native addresses remain usable. Reactivation reads retained links and flags drift. No entries or native notifications are deleted.

![Settings for undo retention, export and uninstall with support links](../.wordpress-org/screenshot-7.png)

If the menu is missing check dependency versions and permissions. If a request was interrupted, allow up to ten minutes for the write lock to expire. Review configuration with a site administrator before retrying.

### Support

Under Settings → Support, use [Contact the developer](https://xenbel.com/contact/) for questions or [GitHub Issues](https://github.com/XenMars/xenbel-notification-manager-for-gravity-forms/issues) for public bug reports. Include versions and synthetic steps. Exclude credentials, entries and real recipient addresses. Report security concerns [privately](../SECURITY.md).
