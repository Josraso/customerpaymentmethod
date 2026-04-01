<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade 1.0.0 → 1.0.1
 * - Renombra columna erp_payment_id → payment_id
 */
function upgrade_module_1_0_1($module)
{
    $db = Db::getInstance();
    $cols = $db->executeS('SHOW COLUMNS FROM `' . _DB_PREFIX_ . 'customer_payment_method` LIKE \'erp_payment_id\'');
    if (!empty($cols)) {
        $db->execute(
            'ALTER TABLE `' . _DB_PREFIX_ . 'customer_payment_method`
             CHANGE `erp_payment_id` `payment_id` VARCHAR(64) DEFAULT NULL'
        );
    }
    return true;
}
