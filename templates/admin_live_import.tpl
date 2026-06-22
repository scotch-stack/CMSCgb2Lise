<h3>{$mod->Lang('live_import_title')}</h3>

<p>{$mod->Lang('live_import_intro')}</p>

{$live_import_startform}
    <fieldset>
        <legend>{$mod->Lang('live_import_target')}</legend>
        <div class="pageoverflow">
            <p class="pagetext">{$mod->Lang('target_name')}:</p>
            <p class="pageinput">
                {$input_live_target_name}<br />
                <span class="help" id="cmscgb2lise-live-target-name-help">{$mod->Lang('target_name_help')}</span>
            </p>
        </div>
        <div class="pageoverflow">
            <p class="pagetext">{$mod->Lang('target_friendly_name')}:</p>
            <p class="pageinput">{$input_live_target_friendly_name}</p>
        </div>
        <div class="pageoverflow">
            <p class="pagetext">&nbsp;</p>
            <p class="pageinput">{$submit_live_preflight} {$submit_live_import} {$submit_live_clear_output}</p>
        </div>
    </fieldset>
{$live_import_endform}

{if $live_import_errors|@count > 0}
    <div class="pageerrorcontainer">
        <ul>
            {foreach from=$live_import_errors item=error}
                <li>{$error}</li>
            {/foreach}
        </ul>
    </div>
{/if}

{if $live_import_notice}
    <div class="pagemcontainer">
        <p>{$live_import_notice}</p>
    </div>
{/if}

{if $live_import_result && $live_import_result.ok}
    {assign var=import_summary value=$live_import_result.summary}
{elseif $live_completed_summary}
    {assign var=import_summary value=$live_completed_summary}
{/if}

{if $import_summary|default:false}
    <h4>{$mod->Lang('live_import_summary')}</h4>
    <div class="pagemcontainer">
        <p>{$mod->Lang('live_import_success')} <strong>{$import_summary.target_module}</strong></p>
    </div>
    <table class="pagetable">
        <tbody>
            <tr><th>{$mod->Lang('target_module')}</th><td>{$import_summary.target_module}</td></tr>
            <tr><th>{$mod->Lang('target_friendly_name')}</th><td>{$import_summary.target_friendly_name}</td></tr>
            <tr><th>{$mod->Lang('fielddefs_created')}</th><td>{$import_summary.fielddefs_created}</td></tr>
            <tr><th>{$mod->Lang('categories_created')}</th><td>{$import_summary.categories_created}</td></tr>
            <tr><th>{$mod->Lang('items_imported')}</th><td>{$import_summary.items_imported}</td></tr>
            <tr><th>{$mod->Lang('assets_copied')}</th><td>{$import_summary.assets_copied}</td></tr>
            <tr><th>{$mod->Lang('warnings')}</th><td>{$import_summary.warnings|@count}</td></tr>
        </tbody>
    </table>
{/if}

