<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_0_3($module)
{
    // Solo aplica en PS 1.7
    if (version_compare(_PS_VERSION_, '8.0.0', '>=')) {
        return true;
    }

    $module->unregisterHook('paymentOptions');
    $module->unregisterHook('actionPaymentOptionsFilter');
    $module->unregisterHook('actionPresentPaymentOptions');

    // Llamamos al método privado a través de reflexión ya que upgrade
    // no tiene acceso directo, pero el módulo sí lo expone vía install
    $dst_dir = _PS_ROOT_DIR_ . '/override/classes/checkout/';
    $dst     = $dst_dir . 'PaymentOptionsFinder.php';

    if (!is_dir($dst_dir)) {
        mkdir($dst_dir, 0755, true);
    }

    if (file_exists($dst)) {
        Configuration::updateValue('CPM_OVERRIDE_PREEXISTED', 1);
        return true;
    }

    Configuration::updateValue('CPM_OVERRIDE_PREEXISTED', 0);

    // Reinstalamos usando el módulo directamente
    $module->install();

    return true;
}
