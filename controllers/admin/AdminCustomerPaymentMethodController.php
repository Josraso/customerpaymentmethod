<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminCustomerPaymentMethodController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap   = true;
        $this->table       = 'customer_payment_method';
        $this->className   = 'CustomerPaymentMethodModel';
        $this->identifier  = 'id_customer_payment';
        $this->lang        = false;

        parent::__construct();

        // $this->l() NO está disponible en el constructor en PS 9
        // Se asigna el título en initPageHeaderToolbar() en su lugar
        $this->page_header_toolbar_title = 'Métodos de Pago por Cliente';
    }

    /**
     * Sobreescribimos initContent completamente para evitar que el padre
     * intente renderizar su propio listado (que duplicaría el panel).
     */
    public function initContent()
    {
        $this->initToolbar();
        $this->initPageHeaderToolbar();

        $page          = max(1, (int) Tools::getValue('page', 1));
        $per_page      = 50;
        $filter_module = Tools::getValue('filter_module', '');
        $filter_search = Tools::getValue('filter_search', '');
        $order_by      = Tools::getValue('order_by', 'c.lastname');
        $order_way     = Tools::getValue('order_way', 'ASC');

        $data     = CustomerPaymentMethodModel::getListForAdmin($page, $per_page, $filter_module, $filter_search, $order_by, $order_way);
        $modules  = CustomerPaymentMethodModel::getAvailablePaymentModules();
        $total    = $data['total'];
        $nb_pages = max(1, (int) ceil($total / $per_page));

        $this->context->smarty->assign([
            'rows'            => $data['rows'],
            'total'           => $total,
            'page'            => $page,
            'per_page'        => $per_page,
            'nb_pages'        => $nb_pages,
            'filter_module'   => $filter_module,
            'filter_search'   => $filter_search,
            'order_by'        => $order_by,
            'order_way'       => $order_way,
            'payment_modules' => $modules,
            'controller_url'  => $this->context->link->getAdminLink('AdminCustomerPaymentMethod'),
            'ajax_url'        => $this->context->link->getAdminLink('AdminCustomerPaymentMethod'),
            'token'           => $this->token,
            'cpm_js_url'      => _MODULE_DIR_ . 'customerpaymentmethod/views/js/admin.js',
        ]);

        $this->content = $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . 'customerpaymentmethod/views/templates/admin/list.tpl'
        );

        $this->context->smarty->assign([
            'content'                   => $this->content,
            'show_page_header_toolbar'  => $this->show_page_header_toolbar,
            'page_header_toolbar_title' => $this->page_header_toolbar_title,
            'page_header_toolbar_btn'   => $this->page_header_toolbar_btn,
        ]);
    }

    /**
     * Procesa acciones AJAX y POST
     */
    public function postProcess()
    {
        // --- Asignación individual ---
        if (Tools::isSubmit('submitAssign')) {
            $id_customer    = (int) Tools::getValue('id_customer');
            $payment_module = Tools::getValue('payment_module');
            $payment_id     = Tools::getValue('payment_id', '');

            if (!$id_customer || !$payment_module) {
                $this->errors[] = 'Datos incompletos.';
            } else {
                if (CustomerPaymentMethodModel::assignToCustomer($id_customer, $payment_module, $payment_id)) {
                    $this->confirmations[] = 'Método de pago asignado correctamente.';
                } else {
                    $this->errors[] = 'Error al guardar.';
                }
            }
        }

        // --- Eliminación individual ---
        if (Tools::isSubmit('submitDelete')) {
            $id_customer = (int) Tools::getValue('id_customer');
            if (CustomerPaymentMethodModel::removeFromCustomer($id_customer)) {
                $this->confirmations[] = 'Asignación eliminada.';
            } else {
                $this->errors[] = 'Error al eliminar.';
            }
        }

        // --- Asignación masiva ---
        if (Tools::isSubmit('submitBulkAssign')) {
            $ids_raw        = Tools::getValue('bulk_customers', '');
            $payment_module = Tools::getValue('bulk_payment_module', '');
            $payment_id     = Tools::getValue('bulk_payment_id', '');

            $ids = array_filter(array_map('intval', explode(',', $ids_raw)));

            if (empty($ids) || !$payment_module) {
                $this->errors[] = 'Selecciona clientes y método de pago.';
            } else {
                $ok = CustomerPaymentMethodModel::bulkAssign($ids, $payment_module, $payment_id);
                $this->confirmations[] = sprintf('%d clientes actualizados.', $ok);
            }
        }

        // --- AJAX: buscar clientes ---
        if (Tools::getValue('action') === 'searchCustomers') {
            $raw       = Tools::getValue('q', '');
            $q         = pSQL($raw);
            $id_search = is_numeric($raw) ? (int) $raw : 0;

            $sql  = 'SELECT c.id_customer, c.firstname, c.lastname, c.email,
                            cpm.payment_module, cpm.payment_id
                     FROM `' . _DB_PREFIX_ . 'customer` c
                     LEFT JOIN `' . _DB_PREFIX_ . 'customer_payment_method` cpm
                            ON cpm.id_customer = c.id_customer
                     WHERE c.active = 1
                       AND (c.firstname LIKE \'%' . $q . '%\'
                        OR  c.lastname  LIKE \'%' . $q . '%\'
                        OR  c.email     LIKE \'%' . $q . '%\''
                        . ($id_search ? ' OR c.id_customer = ' . $id_search : '')
                        . ')
                     ORDER BY c.lastname ASC
                     LIMIT 30';
            $rows = Db::getInstance()->executeS($sql) ?: [];
            header('Content-Type: application/json');
            die(json_encode($rows));
        }

        // --- AJAX: guardar asignación ---
        if (Tools::getValue('action') === 'saveAssignment') {
            $id_customer    = (int) Tools::getValue('id_customer');
            $payment_module = Tools::getValue('payment_module');
            $payment_id     = Tools::getValue('payment_id', '');

            if (!$id_customer || !$payment_module) {
                header('Content-Type: application/json');
                die(json_encode(['success' => false, 'message' => 'Datos incompletos.']));
            }

            $ok = CustomerPaymentMethodModel::assignToCustomer($id_customer, $payment_module, $payment_id);
            header('Content-Type: application/json');
            die(json_encode(['success' => $ok, 'message' => $ok ? 'Guardado.' : 'Error al guardar.']));
        }

        // --- AJAX: eliminar ---
        if (Tools::getValue('action') === 'deleteAssignment') {
            $id_customer = (int) Tools::getValue('id_customer');
            $ok = CustomerPaymentMethodModel::removeFromCustomer($id_customer);
            header('Content-Type: application/json');
            die(json_encode(['success' => $ok]));
        }

        parent::postProcess();
    }
}
