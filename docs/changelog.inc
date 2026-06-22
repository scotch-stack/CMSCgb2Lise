<h3>Version 0.6</h3>
<ul>
    <li>Collapsed the live import admin interface into a simpler single-page workflow.</li>
    <li>Changed the preflight report into an expandable/collapsible section.</li>
    <li>Kept mock import screens hidden while live import testing continues.</li>
</ul>

<h3>Version 0.5</h3>
<ul>
    <li>Added Stage 05 live CGBlog source extraction from the installed CGBlog tables.</li>
    <li>Added a Live CGBlog Import admin tab with source table checks, preview counts, status breakdown, custom field type breakdown, warnings, preflight, and import controls.</li>
    <li>Reused the existing LISE import pipeline for live data after normalizing CGBlog rows into the same source shape as the mock fixture.</li>
    <li>Recorded live migration jobs with a live_cgblog source label while keeping mock import support available for testing.</li>
</ul>

<h3>Version 0.4</h3>
<ul>
    <li>Completed the Stage 04 audit gate after the mock LISE import milestone.</li>
    <li>Extracted asset copying, import tracking, and LISE table-name validation into focused helper classes.</li>
    <li>Removed PHP error suppression from uploaded asset copying and added explicit failure handling.</li>
    <li>Validated dynamic LISE item/category table-name construction before SQL execution.</li>
    <li>Removed the nested module-local version control directory from the distributable module tree.</li>
</ul>

<h3>Version 0.3</h3>
<ul>
    <li>Added Stage 03 mock import into a newly created LISE instance.</li>
    <li>Added migration job, map, and log tables for repeatable import runs.</li>
    <li>Added target preflight checks to block imports into existing LISE instances.</li>
    <li>Added LISE field definition, category, item, and uploaded asset import from the static mock data set.</li>
</ul>

<h3>Version 0.2</h3>
<ul>
    <li>Added static CGBlog-like mock data for Stage 02.</li>
    <li>Added a read-only Mock Data Preview admin tab.</li>
    <li>Added reusable mapping and validation helpers for planned LISE conversion behavior.</li>
    <li>Added validation warnings for missing assets, broken relationships, unmatched authors, alias collisions, and unused field definitions.</li>
</ul>

<h3>Version 0.1</h3>
<ul>
    <li>Initial installable skeleton module.</li>
    <li>Added admin dashboard and dependency status checks.</li>
    <li>Added install and uninstall permission handling.</li>
</ul>
