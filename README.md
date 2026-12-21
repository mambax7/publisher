# Publisher 2.0.0

Organize articles in categories, schedule publication and expiry, and manage submissions, images and attachments.

**Requires PHP 8.2 or later and XOOPS 2.7.5 or later with ModuleTools 1.9.**

## 2.0.0 Final

Choose the English or Arabic Harbor Photo Club sample on a disposable site. Article blocks follow their own text direction. Existing sites can update directly from RC3. Updates also recognize older numeric version records. Keep a database and upload backup, especially when importing older content.

[Releases](https://github.com/mambax7/publisher/releases)

## Installation

Extract the source ZIP and rename the directory containing `xoops_version.php` to `publisher`. Place it in `htdocs/modules/` and install or update **Publisher** in System → Modules. Back up your database and uploads before updating. Import sample data only on a disposable site because it can replace existing data.

[Installation and configuration](docs/readme.txt) · [Release history](CHANGELOG.md) · [License](LICENSE)

## Changes in RC2

- Restore category access for members and the original combinations of search and status filters. Handle missing search result fields.
- Select and export named samples. The current samples cover the Harbor Photo Club in English and Arabic.
- Generate English or Arabic articles with the supplied field map and Faker. Replace on MyISAM cannot roll back.
- Refuse installation on XOOPS versions older than 2.7.5 before changing any tables.

## Testing

Use XOOPS 2.7.5 with ModuleTools 1.9.1. In Publisher administration, enable sample data buttons, choose English or Arabic and check the named confirmation. Test generation with Faker installed. Export a named set, import it again and delete only that local export.

The selector manages module rows, grants and configured attachments. Use the separate Image Manager controls for the site-language sample and its shared image records. Back up the database and uploads first.

[Report a security concern privately](https://github.com/mambax7/publisher/security/advisories/new). Keep sensitive details out of public issues.

[Report a bug](https://github.com/mambax7/publisher/issues) with your module, XOOPS, PHP and database versions, the affected user group, and steps to reproduce it.

[Module tutorial](https://xoops.gitbook.io/publisher-tutorial/) · [Translations](https://github.com/XoopsLanguages) · [XOOPS](https://xoops.org/)
