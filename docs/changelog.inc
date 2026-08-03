<h3>Version 1.0.0</h3>
<ul>
    <li>Promoted the module to its first stable release.</li>
</ul>

<h3>Version 0.9</h3>
<ul>
    <li>Preserved the original CGBlog author value when its username does not match a current CMSMS user.</li>
    <li>Updated the preflight author warning to confirm that unmatched author data will still be imported.</li>
</ul>

<h3>Version 0.8</h3>
<ul>
    <li>Hardened CGBlog source table SQL construction with whitelist validation for table identifiers.</li>
    <li>Restricted all unserialize calls with allowed_classes=false.</li>
    <li>Trimmed the preview builder below the audit line-count threshold.</li>
    <li>Reviewed reported asset-copy SQL and generated LISE preference findings.</li>
</ul>

<h3>Version 0.7</h3>
<ul>
    <li>Removed development fixture data, development import screens, and internal Stage 2/3 test helpers from the shipped module.</li>
    <li>Renamed the importer internals to reflect the final live CGBlog import workflow.</li>
    <li>Changed the default target to LISEcmsmsblog with the friendly name CMSMS Blog.</li>
    <li>Updated help, author, and maintainer information for release.</li>
</ul>

<h3>Version 0.6</h3>
<ul>
    <li>Completed the live CGBlog to LISE import workflow.</li>
    <li>Removed development fixture data and internal test screens from the shipped module.</li>
    <li>Changed the preflight report into an expandable/collapsible section.</li>
    <li>Updated help, author, and maintainer information for release.</li>
</ul>

<h3>Version 0.1</h3>
<ul>
    <li>Initial installable skeleton module.</li>
    <li>Added admin dashboard and dependency status checks.</li>
    <li>Added install and uninstall permission handling.</li>
</ul>
