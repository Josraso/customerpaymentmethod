{*
 * CustomerPaymentMethod - Admin list template
 * Standalone: NO usa {extends} para evitar doble renderizado
 *}

<div class="panel" id="cpm-panel">
    <div class="panel-heading">
        <i class="icon-credit-card"></i>
        {l s='Métodos de Pago por Cliente' mod='customerpaymentmethod'}
        <span class="badge" style="margin-left:8px; background:#6c757d;">{$total}</span>
    </div>

    {* ---- BARRA FILTROS ---- *}
    <div class="row" style="margin-bottom:15px; margin-top:10px;">
        <div class="col-lg-9 col-md-8">
            <form method="GET" action="{$controller_url|escape:'html':'UTF-8'}" class="form-inline" id="cpm-filter-form">
                <input type="hidden" name="controller" value="AdminCustomerPaymentMethod">
                <input type="hidden" name="token" value="{$token|escape:'html':'UTF-8'}">
                <input type="hidden" name="page" value="1">

                <div class="input-group" style="margin-right:6px; display:inline-flex; vertical-align:middle;">
                    <span class="input-group-addon"><i class="icon-search"></i></span>
                    <input type="text"
                           name="filter_search"
                           class="form-control"
                           placeholder="{l s='Nombre, email o ID forma de pago...' mod='customerpaymentmethod'}"
                           value="{$filter_search|escape:'html':'UTF-8'}"
                           style="width:240px;">
                </div>

                <select name="filter_module"
                        class="form-control"
                        style="margin-right:6px; display:inline-block; width:auto; vertical-align:middle;">
                    <option value="">{l s='— Todos los métodos —' mod='customerpaymentmethod'}</option>
                    {foreach from=$payment_modules key=mod_name item=mod_label}
                        <option value="{$mod_name|escape:'html':'UTF-8'}"
                                data-id-module="{$mod_label.id_module|intval}"
                                {if $filter_module == $mod_name}selected{/if}>
                            {if $mod_label.id_module}[ID:{$mod_label.id_module}] {/if}{$mod_label.label|escape:'html':'UTF-8'}
                        </option>
                    {/foreach}
                </select>

                <button type="submit" class="btn btn-default" style="vertical-align:middle;">
                    <i class="icon-filter"></i> {l s='Filtrar' mod='customerpaymentmethod'}
                </button>
                {if $filter_search || $filter_module}
                    <a href="{$controller_url|escape:'html':'UTF-8'}"
                       class="btn btn-default" style="vertical-align:middle;">
                        <i class="icon-remove"></i> {l s='Limpiar' mod='customerpaymentmethod'}
                    </a>
                {/if}
            </form>
        </div>
        <div class="col-lg-3 col-md-4 text-right" style="padding-top:2px;">
            <button class="btn btn-primary btn-sm" id="cpm-btn-new">
                <i class="icon-plus"></i> {l s='Nueva asignación' mod='customerpaymentmethod'}
            </button>
            <button class="btn btn-warning btn-sm" id="cpm-btn-bulk" style="margin-left:4px;">
                <i class="icon-edit"></i> {l s='Masiva' mod='customerpaymentmethod'}
            </button>
        </div>
    </div>

    {* Aviso filtro activo *}
    {if $filter_search || $filter_module}
        <div class="alert alert-info" style="padding:6px 12px; margin-bottom:10px;">
            <i class="icon-filter"></i>
            {l s='Filtro activo.' mod='customerpaymentmethod'}
            {if $filter_module && isset($payment_modules[$filter_module])}
                {l s='Método:' mod='customerpaymentmethod'} <strong>{$payment_modules[$filter_module].label|escape:'html':'UTF-8'}</strong>
            {/if}
            {if $filter_search}
                {l s='Búsqueda:' mod='customerpaymentmethod'} <strong>"{$filter_search|escape:'html':'UTF-8'}"</strong>
            {/if}
            — <strong>{$total}</strong> {l s='resultado(s).' mod='customerpaymentmethod'}
        </div>
    {/if}

    {* ---- TABLA ---- *}
    <div class="table-responsive">
        <table class="table table-bordered table-hover" id="cpm-table">
            <thead>
                <tr class="nodrag nodrop">
                    <th style="width:32px; text-align:center;">
                        <input type="checkbox" id="cpm-check-all">
                    </th>
                    <th>
                        <a href="{$controller_url|escape:'html':'UTF-8'}&filter_module={$filter_module|escape:'url':'UTF-8'}&filter_search={$filter_search|escape:'url':'UTF-8'}&order_by=c.lastname&order_way={if $order_by=='c.lastname' && $order_way=='ASC'}DESC{else}ASC{/if}&page=1">
                            {l s='Cliente' mod='customerpaymentmethod'}
                            {if $order_by=='c.lastname'}<i class="icon-caret-{if $order_way=='ASC'}up{else}down{/if}"></i>{/if}
                        </a>
                    </th>
                    <th>
                        <a href="{$controller_url|escape:'html':'UTF-8'}&filter_module={$filter_module|escape:'url':'UTF-8'}&filter_search={$filter_search|escape:'url':'UTF-8'}&order_by=c.email&order_way={if $order_by=='c.email' && $order_way=='ASC'}DESC{else}ASC{/if}&page=1">
                            {l s='Email' mod='customerpaymentmethod'}
                            {if $order_by=='c.email'}<i class="icon-caret-{if $order_way=='ASC'}up{else}down{/if}"></i>{/if}
                        </a>
                    </th>
                    <th>
                        <a href="{$controller_url|escape:'html':'UTF-8'}&filter_module={$filter_module|escape:'url':'UTF-8'}&filter_search={$filter_search|escape:'url':'UTF-8'}&order_by=cpm.payment_module&order_way={if $order_by=='cpm.payment_module' && $order_way=='ASC'}DESC{else}ASC{/if}&page=1">
                            {l s='Método de pago' mod='customerpaymentmethod'}
                            {if $order_by=='cpm.payment_module'}<i class="icon-caret-{if $order_way=='ASC'}up{else}down{/if}"></i>{/if}
                        </a>
                    </th>
                    <th>
                        <a href="{$controller_url|escape:'html':'UTF-8'}&filter_module={$filter_module|escape:'url':'UTF-8'}&filter_search={$filter_search|escape:'url':'UTF-8'}&order_by=cpm.payment_id&order_way={if $order_by=='cpm.payment_id' && $order_way=='ASC'}DESC{else}ASC{/if}&page=1">
                            {l s='ID forma de pago' mod='customerpaymentmethod'}
                            {if $order_by=='cpm.payment_id'}<i class="icon-caret-{if $order_way=='ASC'}up{else}down{/if}"></i>{/if}
                        </a>
                    </th>
                    <th>
                        <a href="{$controller_url|escape:'html':'UTF-8'}&filter_module={$filter_module|escape:'url':'UTF-8'}&filter_search={$filter_search|escape:'url':'UTF-8'}&order_by=cpm.date_upd&order_way={if $order_by=='cpm.date_upd' && $order_way=='ASC'}DESC{else}ASC{/if}&page=1">
                            {l s='Actualizado' mod='customerpaymentmethod'}
                            {if $order_by=='cpm.date_upd'}<i class="icon-caret-{if $order_way=='ASC'}up{else}down{/if}"></i>{/if}
                        </a>
                    </th>
                    <th style="width:80px;">{l s='Acciones' mod='customerpaymentmethod'}</th>
                </tr>
            </thead>
            <tbody>
                {if $rows|@count == 0}
                    <tr>
                        <td colspan="7" class="text-center" style="padding:40px; color:#888;">
                            <i class="icon-warning-sign" style="font-size:2em; display:block; margin-bottom:8px;"></i>
                            {if $filter_search || $filter_module}
                                {l s='No hay asignaciones con ese filtro.' mod='customerpaymentmethod'}
                                <br><a href="{$controller_url|escape:'html':'UTF-8'}">{l s='Ver todas' mod='customerpaymentmethod'}</a>
                            {else}
                                {l s='Todavía no hay clientes con método de pago asignado.' mod='customerpaymentmethod'}
                                <br>
                                <button class="btn btn-primary btn-sm cpm-btn-new-alt" style="margin-top:10px;">
                                    <i class="icon-plus"></i> {l s='Crear primera asignación' mod='customerpaymentmethod'}
                                </button>
                            {/if}
                        </td>
                    </tr>
                {else}
                    {foreach from=$rows item=row}
                    <tr>
                        <td style="text-align:center;">
                            <input type="checkbox" class="cpm-check-row" value="{$row.id_customer|intval}">
                        </td>
                        <td>
                            <strong>{$row.lastname|escape:'html':'UTF-8'}, {$row.firstname|escape:'html':'UTF-8'}</strong>
                            <br><small class="text-muted">ID #{$row.id_customer|intval}</small>
                        </td>
                        <td>{$row.email|escape:'html':'UTF-8'}</td>
                        <td>
                            {if isset($payment_modules[$row.payment_module])}
                                <span class="label label-info">[ID:{$payment_modules[$row.payment_module].id_module}] {$payment_modules[$row.payment_module].label|escape:'html':'UTF-8'}</span>
                            {else}
                                <span class="label label-default">{$row.payment_module|escape:'html':'UTF-8'}</span>
                            {/if}
                        </td>
                        <td>
                            {if $row.payment_id}
                                <code>{$row.payment_id|escape:'html':'UTF-8'}</code>
                            {else}
                                <span class="text-muted">—</span>
                            {/if}
                        </td>
                        <td><small class="text-muted">{$row.date_upd|escape:'html':'UTF-8'}</small></td>
                        <td style="white-space:nowrap;">
                            <button class="btn btn-xs btn-default cpm-btn-edit"
                                    data-id-customer="{$row.id_customer|intval}"
                                    data-firstname="{$row.firstname|escape:'html':'UTF-8'}"
                                    data-lastname="{$row.lastname|escape:'html':'UTF-8'}"
                                    data-module="{$row.payment_module|escape:'html':'UTF-8'}"
                                    data-erp="{$row.payment_id|escape:'html':'UTF-8'}"
                                    title="{l s='Editar' mod='customerpaymentmethod'}">
                                <i class="icon-pencil"></i>
                            </button>
                            <button class="btn btn-xs btn-danger cpm-btn-delete"
                                    data-id-customer="{$row.id_customer|intval}"
                                    data-name="{$row.lastname|escape:'html':'UTF-8'}, {$row.firstname|escape:'html':'UTF-8'}"
                                    title="{l s='Eliminar asignación' mod='customerpaymentmethod'}">
                                <i class="icon-trash"></i>
                            </button>
                        </td>
                    </tr>
                    {/foreach}
                {/if}
            </tbody>
        </table>
    </div>

    {* ---- PAGINACIÓN ---- *}
    {if $nb_pages > 1}
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; margin-top:10px;">
        <p class="text-muted" style="margin:0;">
            {l s='Total:' mod='customerpaymentmethod'} <strong>{$total}</strong>
            — {l s='Página' mod='customerpaymentmethod'} <strong>{$page}</strong> / <strong>{$nb_pages}</strong>
        </p>
        <ul class="pagination pagination-sm" style="margin:0;">
            {if $page > 1}
                <li><a href="{$controller_url|escape:'html':'UTF-8'}&filter_module={$filter_module|escape:'url':'UTF-8'}&filter_search={$filter_search|escape:'url':'UTF-8'}&order_by={$order_by|escape:'url':'UTF-8'}&order_way={$order_way}&page={$page-1}">&laquo;</a></li>
            {/if}
            {for $p=1 to $nb_pages}
                <li class="{if $p==$page}active{/if}">
                    <a href="{$controller_url|escape:'html':'UTF-8'}&filter_module={$filter_module|escape:'url':'UTF-8'}&filter_search={$filter_search|escape:'url':'UTF-8'}&order_by={$order_by|escape:'url':'UTF-8'}&order_way={$order_way}&page={$p}">{$p}</a>
                </li>
            {/for}
            {if $page < $nb_pages}
                <li><a href="{$controller_url|escape:'html':'UTF-8'}&filter_module={$filter_module|escape:'url':'UTF-8'}&filter_search={$filter_search|escape:'url':'UTF-8'}&order_by={$order_by|escape:'url':'UTF-8'}&order_way={$order_way}&page={$page+1}">&raquo;</a></li>
            {/if}
        </ul>
    </div>
    {/if}

