<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Esta versión instalaba un override en PrestaShop 1.7. Desde la 1.1.0 no se usa.
 */
function upgrade_module_1_0_3($module)
{
    return true;
}
