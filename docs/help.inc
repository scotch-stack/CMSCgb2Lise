<h3>About</h3>

<p>CMS CGB 2 LISE migrates content from CGBlog into a new LISE instance.</p>
<p>The module is intended as a one-time migration helper. It reads CGBlog data, creates a fresh LISE instance, and imports articles, categories, custom fields, and supported uploaded assets. It does not delete or modify CGBlog data.</p>

<h3>Requirements</h3>

<ul>
    <li>CMS Made Simple 2.2.9 or newer;</li>
    <li>CMSMSExt 1.5.2 or newer;</li>
    <li>CGBlog 1.15.14;</li>
    <li>LISE 1.5.6 or newer.</li>
</ul>

<h3>Usage</h3>

<ol>
    <li>Open the CMS CGB 2 LISE admin page.</li>
    <li>Enter the target LISE module suffix. The default is <code>cmsmsblog</code>, which creates <code>LISEcmsmsblog</code>.</li>
    <li>Enter the target friendly name. The default is <code>CMSMS Blog</code>.</li>
    <li>Click <b>Run live preflight</b> and review the collapsible preflight report.</li>
    <li>If the preflight report is acceptable, click <b>Create LISE instance and import live CGBlog data</b>.</li>
</ol>

<p>Each import creates a new LISE instance. The module will block an import if the target LISE module already exists.</p>

<h3>What Gets Imported</h3>

<ul>
    <li>CGBlog articles become LISE items.</li>
    <li>CGBlog categories are recreated in LISE and assigned to imported items.</li>
    <li>CGBlog custom fields are mapped to LISE field definitions where possible.</li>
    <li>Uploaded file and image field values are copied into the generated LISE upload structure when the source files are available.</li>
    <li>Warnings are shown for missing assets or source data that cannot be confidently represented.</li>
</ul>

<h3>This module is brought to you by:</h3>

<p>The CMS Made Simple Foundation, maintaining and developing the tools that keep CMS Made Simple&trade; alive and thriving.</p>
<p>John Scotcher created and maintains this module on behalf of the CMS Made Simple Foundation, with AI assistance from ChatGPT Codex.</p>
<p>You can find us at:</p>
<ul>
    <li><a href="https://www.cmsmadesimple.org/" rel="noopener noreferrer" target="_blank">cmsmadesimple.org</a> &raquo;</li>
    <li><a href="https://github.com/cmsmadesimple" rel="noopener noreferrer" target="_blank">github.com/cmsmadesimple</a> &raquo;</li>
</ul>

<h3>Support</h3>

<p>This module does not contain any commercial support. If you have problems, ask for help in the:</p>
<ul>
    <li><a href="https://forum.cmsmadesimple.org/" rel="noopener noreferrer" target="_blank">CMS Made Simple forums</a>;</li>
    <li><a href="https://www.cmsmadesimple.org/support/documentation/chat/" rel="noopener noreferrer" target="_blank">Slack chat</a>;</li>
    <li>or write an email to the module administrators.</li>
</ul>

<h3>Copyright and License</h3>

<p>Copyright &copy; 2026, John Scotcher [john at cmsmadesimple dot org] on behalf of the CMS Made Simple Foundation, developed with AI assistance from ChatGPT Codex. All Rights Are Reserved.</p>
<p>This module has been released under the MIT License.</p>
