# Club export and clear regression

On an isolated installation, load the English or Arabic club set. Change the
red rowboat's display name in Image Manager and record its creation time.

1. With general test images switched off, use Export with images. Repeat the test with a labeled selector export.
2. Check that the saved image table contains the edited name and original
   time. Check the guide in uploads against the SHA-256 in the saved manifest.
3. Clear the sample. Confirm the ZIP is gone from the live upload folder.
4. Restore the export from the selector. Check all 15 articles, the edited
   name and time on article 3, and download the ZIP from article 4.
5. Clear and export the empty tables. Expect an empty upload list.

Repeat with a preexisting file category named Publisher Harbor Photo Club.
Load twice, then clear. The empty category must survive. Repeat with an
existing image named publisher/publisher-sample-red-rowboat.jpg in that
category. Its row, ID, caption and matching file must survive as well.

With only the guide record and no club photo metadata, export again.
Clear, put a different ZIP at the guide path and restore. The import must
refuse the conflict before changing either the tables or the replacement.

Retry the guide-only export with an empty destination as a Publisher-only
administrator. Require webmaster refusal before any table or file change.
As webmaster, simulate a failed table write after copying. Check that only
new uploads disappear, including an edited exported guide. A matching ZIP
that existed before the attempt must survive.

Interrupt clear after table removal, then retry with a failed image deletion.
Check that club_owned survives both attempts. Retry successfully and confirm
the marker and owned rows are gone and the preexisting row is untouched.
