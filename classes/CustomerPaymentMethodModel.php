<?php
/**
 * Asignaciones cliente > método de pago (tabla customer_payment_method).
 *
 * La columna payment_id ya no se usa en pantalla. Se conserva por si un programa
 * externo la necesita.
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class CustomerPaymentMethodModel
{
    /** @var array|null */
    protected static $modules;

    public static function createTable()
    {
        return Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'customer_payment_method` (
                `id_customer_payment` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_customer` INT(11) UNSIGNED NOT NULL,
                `payment_module` VARCHAR(64) NOT NULL,
                `payment_id` VARCHAR(64) DEFAULT NULL,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_customer_payment`),
                UNIQUE KEY `idx_customer` (`id_customer`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    /**
     * Borra las asignaciones de clientes que ya no existen.
     */
    public static function removeOrphans()
    {
        return Db::getInstance()->execute(
            'DELETE cpm FROM `' . _DB_PREFIX_ . 'customer_payment_method` cpm
            LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = cpm.`id_customer`
            WHERE c.`id_customer` IS NULL'
        );
    }

    /**
     * Módulo de pago asignado al cliente, o null si no tiene límite.
     */
    public static function getModuleByCustomer($idCustomer)
    {
        $module = Db::getInstance()->getValue(
            'SELECT `payment_module` FROM `' . _DB_PREFIX_ . 'customer_payment_method`
            WHERE `id_customer` = ' . (int) $idCustomer
        );

        return $module ? (string) $module : null;
    }

    /**
     * @return int|false clientes asignados, o false si falla la base de datos
     */
    public static function assign(array $ids, $module)
    {
        $ids = self::cleanIds($ids);
        if (!$ids) {
            return 0;
        }

        return self::assignWhere('c.`id_customer` IN (' . implode(',', $ids) . ')', $module, true);
    }

    /**
     * @return int|false clientes asignados, o false si falla la base de datos
     */
    public static function assignGroup($idGroup, $module, $overwrite)
    {
        return self::assignWhere(
            'c.`id_customer` IN (
                SELECT cg.`id_customer` FROM `' . _DB_PREFIX_ . 'customer_group` cg WHERE cg.`id_group` = ' . (int) $idGroup . '
            )',
            $module,
            $overwrite
        );
    }

    protected static function assignWhere($where, $module, $overwrite)
    {
        $db = Db::getInstance();
        $from = ' FROM `' . _DB_PREFIX_ . 'customer` c
            LEFT JOIN `' . _DB_PREFIX_ . 'customer_payment_method` cpm ON cpm.`id_customer` = c.`id_customer`
            WHERE ' . $where . self::customerRestriction()
            . ($overwrite ? '' : ' AND cpm.`id_customer` IS NULL');

        $rows = $db->executeS('SELECT c.`id_customer`' . $from, true, false);
        if (!is_array($rows)) {
            return false;
        }

        $now = pSQL(date('Y-m-d H:i:s'));
        $module = pSQL($module);
        foreach (array_chunk($rows, 500) as $chunk) {
            $values = array();
            foreach ($chunk as $row) {
                $values[] = '(' . (int) $row['id_customer'] . ', \'' . $module . '\', \'' . $now . '\', \'' . $now . '\')';
            }
            // payment_id va antes: al cambiar de método, el código antiguo deja de valer
            $ok = $db->execute(
                'INSERT INTO `' . _DB_PREFIX_ . 'customer_payment_method`
                    (`id_customer`, `payment_module`, `date_add`, `date_upd`)
                VALUES ' . implode(', ', $values) . '
                ON DUPLICATE KEY UPDATE
                    `payment_id` = IF(`payment_module` = \'' . $module . '\', `payment_id`, NULL),
                    `payment_module` = \'' . $module . '\',
                    `date_upd` = \'' . $now . '\''
            );
            if (!$ok) {
                return false;
            }
        }

        return count($rows);
    }

    public static function remove(array $ids)
    {
        $ids = self::cleanIds($ids);

        return !$ids || Db::getInstance()->delete('customer_payment_method', '`id_customer` IN (' . implode(',', $ids) . ')');
    }

    /**
     * Clientes limitados por módulo de pago: ['modulo' => total].
     */
    public static function countByModule()
    {
        $rows = Db::getInstance()->executeS(
            'SELECT cpm.`payment_module`, COUNT(*) AS total
            FROM `' . _DB_PREFIX_ . 'customer_payment_method` cpm
            INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = cpm.`id_customer`
            GROUP BY cpm.`payment_module`
            ORDER BY cpm.`payment_module`',
            true,
            false
        );
        $result = array();
        foreach ($rows ? $rows : array() as $row) {
            $result[$row['payment_module']] = (int) $row['total'];
        }

        return $result;
    }

    /**
     * Listado de la configuración.
     */
    public static function getList(array $filters, $orderBy, $orderWay, $page, $limit)
    {
        $columns = array(
            'id_customer' => 'cpm.`id_customer`',
            'customer' => 'CONCAT(c.`firstname`, \' \', c.`lastname`)',
            'email' => 'c.`email`',
            'payment_module' => 'cpm.`payment_module`',
            'date_upd' => 'cpm.`date_upd`',
        );

        $where = '1';
        foreach ($filters as $field => $value) {
            if ($field === 'id_customer') {
                $where .= ' AND cpm.`id_customer` = ' . (int) $value;
            } elseif ($field === 'payment_module') {
                $where .= ' AND cpm.`payment_module` = \'' . pSQL($value) . '\'';
            } elseif (isset($columns[$field])) {
                $like = '%' . pSQL($value) . '%';
                $where .= ' AND ' . $columns[$field] . ' LIKE \'' . $like . '\'';
            }
        }

        $from = ' FROM `' . _DB_PREFIX_ . 'customer_payment_method` cpm
            INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = cpm.`id_customer`
            WHERE ' . $where;
        $db = Db::getInstance();
        $total = (int) $db->getValue('SELECT COUNT(*)' . $from, false);

        $limit = max(1, (int) $limit);
        $page = min(max(1, (int) $page), max(1, (int) ceil($total / $limit)));
        $order = isset($columns[$orderBy]) ? $columns[$orderBy] : $columns['customer'];

        $rows = $db->executeS(
            'SELECT cpm.`id_customer`, cpm.`payment_module`, cpm.`date_upd`, c.`email`,
                CONCAT(c.`firstname`, \' \', c.`lastname`) AS customer' . $from . '
            ORDER BY ' . $order . ($orderWay === 'desc' ? ' DESC' : ' ASC') . ', cpm.`id_customer` ASC
            LIMIT ' . (($page - 1) * $limit) . ', ' . $limit,
            true,
            false
        );

        return array('rows' => $rows ? $rows : array(), 'total' => $total);
    }

    /**
     * Busca clientes por ID, nombre, apellidos, email o empresa.
     */
    public static function searchCustomers($query)
    {
        $query = trim($query);
        if ($query === '') {
            return array();
        }
        $like = '%' . pSQL($query) . '%';
        $where = '(CONCAT(c.`firstname`, \' \', c.`lastname`) LIKE \'' . $like . '\'
            OR c.`email` LIKE \'' . $like . '\'
            OR c.`company` LIKE \'' . $like . '\'';
        if (ctype_digit($query)) {
            $where .= ' OR c.`id_customer` = ' . (int) $query;
        }

        return self::selectCustomers($where . ')', 30);
    }

    public static function getCustomers(array $ids)
    {
        $ids = self::cleanIds($ids);

        return $ids ? self::selectCustomers('c.`id_customer` IN (' . implode(',', $ids) . ')', count($ids)) : array();
    }

    protected static function selectCustomers($where, $limit)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_customer`, c.`firstname`, c.`lastname`, c.`email`, cpm.`payment_module`
            FROM `' . _DB_PREFIX_ . 'customer` c
            LEFT JOIN `' . _DB_PREFIX_ . 'customer_payment_method` cpm ON cpm.`id_customer` = c.`id_customer`
            WHERE ' . $where . self::customerRestriction() . '
            ORDER BY c.`firstname`, c.`lastname`
            LIMIT ' . (int) $limit,
            true,
            false
        );

        return $rows ? $rows : array();
    }

    /** Solo clientes con cuenta, y de la tienda que se está gestionando */
    protected static function customerRestriction()
    {
        return ' AND c.`deleted` = 0 AND c.`is_guest` = 0' . Shop::addSqlRestriction(Shop::SHARE_CUSTOMER, 'c');
    }

    /**
     * Grupos de clientes, sin los de visitantes e invitados.
     */
    public static function getGroups($idLang)
    {
        $skip = array((int) Configuration::get('PS_UNIDENTIFIED_GROUP'), (int) Configuration::get('PS_GUEST_GROUP'));
        $groups = array();
        foreach (Group::getGroups((int) $idLang) as $group) {
            if (!in_array((int) $group['id_group'], $skip, true)) {
                $groups[] = array('id_group' => (int) $group['id_group'], 'name' => $group['name']);
            }
        }

        return $groups;
    }

    /**
     * Módulos de pago instalados: ['nombre' => ['label' => ..., 'enabled' => bool]].
     */
    public static function getPaymentModules()
    {
        if (self::$modules !== null) {
            return self::$modules;
        }

        self::$modules = array();
        $installed = PaymentModule::getInstalledPaymentModules();
        foreach ($installed ? $installed : array() as $row) {
            if ($row['name'] === 'customerpaymentmethod') {
                continue;
            }
            $instance = Module::getInstanceByName($row['name']);
            self::$modules[$row['name']] = array(
                'label' => $instance && $instance->displayName ? $instance->displayName : $row['name'],
                'enabled' => $instance && Module::isEnabled($row['name']),
            );
        }

        return self::$modules;
    }

    /**
     * Módulos enganchados a los hooks de pago de PrestaShop 1.7.
     */
    public static function getPaymentHookRegistrations()
    {
        $rows = Db::getInstance()->executeS(
            'SELECT DISTINCT hm.`id_hook`, hm.`id_module`, m.`name`
            FROM `' . _DB_PREFIX_ . 'hook_module` hm
            INNER JOIN `' . _DB_PREFIX_ . 'hook` h ON h.`id_hook` = hm.`id_hook`
            INNER JOIN `' . _DB_PREFIX_ . 'module` m ON m.`id_module` = hm.`id_module`
            WHERE h.`name` IN (\'displayPaymentEU\', \'advancedPaymentOptions\', \'paymentOptions\')'
        );

        return $rows ? $rows : array();
    }

    protected static function cleanIds(array $ids)
    {
        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }
}
