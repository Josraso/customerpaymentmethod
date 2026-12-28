<div id="cpm-picker" data-url="{$cpm_search_url|escape:'html':'UTF-8'}" style="position:relative">
  <div class="input-group">
    <span class="input-group-addon"><i class="icon-search"></i></span>
    <input type="text" id="cpm-search" class="form-control" autocomplete="off" placeholder="{l s='Busca por nombre, email, empresa o ID' mod='customerpaymentmethod'}">
  </div>
  <div id="cpm-results" class="list-group" style="display:none;position:absolute;left:0;right:0;z-index:1000;max-height:260px;overflow-y:auto"
       data-empty="{l s='No hay clientes que coincidan' mod='customerpaymentmethod'}"
       data-error="{l s='No se ha podido buscar: el servidor no ha respondido bien. Recarga la página y vuelve a probar.' mod='customerpaymentmethod'}"
       data-current="{l s='ahora:' mod='customerpaymentmethod'}"></div>
  <div id="cpm-chips" style="margin-top:8px" data-remove="{l s='Quitar' mod='customerpaymentmethod'}">
    {foreach from=$cpm_selected item=customer}
      <span class="btn btn-default btn-sm" style="margin:0 4px 4px 0" data-id="{$customer.id|intval}">
        <input type="hidden" name="cpm_customers[]" value="{$customer.id|intval}">
        {$customer.name|escape:'html':'UTF-8'} (#{$customer.id|intval})
        <i class="icon-remove cpm-remove" title="{l s='Quitar' mod='customerpaymentmethod'}"></i>
      </span>
    {/foreach}
  </div>
</div>
<script src="{$cpm_js|escape:'html':'UTF-8'}" defer></script>
