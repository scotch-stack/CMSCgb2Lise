<h3>{$mod->Lang('mock_import_title')}</h3>

<p>{$mod->Lang('mock_import_intro')}</p>

{if $mock_import_errors|@count > 0}
    <div class="pageerrorcontainer">
        <ul>
            {foreach from=$mock_import_errors item=error}
                <li>{$error}</li>
            {/foreach}
        </ul>
    </div>
{/if}

{if $mock_import_notice}
    <div class="pagemcontainer">
        <p>{$mock_import_notice}</p>
    </div>
{/if}

{if $mock_import_result && $mock_import_result.ok}
    <div class="pagemcontainer">
        <p>{$mod->Lang('mock_import_success')} <strong>{$mock_import_result.summary.target_module}</strong></p>
    </div>
    <table class="pagetable">
        <tbody>
            <tr><th>{$mod->Lang('target_module')}</th><td>{$mock_import_result.summary.target_module}</td></tr>
            <tr><th>{$mod->Lang('target_friendly_name')}</th><td>{$mock_import_result.summary.target_friendly_name}</td></tr>
            <tr><th>{$mod->Lang('fielddefs_created')}</th><td>{$mock_import_result.summary.fielddefs_created}</td></tr>
            <tr><th>{$mod->Lang('categories_created')}</th><td>{$mock_import_result.summary.categories_created}</td></tr>
            <tr><th>{$mod->Lang('items_imported')}</th><td>{$mock_import_result.summary.items_imported}</td></tr>
            <tr><th>{$mod->Lang('assets_copied')}</th><td>{$mock_import_result.summary.assets_copied}</td></tr>
            <tr><th>{$mod->Lang('warnings')}</th><td>{$mock_import_result.summary.warnings|@count}</td></tr>
        </tbody>
    </table>
{/if}

{$mock_import_startform}
    {$mock_import_hidden_tab}

    <fieldset>
        <legend>{$mod->Lang('mock_import_target')}</legend>
        <div class="pageoverflow">
            <p class="pagetext">{$mod->Lang('target_name')}:</p>
            <p class="pageinput">
                {$input_target_name}<br />
                <span class="help" id="cmscgb2lise-target-name-help">{$mod->Lang('target_name_help')}</span>
            </p>
        </div>
        <div class="pageoverflow">
            <p class="pagetext">{$mod->Lang('target_friendly_name')}:</p>
            <p class="pageinput">{$input_target_friendly_name}</p>
        </div>
        <div class="pageoverflow">
            <p class="pagetext">&nbsp;</p>
            <p class="pageinput">{$submit_mock_preflight} {$submit_mock_import}</p>
        </div>
    </fieldset>
{$mock_import_endform}

{if $mock_import_preflight}
    <h4>{$mod->Lang('mock_import_preflight_results')}</h4>
    <table class="pagetable">
        <tbody>
            <tr><th>{$mod->Lang('target_module')}</th><td>{$mock_import_preflight.module_name}</td></tr>
            <tr><th>{$mod->Lang('target_friendly_name')}</th><td>{$mock_import_preflight.friendly_name}</td></tr>
            <tr><th>{$mod->Lang('target_directory_key')}</th><td><code>{$mock_import_preflight.directory_key}</code></td></tr>
            <tr><th>{$mod->Lang('count_articles')}</th><td>{$mock_import_preflight.counts.articles}</td></tr>
            <tr><th>{$mod->Lang('count_categories')}</th><td>{$mock_import_preflight.counts.categories}</td></tr>
            <tr><th>{$mod->Lang('count_used_fielddefs')}</th><td>{$mock_import_preflight.counts.used_fielddefs}</td></tr>
            <tr><th>{$mod->Lang('status')}</th><td>{if $mock_import_preflight.ok}{$mod->Lang('status_ready')}{else}{$mod->Lang('status_missing')}{/if}</td></tr>
        </tbody>
    </table>
{/if}

<h4>{$mod->Lang('mock_import_job_history')}</h4>
{if $mock_import_jobs|@count > 0}
    <table class="pagetable">
        <thead>
            <tr>
                <th>{$mod->Lang('job_id')}</th>
                <th>{$mod->Lang('target_module')}</th>
                <th>{$mod->Lang('target_friendly_name')}</th>
                <th>{$mod->Lang('status')}</th>
                <th>{$mod->Lang('created')}</th>
                <th>{$mod->Lang('completed')}</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$mock_import_jobs item=job}
                <tr>
                    <td>{$job.job_id}</td>
                    <td>{$job.target_module}</td>
                    <td>{$job.target_friendly_name}</td>
                    <td>{$job.status}</td>
                    <td>{$job.created_date}</td>
                    <td>{$job.completed_date}</td>
                </tr>
            {/foreach}
        </tbody>
    </table>
{else}
    <p>{$mod->Lang('mock_import_no_jobs')}</p>
{/if}

<script>
(function () {
    var input = document.querySelector('input[id$="_target_name"], input[name$="_target_name"]');
    var help = document.getElementById('cmscgb2lise-target-name-help');
    if (!input) {
        return;
    }

    input.setAttribute('pattern', '[a-z]+');
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('spellcheck', 'false');

    function normalizeTargetName() {
        var normalized = input.value.toLowerCase().replace(/^lise/, '').replace(/[^a-z]/g, '');
        if (input.value !== normalized) {
            input.value = normalized;
        }

        if (help) {
            help.style.color = /^[a-z]+$/.test(input.value) ? '' : '#b00020';
        }
    }

    input.addEventListener('input', normalizeTargetName);
    input.addEventListener('blur', normalizeTargetName);
    normalizeTargetName();
}());
</script>
