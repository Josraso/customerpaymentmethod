<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade 1.0.1 → 1.0.2
 * - Registra el hook correcto para PS8: actionPresentPaymentOptions
 * - Elimina hooks anteriores incorrectos
 */
function upgrade_module_1_0_2($module)
{
    // Quitar hooks incorrectos de versiones anteriores
    $module->unregisterHook('paymentOptions');
    $module->unregisterHook('actionPaymentOptionsFilter');
    $module->unregisterHook('displayPaymentReturn');
    $module->unregisterHook('actionFrontControllerSetMedia');

    // Registrar el hook correcto PS8
    $module->registerHook('actionPresentPaymentOptions');

    return true;
}
