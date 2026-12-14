# Publisher 2.0.0 RC1

Organize articles in categories, schedule publication and expiry, and manage submissions, images and attachments.

**Requires PHP 8.2 or later and XOOPS 2.7.0 or later.** This release candidate is intended for testing.

## Installation

Extract the source ZIP and rename the directory containing `xoops_version.php` to `publisher`. Place it in `htdocs/modules/` and install or update **Publisher** in System → Modules. Back up your database and uploads before updating. Import sample data only on a disposable site because it can replace existing data.

[Installation and configuration](docs/readme.txt) · [Release history](CHANGELOG.md) · [License](LICENSE)

## Changes in RC1

- Restore PHP 8.2 compatibility in the article, category, file, rating and vote handlers and the sample data controls.
- Rename the correct module upload directory on uninstall.
- Document the XOOPS 2.7.0 minimum and the optional TCPDF locations.

## Testing

Tested on XOOPS 2.7.5 RC1 with PHP 8.2. Live access checks passed for guests, members and administrators. The optional PDF export was outside these checks. Publisher 2.0.0 targets the XOOPS 2.7 series.

[Report a security concern privately](https://github.com/mambax7/publisher/security/advisories/new). Keep sensitive details out of public issues.

[Report a bug](https://github.com/mambax7/publisher/issues) with your module, XOOPS, PHP and database versions, the affected user group, and steps to reproduce it.

[Module tutorial](https://xoops.gitbook.io/publisher-tutorial/) · [Translations](https://github.com/XoopsLanguages) · [XOOPS](https://xoops.org/)
