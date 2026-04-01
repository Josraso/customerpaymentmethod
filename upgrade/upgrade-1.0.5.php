<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade 1.0.5
 * - Sin cambios de esquema SQL.
 * - Mejoras de código: race condition en assignToCustomer resuelto con
 *   INSERT ON DUPLICATE KEY UPDATE, bulkAssign reducido a query batch,
 *   búsqueda por id_customer en listado y modal, auto-relleno de payment_id,
 *   eliminación de código muerto en hookActionPresentPaymentOptions.
 */
function upgrade_module_1_0_5($module)
{
    return true;
}
