<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Registra los hooks nuevos y quita el override, la pestaña y los archivos antiguos.
 */
function upgrade_module_1_1_0($module)
{
    $ok = $module->setup();
    CustomerPaymentMethodModel::removeOrphans();

    return $ok;
}
