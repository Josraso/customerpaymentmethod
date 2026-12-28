<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Quita hooks de versiones anteriores. Los actuales los registra la 1.1.0.
 */
function upgrade_module_1_0_2($module)
{
    foreach (array('paymentOptions', 'actionPaymentOptionsFilter', 'displayPaymentReturn', 'actionFrontControllerSetMedia') as $hook) {
        $module->unregisterHook($hook);
    }

    return true;
}