{if $live_import_preflight && $live_preview}
    <details open>
        <summary>{$mod->Lang('live_import_preflight_results')}</summary>

        <table class="pagetable">
            <tbody>
                <tr><th>{$mod->Lang('target_module')}</th><td>{$live_import_preflight.module_name}</td></tr>
                <tr><th>{$mod->Lang('target_friendly_name')}</th><td>{$live_import_preflight.friendly_name}</td></tr>
                <tr><th>{$mod->Lang('target_directory_key')}</th><td><code>{$live_import_preflight.directory_key}</code></td></tr>
                <tr><th>{$mod->Lang('status')}</th><td>{if $live_import_preflight.ok}{$mod->Lang('status_ready')}{else}{$mod->Lang('status_missing')}{/if}</td></tr>
            </tbody>
        </table>

        <h4>{$mod->Lang('live_source_tables')}</h4>
        <table class="pagetable">
            <thead>
                <tr>
                    <th>{$mod->Lang('name')}</th>
                    <th>{$mod->Lang('status')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach from=$live_source_status item=table}
                    <tr>
                        <td>{$table.name}</td>
                        <td>{if $table.exists}{$mod->Lang('status_ready')}{else}{$mod->Lang('status_missing')}{/if}</td>
                    </tr>
                {/foreach}
            </tbody>
        </table>

        <h4>{$mod->Lang('live_preview_counts')}</h4>
        <table class="pagetable">
            <tbody>
                <tr><th>{$mod->Lang('count_articles')}</th><td>{$live_preview.counts.articles}</td></tr>
                <tr><th>{$mod->Lang('count_categories')}</th><td>{$live_preview.counts.categories}</td></tr>
                <tr><th>{$mod->Lang('count_fielddefs')}</th><td>{$live_preview.counts.fielddefs}</td></tr>
                <tr><th>{$mod->Lang('count_used_fielddefs')}</th><td>{$live_preview.counts.used_fielddefs}</td></tr>
                <tr><th>{$mod->Lang('count_article_categories')}</th><td>{$live_preview.counts.article_categories}</td></tr>
                <tr><th>{$mod->Lang('count_valid_article_categories')}</th><td>{$live_preview.counts.valid_article_categories}</td></tr>
                <tr><th>{$mod->Lang('count_fieldvals')}</th><td>{$live_preview.counts.fieldvals}</td></tr>
                <tr><th>{$mod->Lang('count_warnings')}</th><td>{$live_preview.counts.warnings}</td></tr>
            </tbody>
        </table>

        <h4>{$mod->Lang('live_status_breakdown')}</h4>
        <table class="pagetable">
            <tbody>
                {foreach from=$live_preview.status_breakdown key=status item=count}
                    <tr><th>{$status}</th><td>{$count}</td></tr>
                {/foreach}
            </tbody>
        </table>

        <h4>{$mod->Lang('live_field_type_breakdown')}</h4>
        <table class="pagetable">
            <tbody>
                {foreach from=$live_preview.custom_field_type_breakdown key=field_type item=count}
                    <tr><th>{$field_type}</th><td>{$count}</td></tr>
                {/foreach}
            </tbody>
        </table>

        <h4>{$mod->Lang('mock_preview_type_mappings')}</h4>
        <table class="pagetable">
            <thead>
                <tr>
                    <th>{$mod->Lang('cgblog_type')}</th>
                    <th>{$mod->Lang('lise_type')}</th>
                    <th>{$mod->Lang('notes')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach from=$live_preview.type_mappings item=mapping}
                    <tr>
                        <td>{$mapping.cgblog_type}</td>
                        <td>{$mapping.lise_type}</td>
                        <td>{$mapping.notes}</td>
                    </tr>
                {/foreach}
            </tbody>
        </table>

        <h4>{$mod->Lang('mock_preview_warnings')}</h4>
        {foreach from=$live_preview.warnings key=warning_group item=warnings}
            <h5>{$warning_group}</h5>
            {if $warnings|@count > 0}
                <table class="pagetable">
                    <thead>
                        <tr>
                            <th>{$mod->Lang('old_id')}</th>
                            <th>{$mod->Lang('message')}</th>
                            <th>{$mod->Lang('value')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach from=$warnings item=warning}
                            <tr>
                                <td>{$warning.old_id}</td>
                                <td>{$warning.message}</td>
                                <td>{$warning.value|default:''}</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            {else}
                <p>{$mod->Lang('no_warnings')}</p>
            {/if}
        {/foreach}
    </details>
{/if}

<h4>{$mod->Lang('live_import_job_history')}</h4>
{if $live_import_jobs|@count > 0}
    <table class="pagetable">
        <thead>
            <tr>
                <th>{$mod->Lang('job_id')}</th>
                <th>{$mod->Lang('source')}</th>
                <th>{$mod->Lang('target_module')}</th>
                <th>{$mod->Lang('target_friendly_name')}</th>
                <th>{$mod->Lang('status')}</th>
                <th>{$mod->Lang('created')}</th>
                <th>{$mod->Lang('completed')}</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$live_import_jobs item=job}
                <tr>
                    <td>{$job.job_id}</td>
                    <td>{$job.source}</td>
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
    <p>{$mod->Lang('live_import_no_jobs')}</p>
{/if}

<script>
(function () {
    var input = document.querySelector('input[id$="_live_target_name"], input[name$="_live_target_name"]');
    var help = document.getElementById('cmscgb2lise-live-target-name-help');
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
