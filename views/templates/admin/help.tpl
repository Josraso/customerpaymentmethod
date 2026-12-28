<div class="panel">
  <div class="panel-heading"><i class="icon-question-circle"></i> {l s='Cómo funciona' mod='customerpaymentmethod'}</div>
  <ul>
    <li>{l s='Los clientes del listado solo ven el método que les has puesto. Los demás clientes ven todos, como siempre.' mod='customerpaymentmethod'}</li>
    <li>{l s='El método asignado sigue respetando las restricciones de la tienda por país, moneda, grupo y transportista.' mod='customerpaymentmethod'}</li>
    <li>{l s='Los pedidos a 0 € se pueden terminar siempre.' mod='customerpaymentmethod'}</li>
    <li>{l s='Si un cliente limitado se crea otra cuenta, la cuenta nueva no tiene límite hasta que la añadas aquí.' mod='customerpaymentmethod'}</li>
    {if $cpm_is_17 && $cpm_override_clean}
      <li><i class="icon-check text-success"></i> {l s='Comprobado: no queda ningún override de este módulo en la tienda.' mod='customerpaymentmethod'}</li>
    {/if}
  </ul>
</div>
