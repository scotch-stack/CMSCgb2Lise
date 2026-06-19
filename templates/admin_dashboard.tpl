<h3>{$friendly_name} <span class="version">{$version}</span></h3>

<p>{$stage_message}</p>

<h4>{$mod->Lang('dependencies')}</h4>
<table class="pagetable">
    <thead>
        <tr>
            <th>{$mod->Lang('module')}</th>
            <th>{$mod->Lang('minimum_version')}</th>
            <th>{$mod->Lang('installed_version')}</th>
            <th>{$mod->Lang('status')}</th>
        </tr>
    </thead>
    <tbody>
        {foreach from=$dependencies item=dependency}
            <tr class="{if $dependency.ok}row1{else}row2{/if}">
                <td>{$dependency.name}</td>
                <td>{$dependency.minimum_version}</td>
                <td>{if $dependency.installed}{$dependency.installed_version}{else}{$mod->Lang('not_installed')}{/if}</td>
                <td>{$dependency.status}</td>
            </tr>
        {/foreach}
    </tbody>
</table>

<h4>{$mod->Lang('future_stages')}</h4>
<ul>
    <li>{$mod->Lang('future_stage_static_data')}</li>
    <li>{$mod->Lang('future_stage_mock_import')} - {$mod->Lang('stage_status_current')}</li>
    <li>{$mod->Lang('future_stage_audit')}</li>
    <li>{$mod->Lang('future_stage_live_import')}</li>
</ul>