</div>{* /panel *}


{* ================================================================== *}
{* MODAL: Nueva asignación / Editar                                    *}
{* ================================================================== *}
<div class="modal fade" id="cpm-modal-assign" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" id="cpm-modal-title">
                    <i class="icon-credit-card"></i>
                    {l s='Asignar método de pago' mod='customerpaymentmethod'}
                </h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="cpm-modal-id-customer" value="">

                {* Búsqueda de cliente — solo visible en modo "nuevo" *}
                <div class="form-group" id="cpm-customer-search-group" style="position:relative;">
                    <label for="cpm-customer-search">
                        {l s='Buscar cliente' mod='customerpaymentmethod'} <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-addon"><i class="icon-search"></i></span>
                        <input type="text"
                               id="cpm-customer-search"
                               class="form-control"
                               autocomplete="off"
                               placeholder="{l s='Escribe nombre, apellido o email (mín. 2 caracteres)...' mod='customerpaymentmethod'}">
                    </div>
                    <ul id="cpm-customer-results"
                        class="list-group"
                        style="position:absolute; z-index:9999; width:100%; max-height:220px; overflow-y:auto;
                               display:none; border:1px solid #ccc; border-radius:0 0 4px 4px;
                               box-shadow:0 4px 8px rgba(0,0,0,.15); background:#fff;">
                    </ul>
                </div>

                {* Cliente ya seleccionado *}
                <div id="cpm-customer-selected" class="alert alert-success" style="display:none; margin-bottom:12px;">
                    <i class="icon-user"></i>
                    <span id="cpm-customer-selected-text"></span>
                    <button type="button" id="cpm-customer-clear" class="btn btn-xs btn-default pull-right">
                        <i class="icon-remove"></i> {l s='Cambiar' mod='customerpaymentmethod'}
                    </button>
                </div>

                <div class="form-group">
                    <label for="cpm-modal-payment-module">
                        {l s='Método de pago' mod='customerpaymentmethod'} <span class="text-danger">*</span>
                    </label>
                    <select id="cpm-modal-payment-module" class="form-control">
                        <option value="">{l s='— Selecciona un método —' mod='customerpaymentmethod'}</option>
                        {foreach from=$payment_modules key=mod_name item=mod_label}
                            <option value="{$mod_name|escape:'html':'UTF-8'}"
                                    data-id-module="{$mod_label.id_module|intval}">{if $mod_label.id_module}[ID:{$mod_label.id_module}] {/if}{$mod_label.label|escape:'html':'UTF-8'}</option>
                        {/foreach}
                    </select>
                </div>

                <div class="form-group">
                    <label for="cpm-modal-payment-id">
                        {l s='ID forma de pago' mod='customerpaymentmethod'}
                        <small class="text-muted">{l s='(opcional)' mod='customerpaymentmethod'}</small>
                    </label>
                    <input type="text"
                           id="cpm-modal-payment-id"
                           class="form-control"
                           placeholder="{l s='Ej: 3, ps_wirepayment, TRANSF...' mod='customerpaymentmethod'}">
                    <small class="help-block">
                        {l s='ID del método de pago en PrestaShop. Lo usa el ERP para identificar la forma de cobro.' mod='customerpaymentmethod'}
                    </small>
                </div>

                <div id="cpm-modal-message" style="display:none;" class="alert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    {l s='Cancelar' mod='customerpaymentmethod'}
                </button>
                <button type="button" class="btn btn-primary" id="cpm-modal-save">
                    <i class="icon-save"></i> {l s='Guardar' mod='customerpaymentmethod'}
                </button>
            </div>
        </div>
    </div>
