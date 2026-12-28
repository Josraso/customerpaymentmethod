<?php
/**
 * Método de Pago por Cliente
 *
 * Los clientes que tienen un método asignado solo ven ese método al pagar.
 * El resto de clientes ve todos los métodos de la tienda.
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/CustomerpaymentmethodUpdater.php';
require_once dirname(__FILE__) . '/classes/CustomerPaymentMethodModel.php';
require_once dirname(__FILE__) . '/classes/CustomerPaymentMethodCleaner.php';

class Customerpaymentmethod extends Module
{
    /** Nombre interno del listado y de sus parámetros */
    const LIST_ID = 'cpm_assign';

    /** Opción que pone PrestaShop en los pedidos a 0 €: nunca se quita */
    const FREE_ORDER = 'free_order';

    /** @var string resultado de la limpieza del override antiguo en esta petición */
    protected $overrideResult = CustomerPaymentMethodCleaner::NONE;

    public function __construct()
    {
        $this->name = 'customerpaymentmethod';
        $this->tab = 'administration';
        $this->version = '1.1.0';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.0.0', 'max' => _PS_VERSION_);

        parent::__construct();

        $this->displayName = $this->l('Método de Pago por Cliente');
        $this->description = $this->l('Limita a los clientes que elijas a un único método de pago. El resto ve todos.');
        $this->confirmUninstall = $this->l('¿Desinstalar? Las asignaciones se conservan por si vuelves a instalarlo.');
    }

    public function getUpdater()
    {
        return new CustomerpaymentmethodUpdater($this);
    }

    /* ------------------------------------------------------------------ */
    /* Instalación                                                         */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        return parent::install() && $this->setup();
    }

    /**
     * La tabla de asignaciones se conserva: si se desinstala o se restablece el
     * módulo, no hay que volver a asignar los clientes uno a uno.
     */
    public function uninstall()
    {
        $this->getUpdater()->notifyUninstall();

        Configuration::deleteByName('CUSTOMERPAYMENTMETHOD_UPD_TS');
        Configuration::deleteByName('CUSTOMERPAYMENTMETHOD_UPD_INFO');
        Configuration::deleteByName('CUSTOMERPAYMENTMETHOD_UPD_SU');
        Configuration::deleteByName('CUSTOMERPAYMENTMETHOD_UPD_LT');

        CustomerPaymentMethodCleaner::removeOverride();
        CustomerPaymentMethodCleaner::removeTab();

        return parent::uninstall();
    }

    /**
     * Deja el módulo listo: tabla, hooks y restos de versiones anteriores.
     * Se usa al instalar, al actualizar y al abrir la configuración (por si los
     * archivos se subieron por FTP).
     */
    public function setup()
    {
        $ok = CustomerPaymentMethodModel::createTable();

        foreach ($this->getModuleHooks() as $hook) {
            if (!$this->isRegisteredInHook($hook)) {
                $ok = $this->registerHook($hook) && $ok;
                if ($hook === 'displayPaymentEU') {
                    // El primero, para actuar antes que cualquier módulo de pago
                    $this->updatePosition((int) Hook::getIdByName($hook), 0, 1);
                }
            }
        }
        $ok = $this->getUpdater()->registerHooks() && $ok;

        $result = CustomerPaymentMethodCleaner::removeOverride();
        if ($result !== CustomerPaymentMethodCleaner::NONE) {
            $this->overrideResult = $result;
        }
        CustomerPaymentMethodCleaner::removeTab();
        CustomerPaymentMethodCleaner::removeOldFiles();

        return $ok;
    }

    protected function getModuleHooks()
    {
        $hooks = array('actionObjectCustomerDeleteAfter');
        if (version_compare(_PS_VERSION_, '8.0.0', '>=')) {
            $hooks[] = 'actionPresentPaymentOptions';
        } else {
            // En 1.7 no existe el hook de arriba. Estos dos se ejecutan justo antes de "paymentOptions"
            $hooks[] = 'displayPaymentEU';
            $hooks[] = 'advancedPaymentOptions';
        }

        return $hooks;
    }

    /* ------------------------------------------------------------------ */
    /* Límite de métodos de pago en el checkout                            */
    /* ------------------------------------------------------------------ */

    /**
     * Módulo de pago asignado al cliente que está comprando, o null si no tiene límite.
     */
    protected function getAssignedModule()
    {
        $customer = $this->context->customer;
        if (!Validate::isLoadedObject($customer) || !$customer->isLogged()) {
            return null;
        }

        return CustomerPaymentMethodModel::getModuleByCustomer((int) $customer->id);
    }

    /**
     * PrestaShop 8 y 9: quita de la lista los demás métodos.
     */
    public function hookActionPresentPaymentOptions($params)
    {
        if (empty($params['paymentOptions']) || !is_array($params['paymentOptions'])) {
            return;
        }
        $assigned = $this->getAssignedModule();
        if ($assigned === null) {
            return;
        }

        // paymentOptions llega por referencia
        foreach (array_keys($params['paymentOptions']) as $name) {
            if ($name !== $assigned && $name !== self::FREE_ORDER) {
                unset($params['paymentOptions'][$name]);
            }
        }
    }

    /**
     * PrestaShop 1.7: primer hook de pago que se ejecuta. Aquí hay que devolver un array.
     */
    public function hookDisplayPaymentEU($params)
    {
        $this->skipOtherPaymentModules();

        return array();
    }

    /**
     * PrestaShop 1.7: segundo hook de pago, justo antes de "paymentOptions".
     */
    public function hookAdvancedPaymentOptions($params)
    {
        $this->skipOtherPaymentModules();

        return null;
    }

    /**
     * Añade una excepción para la página actual (como las de Diseño > Posiciones) a
     * los demás módulos de pago, y PrestaShop no los ejecuta. Solo en memoria y solo
     * durante esta visita: no se guarda nada en la tienda.
     */
    protected function skipOtherPaymentModules()
    {
        $assigned = $this->getAssignedModule();
        if ($assigned === null) {
            return;
        }

        $pages = $this->getCurrentPageNames();
        $registrations = CustomerPaymentMethodModel::getPaymentHookRegistrations();
        if (!$pages || !$registrations) {
            return;
        }

        // Carga las excepciones de la tienda para no perderlas
        Module::getExceptionsStatic((int) $this->id, 0);
        $exceptions = Cache::isStored('exceptionsCache') ? Cache::retrieve('exceptionsCache') : array();
        if (!is_array($exceptions)) {
            $exceptions = array();
        }

        foreach ($registrations as $row) {
            if ($row['name'] === $assigned || $row['name'] === $this->name) {
                continue;
            }
            $key = (int) $row['id_hook'] . '-' . (int) $row['id_module'];
            foreach (Shop::getContextListShopID() as $idShop) {
                $current = isset($exceptions[$key][$idShop]) ? $exceptions[$key][$idShop] : array();
                $exceptions[$key][$idShop] = array_values(array_unique(array_merge($current, $pages)));
            }
        }
        Cache::store('exceptionsCache', $exceptions);
    }

    /**
     * Nombres con los que PrestaShop 1.7 busca las excepciones de la página actual.
     */
    protected function getCurrentPageNames()
    {
        $controller = $this->context->controller;
        $names = array(Dispatcher::getInstance()->getController());
        if (is_object($controller)) {
            if (!empty($controller->controller_name)) {
                $names[] = $controller->controller_name;
            }
            if (!empty($controller->php_self)) {
                $names[] = $controller->php_self;
            }
        }
        $names = array_values(array_unique(array_filter($names, 'is_string')));

        if (is_object($controller) && isset($controller->module) && Validate::isLoadedObject($controller->module)) {
            foreach ($names as $name) {
                $names[] = 'module-' . $controller->module->name . '-' . $name;
            }
        }

        return $names;
    }

    /* ------------------------------------------------------------------ */
    /* Otros hooks                                                         */
    /* ------------------------------------------------------------------ */

    /** Al borrar un cliente se borra su asignación */
    public function hookActionObjectCustomerDeleteAfter($params)
    {
        if (!empty($params['object']->id)) {
            CustomerPaymentMethodModel::remove(array((int) $params['object']->id));
        }
    }

    /** Aviso periódico al servidor de actualizaciones (solo en el back-office) */
    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
    }

    /** PS 8.1+: la versión nueva aparece en Gestor de módulos > Actualizaciones */
    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /* ------------------------------------------------------------------ */
    /* Configuración                                                       */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        if (Tools::getValue('cpm_ajax') === 'searchCustomers') {
            $this->ajaxSearchCustomers();
        }

        $updater = $this->getUpdater();
        $output = $updater->processRequest();
        if (!$this->setup()) {
            $output .= $this->displayError($this->l('No se han podido crear la tabla o registrar los hooks del módulo. Mira el registro de PrestaShop (Parámetros avanzados > Registros).'));
        }

        $output .= $this->processActions();
        $output .= $this->renderNotices();

        $content = $this->renderAssignForm() . $this->renderList() . $this->renderHelp();
        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available'])
            ? $output . $panel . $content
            : $output . $content . $panel;
    }

    /**
     * URL de esta configuración. En PS 9 la dirección clásica no admite POST: hay que
     * usar la ruta nueva. Sin el parámetro "token", que ponen los formularios y listados.
     */
    protected function getModuleUrl()
    {
        if (version_compare(_PS_VERSION_, '9.0.0', '>=')) {
            $url = $this->context->link->getAdminLink('AdminModules', true, array(
                'route' => 'admin_module_configure_action',
                'module_name' => $this->name,
            ));

            return $url . (strpos($url, '?') === false ? '?' : '&') . 'cpm=1';
        }

        return Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . basename(_PS_ADMIN_DIR_)
            . '/index.php?controller=AdminModules&configure=' . $this->name;
    }

    protected function processActions()
    {
        if (Tools::isSubmit('submitCpmAssign')) {
            return $this->processAssign();
        }

        $ids = array();
        if (Tools::isSubmit('submitBulkdelete' . self::LIST_ID)) {
            $ids = (array) Tools::getValue(self::LIST_ID . 'Box', array());
            if (!array_filter($ids)) {
                return $this->displayError($this->l('No has marcado ningún cliente en el listado.'));
            }
        } elseif (Tools::isSubmit('delete' . self::LIST_ID)) {
            $ids = array(Tools::getValue('id_customer'));
        }
        $ids = array_filter(array_map('intval', $ids));
        if (!$ids) {
            return '';
        }

        return CustomerPaymentMethodModel::remove($ids)
            ? $this->displayConfirmation(sprintf($this->l('Límite quitado a %d cliente(s): ya ven todos los métodos de pago.'), count($ids)))
            : $this->displayError($this->l('No se ha podido quitar el límite: la base de datos ha devuelto un error.') . ' ' . Tools::safeOutput(Db::getInstance()->getMsgError()));
    }

    protected function processAssign()
    {
        $module = (string) Tools::getValue('payment_module');
        $idGroup = (int) Tools::getValue('cpm_group');
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) Tools::getValue('cpm_customers', array())))));

        if (!$ids && !$idGroup) {
            return $this->displayError($this->l('Elige al menos un cliente o un grupo.'));
        }
        if (!array_key_exists($module, CustomerPaymentMethodModel::getPaymentModules())) {
            return $this->displayError($this->l('Elige un método de pago de la lista.'));
        }

        $total = 0;
        if ($idGroup) {
            $done = CustomerPaymentMethodModel::assignGroup($idGroup, $module, (bool) Tools::getValue('cpm_overwrite'));
            if ($done === false) {
                return $this->displayError($this->l('No se ha podido asignar el grupo: la base de datos ha devuelto un error.') . ' ' . Tools::safeOutput(Db::getInstance()->getMsgError()));
            }
            $total += $done;
        }
        if ($ids) {
            $done = CustomerPaymentMethodModel::assign($ids, $module);
            if ($done === false) {
                return $this->displayError($this->l('No se han podido asignar los clientes: la base de datos ha devuelto un error.') . ' ' . Tools::safeOutput(Db::getInstance()->getMsgError()));
            }
            $total += $done;
        }

        // El formulario vuelve a quedar vacío
        unset($_POST['cpm_customers'], $_POST['cpm_group'], $_POST['cpm_overwrite'], $_POST['payment_module']);

        return $total
            ? $this->displayConfirmation(sprintf($this->l('Hecho: %d asignación(es) guardada(s).'), $total))
            : $this->displayWarning($this->l('No había nada que cambiar: los clientes de ese grupo ya tienen un método asignado, o el grupo está vacío.'));
    }

    protected function ajaxSearchCustomers()
    {
        $modules = CustomerPaymentMethodModel::getPaymentModules();
        $rows = array();
        foreach (CustomerPaymentMethodModel::searchCustomers((string) Tools::getValue('q')) as $row) {
            $rows[] = $this->presentCustomer($row, $modules);
        }

        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode($rows));
    }

    protected function presentCustomer(array $row, array $modules)
    {
        return array(
            'id' => (int) $row['id_customer'],
            'name' => trim($row['firstname'] . ' ' . $row['lastname']),
            'email' => $row['email'],
            'current' => empty($row['payment_module']) ? '' : $this->getModuleLabel($row['payment_module'], $modules),
        );
    }

    protected function getModuleLabel($name, array $modules)
    {
        if (!isset($modules[$name])) {
            return $name . ' (' . $this->l('no instalado') . ')';
        }

        return $modules[$name]['label'] . ($modules[$name]['enabled'] ? '' : ' (' . $this->l('desactivado') . ')');
    }

    /* ------------------------------------------------------------------ */
    /* Pantalla                                                            */
    /* ------------------------------------------------------------------ */

    protected function renderNotices()
    {
        $html = '';

        if ((int) Configuration::get('PS_GUEST_CHECKOUT_ENABLED')) {
            $html .= $this->displayWarning(
                $this->l('La compra como invitado está activada: un cliente limitado puede saltarse el límite comprando sin iniciar sesión.')
                . ' <a href="' . Tools::safeOutput($this->context->link->getAdminLink('AdminOrderPreferences')) . '"><strong>'
                . $this->l('Desactívala en Parámetros de la tienda > Configuración de pedidos') . '</strong></a>.'
            );
        }

        $modules = CustomerPaymentMethodModel::getPaymentModules();
        foreach (CustomerPaymentMethodModel::countByModule() as $name => $total) {
            if (!isset($modules[$name]) || !$modules[$name]['enabled']) {
                $html .= $this->displayError(sprintf(
                    $this->l('%1$d cliente(s) tienen asignado %2$s, así que no pueden pagar. Activa ese módulo o asígnales otro método.'),
                    $total,
                    '<strong>' . Tools::safeOutput($this->getModuleLabel($name, $modules)) . '</strong>'
                ));
            }
        }

        $file = '<code>override/classes/checkout/PaymentOptionsFinder.php</code>';
        if ($this->overrideResult === CustomerPaymentMethodCleaner::REMOVED) {
            $html .= $this->displayConfirmation(sprintf($this->l('Se ha borrado el override de la versión anterior (%s). Ya no hace falta.'), $file));
        } elseif ($this->overrideResult === CustomerPaymentMethodCleaner::FAILED) {
            $html .= $this->displayError(sprintf(
                $this->l('No se ha podido borrar el override de la versión anterior: revisa los permisos de %s. Mientras siga ahí, los clientes sin método asignado no verán ninguna forma de pago.'),
                $file
            ));
        }

        return $html;
    }

    protected function renderAssignForm()
    {
        $modules = CustomerPaymentMethodModel::getPaymentModules();
        $selected = array();
        $module = (string) Tools::getValue('payment_module');

        $ids = array_filter(array_map('intval', (array) Tools::getValue('cpm_customers', array())));
        if (Tools::isSubmit('update' . self::LIST_ID)) {
            $ids = array((int) Tools::getValue('id_customer'));
        }
        foreach (CustomerPaymentMethodModel::getCustomers($ids) as $row) {
            $selected[] = $this->presentCustomer($row, $modules);
            if ($module === '' && !empty($row['payment_module'])) {
                $module = $row['payment_module'];
            }
        }

        $this->context->smarty->assign(array(
            'cpm_search_url' => $this->getModuleUrl() . '&token=' . Tools::getAdminTokenLite('AdminModules') . '&cpm_ajax=searchCustomers&q=',
            'cpm_selected' => $selected,
            'cpm_js' => $this->_path . 'views/js/admin.js?v=' . $this->version,
        ));

        $moduleOptions = array();
        foreach ($modules as $name => $data) {
            $moduleOptions[] = array('id' => $name, 'name' => $this->getModuleLabel($name, $modules));
        }

        $form = array('form' => array(
            'legend' => array('title' => $this->l('Limitar clientes a un método de pago'), 'icon' => 'icon-credit-card'),
            'input' => array(
                array(
                    'type' => 'html',
                    'label' => $this->l('Clientes'),
                    'name' => 'cpm_picker',
                    'col' => 9,
                    'html_content' => $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/customer_picker.tpl'),
                ),
                array(
                    'type' => 'select',
                    'label' => $this->l('O todo un grupo'),
                    'name' => 'cpm_group',
                    'desc' => $this->l('Se asigna a los clientes que están ahora en el grupo. A los que entren después hay que asignarlos aparte.'),
                    'options' => array(
                        'default' => array('value' => 0, 'label' => $this->l('Ninguno')),
                        'query' => CustomerPaymentMethodModel::getGroups((int) $this->context->language->id),
                        'id' => 'id_group',
                        'name' => 'name',
                    ),
                ),
                array(
                    'type' => 'switch',
                    'label' => $this->l('Cambiar los ya asignados del grupo'),
                    'name' => 'cpm_overwrite',
                    'is_bool' => true,
                    'desc' => $this->l('Si dices que no, los clientes del grupo que ya tienen un método se quedan como están.'),
                    'values' => array(
                        array('id' => 'cpm_overwrite_on', 'value' => 1, 'label' => $this->l('Sí')),
                        array('id' => 'cpm_overwrite_off', 'value' => 0, 'label' => $this->l('No')),
                    ),
                ),
                array(
                    'type' => 'select',
                    'label' => $this->l('Único método que verán'),
                    'name' => 'payment_module',
                    'required' => true,
                    'options' => array(
                        'default' => array('value' => '', 'label' => $this->l('Elige un método')),
                        'query' => $moduleOptions,
                        'id' => 'id',
                        'name' => 'name',
                    ),
                ),
            ),
            'submit' => array('title' => $this->l('Guardar')),
        ));

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->table = 'cpm_form';
        $helper->identifier = 'id_cpm_form';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = $this->getModuleUrl();
        $helper->default_form_language = (int) $this->context->language->id;
        $helper->submit_action = 'submitCpmAssign';
        $helper->show_toolbar = false;
        $helper->tpl_vars = array(
            'fields_value' => array(
                'cpm_picker' => '',
                'cpm_group' => (int) Tools::getValue('cpm_group'),
                'cpm_overwrite' => (int) Tools::getValue('cpm_overwrite'),
                'payment_module' => $module,
            ),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        );

        return $helper->generateForm(array($form));
    }

    protected function renderList()
    {
        $modules = CustomerPaymentMethodModel::getPaymentModules();
        $moduleList = array();
        foreach (array_keys(CustomerPaymentMethodModel::countByModule()) as $name) {
            $moduleList[$name] = $this->getModuleLabel($name, $modules);
        }

        $fields = array(
            'id_customer' => array('title' => $this->l('ID'), 'align' => 'center', 'class' => 'fixed-width-xs', 'type' => 'text'),
            'customer' => array('title' => $this->l('Cliente'), 'type' => 'text'),
            'email' => array('title' => $this->l('Email'), 'type' => 'text'),
            'payment_module' => array(
                'title' => $this->l('Único método que ve'),
                'type' => 'select',
                'list' => $moduleList,
                'filter_key' => 'payment_module',
            ),
            'date_upd' => array('title' => $this->l('Asignado'), 'type' => 'text', 'search' => false),
        );

        $state = $this->getListState(array_keys($fields));
        $data = CustomerPaymentMethodModel::getList($state['filters'], $state['order_by'], $state['order_way'], $state['page'], $state['limit']);
        foreach ($data['rows'] as &$row) {
            $row['payment_module'] = $this->getModuleLabel($row['payment_module'], $modules);
            $row['date_upd'] = date('d/m/Y H:i', strtotime($row['date_upd']));
        }
        unset($row);

        $helper = new HelperList();
        $helper->module = $this;
        $helper->shopLinkType = '';
        $helper->simple_header = false;
        $helper->show_toolbar = false;
        $helper->no_link = true;
        $helper->title = $this->l('Clientes limitados') . ' (' . (int) $data['total'] . ')';
        $helper->table = self::LIST_ID;
        $helper->list_id = self::LIST_ID;
        $helper->identifier = 'id_customer';
        $helper->actions = array('edit', 'delete');
        $helper->bulk_actions = array(
            'delete' => array(
                'text' => $this->l('Quitar el límite a los marcados'),
                'icon' => 'icon-trash',
                'confirm' => $this->l('¿Quitar el límite a los clientes marcados?'),
            ),
        );
        $helper->listTotal = (int) $data['total'];
        $helper->orderBy = $state['order_by'];
        $helper->orderWay = Tools::strtoupper($state['order_way']);
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = $this->getModuleUrl();

        return $helper->generateList($data['rows'], $fields);
    }

    /**
     * Filtros, orden y página del listado. Se recuerdan en la cookie del empleado, que es
     * de donde los lee el listado nativo.
     */
    protected function getListState(array $fields)
    {
        $cookie = $this->context->cookie;
        $id = self::LIST_ID;
        $reset = Tools::isSubmit('submitReset' . $id);
        $filters = array();

        foreach ($fields as $field) {
            $key = $id . 'Filter_' . $field;
            if ($reset) {
                unset($cookie->{$key}, $_POST[$key], $_GET[$key]);
            } elseif (Tools::isSubmit('submitFilter' . $id) && Tools::getIsset($key)) {
                // La cookie de PrestaShop no admite estos dos caracteres
                $value = trim(str_replace(array('|', '¤'), '', (string) Tools::getValue($key)));
                if ($value === '') {
                    unset($cookie->{$key});
                } else {
                    $cookie->{$key} = $value;
                }
            }
            if (isset($cookie->{$key}) && (string) $cookie->{$key} !== '') {
                $filters[$field] = (string) $cookie->{$key};
            }
        }

        if (in_array(Tools::getValue($id . 'Orderby'), $fields, true)) {
            $cookie->{$id . 'Orderby'} = Tools::getValue($id . 'Orderby');
            $cookie->{$id . 'Orderway'} = Tools::strtolower(Tools::getValue($id . 'Orderway')) === 'desc' ? 'desc' : 'asc';
        }
        $orderBy = isset($cookie->{$id . 'Orderby'}) ? (string) $cookie->{$id . 'Orderby'} : 'customer';
        $orderWay = isset($cookie->{$id . 'Orderway'}) ? (string) $cookie->{$id . 'Orderway'} : 'asc';

        if ((int) Tools::getValue($id . '_pagination') > 0) {
            $cookie->{$id . '_pagination'} = (int) Tools::getValue($id . '_pagination');
        }
        $limit = isset($cookie->{$id . '_pagination'}) ? (int) $cookie->{$id . '_pagination'} : 50;

        return array(
            'filters' => $filters,
            'order_by' => in_array($orderBy, $fields, true) ? $orderBy : 'customer',
            'order_way' => $orderWay === 'desc' ? 'desc' : 'asc',
            'page' => $reset ? 1 : max(1, (int) Tools::getValue('submitFilter' . $id)),
            'limit' => $limit > 0 ? $limit : 50,
        );
    }

    protected function renderHelp()
    {
        $this->context->smarty->assign(array(
            'cpm_is_17' => version_compare(_PS_VERSION_, '8.0.0', '<'),
            'cpm_override_clean' => !CustomerPaymentMethodCleaner::hasOverride(),
        ));

        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/help.tpl');
    }
}
