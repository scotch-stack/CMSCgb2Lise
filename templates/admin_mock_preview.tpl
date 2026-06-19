<h3>{$mod->Lang('mock_preview_title')}</h3>

<p>{$mod->Lang('mock_preview_intro')}</p>

<h4>{$mod->Lang('mock_preview_counts')}</h4>
<table class="pagetable">
    <tbody>
        <tr><th>{$mod->Lang('count_articles')}</th><td>{$mock_preview.counts.articles}</td></tr>
        <tr><th>{$mod->Lang('count_categories')}</th><td>{$mock_preview.counts.categories}</td></tr>
        <tr><th>{$mod->Lang('count_fielddefs')}</th><td>{$mock_preview.counts.fielddefs}</td></tr>
        <tr><th>{$mod->Lang('count_used_fielddefs')}</th><td>{$mock_preview.counts.used_fielddefs}</td></tr>
        <tr><th>{$mod->Lang('count_article_categories')}</th><td>{$mock_preview.counts.article_categories}</td></tr>
        <tr><th>{$mod->Lang('count_valid_article_categories')}</th><td>{$mock_preview.counts.valid_article_categories}</td></tr>
        <tr><th>{$mod->Lang('count_fieldvals')}</th><td>{$mock_preview.counts.fieldvals}</td></tr>
        <tr><th>{$mod->Lang('count_warnings')}</th><td>{$mock_preview.counts.warnings}</td></tr>
    </tbody>
</table>

<h4>{$mod->Lang('mock_preview_target')}</h4>
<p>
    {$mod->Lang('example_target_instance')}: <strong>{$mock_preview.example_target_instance}</strong><br />
    {$mod->Lang('target_directory_key')}: <code>{$mock_preview.target_directory_key}</code><br />
    {$mod->Lang('upload_path_pattern')}: <code>{$mock_preview.upload_path_pattern}/filename.ext</code>
</p>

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
        {foreach from=$mock_preview.type_mappings item=mapping}
            <tr>
                <td>{$mapping.cgblog_type}</td>
                <td>{$mapping.lise_type}</td>
                <td>{$mapping.notes}</td>
            </tr>
        {/foreach}
    </tbody>
</table>

<h4>{$mod->Lang('mock_preview_core_fields')}</h4>
<table class="pagetable">
    <thead>
        <tr>
            <th>{$mod->Lang('source')}</th>
            <th>{$mod->Lang('target')}</th>
            <th>{$mod->Lang('lise_type')}</th>
            <th>{$mod->Lang('created')}</th>
        </tr>
    </thead>
    <tbody>
        {foreach from=$mock_preview.core_fields item=field}
            <tr>
                <td>{$field.source}</td>
                <td>{$field.target}</td>
                <td>{$field.type}</td>
                <td>{if $field.created}{$mod->Lang('yes')}{else}{$mod->Lang('no')}{/if}</td>
            </tr>
        {/foreach}
    </tbody>
</table>

<h4>{$mod->Lang('mock_preview_field_mappings')}</h4>
<table class="pagetable">
    <thead>
        <tr>
            <th>{$mod->Lang('old_id')}</th>
            <th>{$mod->Lang('name')}</th>
            <th>{$mod->Lang('cgblog_type')}</th>
            <th>{$mod->Lang('lise_type')}</th>
            <th>{$mod->Lang('alias')}</th>
            <th>{$mod->Lang('value_count')}</th>
            <th>{$mod->Lang('options')}</th>
        </tr>
    </thead>
    <tbody>
        {foreach from=$mock_preview.field_mappings item=mapping}
            <tr>
                <td>{$mapping.old_id}</td>
                <td>{$mapping.name}</td>
                <td>{$mapping.source_type}</td>
                <td>{$mapping.target_type}</td>
                <td>{$mapping.target_alias}</td>
                <td>{$mapping.value_count}</td>
                <td>
                    {foreach from=$mapping.options key=option_name item=option_value}
                        <code>{$option_name}</code>: {$option_value}<br />
                    {/foreach}
                </td>
            </tr>
        {/foreach}
    </tbody>
</table>

