<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class CustomerPaymentMethodModel extends ObjectModel
{
    public $id_customer;
    public $payment_module;
    public $payment_id;
    public $date_add;
    public $date_upd;

    public static $definition = [
        'table'   => 'customer_payment_method',
        'primary' => 'id_customer_payment',
        'fields'  => [
            'id_customer'    => ['type' => self::TYPE_INT,    'validate' => 'isUnsignedId', 'required' => true],
            'payment_module' => ['type' => self::TYPE_STRING, 'validate' => 'isModuleName',  'required' => true, 'size' => 64],
            'payment_id'     => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 64],
            'date_add'       => ['type' => self::TYPE_DATE],
            'date_upd'       => ['type' => self::TYPE_DATE],
        ],
    ];

    /**
     * Registro completo de un cliente
     */
    public static function getByCustomer(int $id_customer): ?array
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'customer_payment_method`
             WHERE `id_customer` = ' . (int) $id_customer
        );
        return $row ?: null;
    }

    /**
     * Solo el nombre del módulo asignado al cliente, o null
     */
    public static function getModuleByCustomer(int $id_customer): ?string
    {
        $result = Db::getInstance()->getValue(
            'SELECT `payment_module` FROM `' . _DB_PREFIX_ . 'customer_payment_method`
             WHERE `id_customer` = ' . (int) $id_customer
        );
        return $result ?: null;
    }

    /**
     * Todos los clientes asignados a un módulo concreto
     */
    public static function getCustomersByModule(string $payment_module): array
    {
        return Db::getInstance()->executeS(
            'SELECT cpm.*, c.firstname, c.lastname, c.email
             FROM `' . _DB_PREFIX_ . 'customer_payment_method` cpm
             LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = cpm.id_customer
             WHERE cpm.`payment_module` = \'' . pSQL($payment_module) . '\'
             ORDER BY c.lastname ASC, c.firstname ASC'
        ) ?: [];
    }

    /**
     * Asigna (o actualiza) el método de pago de un cliente
     */
    public static function assignToCustomer(int $id_customer, string $payment_module, string $payment_id = ''): bool
    {
        $existing = self::getByCustomer($id_customer);

        if ($existing) {
            return Db::getInstance()->update(
                'customer_payment_method',
                [
                    'payment_module' => pSQL($payment_module),
                    'payment_id'     => pSQL($payment_id),
                    'date_upd'       => date('Y-m-d H:i:s'),
                ],
                'id_customer = ' . (int) $id_customer
            );
        }

        return Db::getInstance()->insert('customer_payment_method', [
            'id_customer'    => (int) $id_customer,
            'payment_module' => pSQL($payment_module),
            'payment_id'     => pSQL($payment_id),
            'date_add'       => date('Y-m-d H:i:s'),
            'date_upd'       => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Elimina la asignación de un cliente
     */
    public static function removeFromCustomer(int $id_customer): bool
    {
        return Db::getInstance()->delete(
            'customer_payment_method',
            'id_customer = ' . (int) $id_customer
        );
    }

    /**
     * Listado paginado con filtros para el admin
     */
    public static function getListForAdmin(
        int $page = 1,
        int $per_page = 50,
        string $filter_module = '',
        string $filter_search = '',
        string $order_by = 'c.lastname',
        string $order_way = 'ASC'
    ): array {
        $allowed_order = ['c.lastname', 'c.email', 'cpm.payment_module', 'cpm.payment_id', 'cpm.date_upd'];
        if (!in_array($order_by, $allowed_order)) {
            $order_by = 'c.lastname';
        }
        $order_way = ($order_way === 'DESC') ? 'DESC' : 'ASC';

        $where = '1=1';
        if ($filter_module !== '') {
            $where .= ' AND cpm.payment_module = \'' . pSQL($filter_module) . '\'';
        }
        if ($filter_search !== '') {
            $s = pSQL($filter_search);
            $where .= ' AND (c.firstname LIKE \'%' . $s . '%\'
                         OR c.lastname  LIKE \'%' . $s . '%\'
                         OR c.email     LIKE \'%' . $s . '%\'
                         OR cpm.payment_id LIKE \'%' . $s . '%\')';
        }

        $total = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'customer_payment_method` cpm
             LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = cpm.id_customer
             WHERE ' . $where
        );

        $offset = ($page - 1) * $per_page;
        $rows = Db::getInstance()->executeS(
            'SELECT cpm.id_customer_payment, cpm.id_customer, cpm.payment_module, cpm.payment_id, cpm.date_upd,
                    c.firstname, c.lastname, c.email
             FROM `' . _DB_PREFIX_ . 'customer_payment_method` cpm
             LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = cpm.id_customer
             WHERE ' . $where . '
             ORDER BY ' . $order_by . ' ' . $order_way . '
             LIMIT ' . (int) $offset . ', ' . (int) $per_page
        ) ?: [];

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Asignación masiva
     */
    public static function bulkAssign(array $ids_customer, string $payment_module, string $payment_id = ''): int
    {
        $ok = 0;
        foreach ($ids_customer as $id_customer) {
            if (self::assignToCustomer((int) $id_customer, $payment_module, $payment_id)) {
                $ok++;
            }
        }
        return $ok;
    }

    /**
     * Módulos de pago instalados en la tienda, excluyendo el propio módulo
     * Devuelve ['module_name' => 'Display Name', ...]
     */
    /**
     * Devuelve los módulos de pago instalados con su ID de la tabla ps_module.
     * Formato: ['module_name' => ['label' => '...', 'id_module' => N], ...]
     */
    public static function getAvailablePaymentModules(): array
    {
        $modules = PaymentModule::getInstalledPaymentModules();

        // IDs de ps_module en una sola query
        $ids_by_name = [];
        $rows = Db::getInstance()->executeS(
            'SELECT id_module, name FROM `' . _DB_PREFIX_ . 'module`'
        ) ?: [];
        foreach ($rows as $row) {
            $ids_by_name[$row['name']] = (int) $row['id_module'];
        }

        $result = [];
        foreach ($modules as $m) {
            if ($m['name'] === 'customerpaymentmethod') {
                continue;
            }
            $instance  = Module::getInstanceByName($m['name']);
            $label     = $instance ? $instance->displayName : $m['name'];
            $id_module = $ids_by_name[$m['name']] ?? null;

            $result[$m['name']] = [
                'label'     => $label,
                'id_module' => $id_module,
            ];
        }
        return $result;
    }
}
