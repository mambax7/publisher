# Publisher 2.0.0 RC2

Organize articles in categories, schedule publication and expiry, and manage submissions, images and attachments.

**Requires PHP 8.2 or later and XOOPS 2.7.5 or later with ModuleTools 1.9.** This release candidate is intended for testing.

## Installation

Extract the source ZIP and rename the directory containing `xoops_version.php` to `publisher`. Place it in `htdocs/modules/` and install or update **Publisher** in System → Modules. Back up your database and uploads before updating. Import sample data only on a disposable site because it can replace existing data.

[Installation and configuration](docs/readme.txt) · [Release history](CHANGELOG.md) · [License](LICENSE)

## Changes in RC2

- Restore category access for members and the original combinations of search and status filters. Handle missing search result fields.
- Select and export named samples. The second sample is a machine translation of the default articles into Arabic for right-to-left testing.
- Generate English or Arabic articles with the supplied field map and Faker. Replace on MyISAM cannot roll back.
- Refuse installation on XOOPS versions older than 2.7.5 before changing any tables.

## Testing

Use the XOOPS 2.7.5 RC2 test build with the XMF wrapped YAML fix. In Publisher administration, enable sample data buttons, choose English or Arabic and check the named confirmation. Test generation with Faker installed. Export a named set, import it again and delete only that local export.

The selector manages module rows, grants and configured attachments. Use the separate Image Manager controls for the site-language sample and its shared image records. Back up the database and uploads first.

[Report a security concern privately](https://github.com/mambax7/publisher/security/advisories/new). Keep sensitive details out of public issues.

[Report a bug](https://github.com/mambax7/publisher/issues) with your module, XOOPS, PHP and database versions, the affected user group, and steps to reproduce it.

[Module tutorial](https://xoops.gitbook.io/publisher-tutorial/) · [Translations](https://github.com/XoopsLanguages) · [XOOPS](https://xoops.org/)
