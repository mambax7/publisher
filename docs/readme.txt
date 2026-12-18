Publisher 2.0.0 RC2
===================
16 December 2026

Organize articles in categories, schedule publication and expiry, and manage submissions, images and attachments.

Requires PHP 8.2 or later and XOOPS 2.7.5 or later with ModuleTools 1.9.
Use a database supported by your XOOPS installation.

Installation and updates
------------------------
1. Use a test site for this release candidate. Before an update, back up
   the database, module directory and uploads. Test restoring them together.
2. Extract the ZIP. Rename the folder containing xoops_version.php to
   publisher and place it under the site's modules directory. Check that
   modules/publisher/xoops_version.php exists without an extra directory.
3. In Administration, open System > Modules. Install Publisher on a new site
   or update the existing module. Do not uninstall it to perform an update.
4. Review preferences and group permissions. Clear the caches through
   System > Maintenance and test with a non-administrator account.

Import sample data only on a disposable site. The import can replace
existing content and permissions. Skip it when testing an upgrade with
a populated database.

First article
-------------
Create a category and grant category read access to the intended groups.
Create an article in that category and publish it. Check its publication
date and expiry. A reader needs both a readable category and a published,
current article. Verify the result with a member account and a guest.
Keep an offline article for a direct access check.

Optional PDF output
-------------------
Publisher checks the following TCPDF locations in order.

1. XOOPS_ROOT_PATH/class/libraries/vendor/tecnickcom/tcpdf/tcpdf.php
2. XOOPS_TRUST_PATH/vendor/tecnickcom/tcpdf/tcpdf.php

Use a compatible TCPDF installation in one of these locations. Enable the
PDF option only after verifying the library, then open a PDF for a published
article. Article publishing itself does not require TCPDF.

Before an update, preserve uploaded files, category images, attachments
and custom theme templates. Check article URLs and attachments afterwards.

See docs/changelog.txt for the release history.
https://github.com/mambax7/publisher/issues
