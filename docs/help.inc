<h3>CMS CGB 2 LISE</h3>
<p>CMS CGB 2 LISE is an admin-only migration helper for creating new LISE instances from CGBlog content.</p>
<p>Version 0.4 completes the Stage 04 audit gate after the mock import milestone. It keeps the Stage 03 mock import workflow and tightens the implementation around asset copying, import tracking, and LISE table-name validation before live CGBlog extraction is added.</p>

<h4>Stage 03 Mock Import</h4>
<p>The Mock Import tab accepts a lowercase target LISE suffix and friendly name, runs preflight checks, blocks existing targets, and then imports only the controlled mock data. It still does not query real CGBlog tables or modify existing LISE instances.</p>