<h4>{$mod->Lang('mock_preview_warnings')}</h4>
{foreach from=$mock_preview.warnings key=warning_group item=warnings}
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

<h4>{$mod->Lang('mock_preview_aliases')}</h4>
<details>
    <summary>{$mod->Lang('show_article_aliases')}</summary>
    <table class="pagetable">
        <thead>
            <tr>
                <th>{$mod->Lang('old_id')}</th>
                <th>{$mod->Lang('title')}</th>
                <th>{$mod->Lang('source')}</th>
                <th>{$mod->Lang('alias')}</th>
                <th>{$mod->Lang('active')}</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$mock_preview.article_aliases item=article}
                <tr>
                    <td>{$article.old_id}</td>
                    <td>{$article.title}</td>
                    <td>{$article.source}</td>
                    <td>{$article.target_alias}</td>
                    <td>{$article.active}</td>
                </tr>
            {/foreach}
        </tbody>
    </table>
</details>

<h4>{$mod->Lang('mock_preview_assets')}</h4>
<details>
    <summary>{$mod->Lang('show_asset_plan')}</summary>
    <table class="pagetable">
        <thead>
            <tr>
                <th>{$mod->Lang('old_article_id')}</th>
                <th>{$mod->Lang('field')}</th>
                <th>{$mod->Lang('source')}</th>
                <th>{$mod->Lang('target')}</th>
                <th>{$mod->Lang('action')}</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$mock_preview.asset_plan item=asset}
                <tr>
                    <td>{$asset.old_article_id}</td>
                    <td>{$asset.field}</td>
                    <td>{$asset.source}</td>
                    <td>{$asset.target}</td>
                    <td>{$asset.action}</td>
                </tr>
            {/foreach}
        </tbody>
    </table>
</details>

<h4>{$mod->Lang('mock_preview_source_details')}</h4>
<details>
    <summary>{$mod->Lang('show_articles')}</summary>
    <table class="pagetable">
        <thead>
            <tr>
                <th>{$mod->Lang('old_id')}</th>
                <th>{$mod->Lang('title')}</th>
                <th>{$mod->Lang('status')}</th>
                <th>{$mod->Lang('author')}</th>
                <th>{$mod->Lang('url')}</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$mock_preview.details.articles item=article}
                <tr>
                    <td>{$article.cgblog_id}</td>
                    <td>{$article.cgblog_title}</td>
                    <td>{$article.status}</td>
                    <td>{$article.author}</td>
                    <td>{$article.url}</td>
                </tr>
            {/foreach}
        </tbody>
    </table>
</details>

<details>
    <summary>{$mod->Lang('show_categories')}</summary>
    <table class="pagetable">
        <thead>
            <tr>
                <th>{$mod->Lang('old_id')}</th>
                <th>{$mod->Lang('name')}</th>
                <th>{$mod->Lang('parent_id')}</th>
                <th>{$mod->Lang('hierarchy')}</th>
                <th>{$mod->Lang('description')}</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$mock_preview.details.categories item=category}
                <tr>
                    <td>{$category.id}</td>
                    <td>{$category.name}</td>
                    <td>{$category.parent_id}</td>
                    <td>{$category.hierarchy}</td>
                    <td>{$category.description}</td>
                </tr>
            {/foreach}
        </tbody>
    </table>
</details>

<details>
    <summary>{$mod->Lang('show_fielddefs')}</summary>
    <table class="pagetable">
        <thead>
            <tr>
                <th>{$mod->Lang('old_id')}</th>
                <th>{$mod->Lang('name')}</th>
                <th>{$mod->Lang('cgblog_type')}</th>
                <th>{$mod->Lang('public')}</th>
                <th>{$mod->Lang('item_order')}</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$mock_preview.details.fielddefs item=fielddef}
                <tr>
                    <td>{$fielddef.id}</td>
                    <td>{$fielddef.name}</td>
                    <td>{$fielddef.type}</td>
                    <td>{$fielddef.public}</td>
                    <td>{$fielddef.item_order}</td>
                </tr>
            {/foreach}
        </tbody>
    </table>
</details>
