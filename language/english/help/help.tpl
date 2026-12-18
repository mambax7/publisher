<div id="help-template" class="outer">
    <{include file=$smarty.const._MI_PUBLISHER_HELP_HEADER}>

    <h4 class="odd">DESCRIPTION</h4><br>

    <p class="even">Organize articles into categories and manage their publication dates, images and attachments.</p>

    <h4 class="odd">INSTALLATION</h4>
    <p class="even">Requires PHP 8.2 or later and XOOPS 2.7.0 or later.
        Install or update <code>modules/publisher</code> through System &gt; Modules.
        See <code>docs/readme.txt</code> for details.</p>

    <p class="even"><strong>Optional PDF output</strong><br>
        Publisher looks for TCPDF in <code>XOOPS_ROOT_PATH/class/libraries/vendor/tecnickcom/tcpdf/</code>
        and then in <code>XOOPS_TRUST_PATH/vendor/tecnickcom/tcpdf/</code>.
        Check that <code>tcpdf.php</code> is present before enabling PDF output.</p>

    <h4 class="odd">FIRST ARTICLE</h4>
    <p class="even">Create a category and grant read access to the intended groups.
        Publish an article in the category. Verify its publication date and expiry,
        then check the result as a regular member and as a guest.</p>

    <h4 class="odd">DOCUMENTATION AND SUPPORT</h4>
    <p class="even">
        <a href="https://xoops.gitbook.io/publisher-tutorial/">Publisher tutorial</a> |
        <a href="https://github.com/XoopsLanguages">Translations</a> |
        <a href="https://xoops.org/modules/newbb/viewforum.php?forum=28">XOOPS support forum</a> |
        <a href="https://github.com/mambax7/publisher/issues">Report a problem</a>
    </p>
</div>
