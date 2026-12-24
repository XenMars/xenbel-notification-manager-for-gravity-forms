# Gravity Forms Community Add-On review

Reviewed on 2026-12-24 against the [Community Developer Guidelines](https://www.gravityforms.com/community-developer-guidelines/) and the [actual submission form](https://www.gravityforms.com/add-on-submission/). This is an independent review of the 1.0.0 candidate. No submission, agreement or endorsement is implied.

| Area | Evidence and disposition |
| --- | --- |
| Product name | The main header and both readmes use Xenbel Notification Manager for Gravity Forms. The independent name comes first and the dependency follows “for”. |
| Brand and claims | The installed host renders its unchanged settings header. No brand asset is bundled, combined with another logo or presented as the add-on’s own mark. The panel footer identifies independent development. The documentation identifies independent maintenance, the paid dependency and the limits of mail checks. Review any future listing images separately. |
| Existing first-party integrations | The add-on manages local notification settings. It does not duplicate an integration with an external service. The directory retains discretion over redundancy, maintenance and security. |
| Additional requirements | Declare WordPress 7.2+, PHP 8.4+ and Gravity Forms 3.1.0.3+ on the form. These are the tested minimums, stricter than the general Gravity Forms recommendations. |
| Evaluation | Supply the named installable ZIP when requested. It is below the 40 MB upload limit. The add-on has no key. Do not include Gravity Forms itself or any site credentials. |
| Support | Settings → Support links to [developer contact](https://xenbel.com/contact/) and [public issues](https://github.com/XenMars/xenbel-notification-manager-for-gravity-forms/issues). Both pages responded successfully. No forms were submitted. The developer is responsible for support. |
| Follow-up | Respond to requests for changes or clarification within 30 days to avoid resubmission. Maintain compatibility and security after listing. |

## Interface and privacy

The interface follows the host's Import/Export layout. On the manager page, Gravity Forms supplies its own masthead through `GFCommon::gf_header()`. This preserves the original artwork, colors and spacing. No asset is copied from the [brand kit](https://www.lingoapp.com/70269/k/Gravity-Forms-Brand-Guidelines-RJ91Nz) or fetched from it at runtime. The host logo stays separate from the product name. The sidebar uses WordPress Dashicons. Matching the interface is a design choice and implies no certification.

The manager uses the active dependency's registered admin, settings and button styles plus local responsive CSS. The primary background is slightly darker to improve white text contrast. The five table columns group related data while the CSV keeps separate columns.

Under [WordPress.org guidelines 7, 10 and 11](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/), the two contextual links appear only in the plugin settings. They have no referral parameters or embedded customer data and suppress the browser referrer. There are no public credits, ads, automatic support requests or tracking. GitHub issues are public. Use the private reporting route in SECURITY.md for vulnerabilities.

## Before applying

- Confirm the public developer details, contact route, category, product page with a working download, release version, publication date and listing copy. The GitHub source archive is unsuitable as the installation link.
- The existing README images show the earlier interface. They do not match the submission aspect ratio. Keep them unchanged until the site owner approves the updated interface. If supplying a screenshot, use 680:346 proportions (recommended 1360 × 692) in JPG or PNG. The optional card image uses 285:130 proportions (recommended 570 × 260). The form lists a 64 MB limit for each.
- Check the current form and agreements again with the owner before submission. Gravity Forms marketplace review and WordPress.org approval are separate processes.