</div>


{* ================================================================== *}
{* MODAL: Asignación masiva                                            *}
{* ================================================================== *}
<div class="modal fade" id="cpm-modal-bulk" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">
                    <i class="icon-edit"></i>
                    {l s='Asignación masiva' mod='customerpaymentmethod'}
                </h4>
            </div>
            <div class="modal-body">
                <div id="cpm-bulk-count" class="alert alert-info">
                    {l s='Marca filas en la tabla y luego usa este botón para asignarles el mismo método.' mod='customerpaymentmethod'}
                </div>
                <div class="form-group">
                    <label>{l s='Método de pago a asignar' mod='customerpaymentmethod'} <span class="text-danger">*</span></label>
                    <select id="cpm-bulk-module" class="form-control">
                        <option value="">{l s='— Selecciona —' mod='customerpaymentmethod'}</option>
                        {foreach from=$payment_modules key=mod_name item=mod_label}
                            <option value="{$mod_name|escape:'html':'UTF-8'}"
                                    data-id-module="{$mod_label.id_module|intval}">{if $mod_label.id_module}[ID:{$mod_label.id_module}] {/if}{$mod_label.label|escape:'html':'UTF-8'}</option>
                        {/foreach}
                    </select>
                </div>
                <div class="form-group">
                    <label>
                        {l s='ID forma de pago' mod='customerpaymentmethod'}
                        <small class="text-muted">{l s='(opcional)' mod='customerpaymentmethod'}</small>
                    </label>
                    <input type="text" id="cpm-bulk-payment-id" class="form-control" placeholder="Ej: TRANSF">
                </div>
                <div id="cpm-bulk-message" style="display:none;" class="alert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    {l s='Cancelar' mod='customerpaymentmethod'}
                </button>
                <button type="button" class="btn btn-warning" id="cpm-bulk-save">
                    <i class="icon-edit"></i> {l s='Aplicar a seleccionados' mod='customerpaymentmethod'}
                </button>
            </div>
        </div>
    </div>
</div>


{* ================================================================== *}
{* JS                                                                  *}
{* ================================================================== *}
<script>
var CPM_AJAX_URL = "{$ajax_url|escape:'javascript':'UTF-8'}";
var CPM_TOKEN    = "{$token|escape:'javascript':'UTF-8'}";
</script>
<script src="{$cpm_js_url|escape:'html':'UTF-8'}?v=1.0.5"></script>
