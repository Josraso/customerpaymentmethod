<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'customerpaymentmethod/classes/CustomerPaymentMethodModel.php';

class CustomerPaymentMethod extends Module
{
    public function __construct()
    {
        $this->name            = 'customerpaymentmethod';
        $this->tab             = 'administration';
        $this->version         = '1.0.4';
        $this->author          = 'Tu Agencia';
        $this->need_instance   = 0;
        $this->bootstrap       = true;

        parent::__construct();

        $this->displayName = $this->l('Método de Pago por Cliente');
        $this->description = $this->l('Asigna un método de pago único por cliente y restringe el checkout.');
        $this->ps_versions_compliancy = ['min' => '1.7.0', 'max' => _PS_VERSION_];
    }

    /* ================================================================== */
    /* Install / Uninstall                                                  */
    /* ================================================================== */

    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'customer_payment_method` (
            `id_customer_payment`  INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_customer`          INT(11) UNSIGNED NOT NULL,
            `payment_module`       VARCHAR(64) NOT NULL,
            `payment_id`           VARCHAR(64) DEFAULT NULL,
            `date_add`             DATETIME NOT NULL,
            `date_upd`             DATETIME NOT NULL,
            PRIMARY KEY (`id_customer_payment`),
            UNIQUE KEY `idx_customer` (`id_customer`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        if (!Db::getInstance()->execute($sql)) {
            return false;
        }

        if (version_compare(_PS_VERSION_, '8.0.0', '>=')) {
            // PS 8 y 9: hook nativo
            if (!$this->registerHook('actionPresentPaymentOptions')) {
                return false;
            }
        } else {
            // PS 1.7: override de PaymentOptionsFinder generado por código
            if (!$this->installOverride()) {
                return false;
            }
        }

        return $this->installTab();
    }

    public function uninstall()
    {
        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'customer_payment_method`');
        $this->uninstallTab();

        if (version_compare(_PS_VERSION_, '8.0.0', '<')) {
            $this->uninstallOverride();
        }

        return parent::uninstall();
    }

    /* ------------------------------------------------------------------ */
    /* Override PS 1.7 — se genera por código, no existe en el ZIP        */
    /* ------------------------------------------------------------------ */

    private function getOverridePath(): string
    {
        return _PS_ROOT_DIR_ . '/override/classes/checkout/PaymentOptionsFinder.php';
    }

    private function installOverride(): bool
    {
        $dst_dir = _PS_ROOT_DIR_ . '/override/classes/checkout/';
        $dst     = $this->getOverridePath();

        if (!is_dir($dst_dir)) {
            mkdir($dst_dir, 0755, true);
        }

        if (file_exists($dst)) {
            // Ya existe un override de otro módulo — no tocamos nada
            Configuration::updateValue('CPM_OVERRIDE_PREEXISTED', 1);
            return true;
        }

        Configuration::updateValue('CPM_OVERRIDE_PREEXISTED', 0);

        $code = $this->getOverrideCode();
        if (file_put_contents($dst, $code) === false) {
            return false;
        }

        $this->invalidateClassCache();
        return true;
    }

    private function uninstallOverride(): void
    {
        if ((int) Configuration::get('CPM_OVERRIDE_PREEXISTED') === 1) {
            return; // No lo instalamos nosotros, no lo tocamos
        }

        $dst = $this->getOverridePath();
        if (file_exists($dst)) {
            unlink($dst);
        }

        $this->invalidateClassCache();
    }

    private function invalidateClassCache(): void
    {
        $cache = _PS_ROOT_DIR_ . '/cache/class_index.php';
        if (file_exists($cache)) {
            unlink($cache);
        }
    }

    /**
     * Genera el código del override como string.
     * Así no hay ningún fichero en el ZIP que PS pueda procesar solo.
     */
    private function getOverrideCode(): string
    {
        return <<<'PHP'
<?php
/**
 * Override de PaymentOptionsFinder — generado por el módulo customerpaymentmethod
 * Solo se instala en PS 1.7.x. En PS 8+ se usa el hook actionPresentPaymentOptions.
 */
class PaymentOptionsFinder extends PaymentOptionsFinderCore
{
    public function present($free = false)
    {
        $paymentOptions = parent::present($free);

        if (!Module::isEnabled('customerpaymentmethod')) {
            return $paymentOptions;
        }

        $context = Context::getContext();
        if (!$context->customer || !$context->customer->isLogged()) {
            return $paymentOptions;
        }

        $id_customer = (int) $context->customer->id;

        $model_path = _PS_MODULE_DIR_ . 'customerpaymentmethod/classes/CustomerPaymentMethodModel.php';
        if (!file_exists($model_path)) {
            return $paymentOptions;
        }
        require_once $model_path;

        $assigned_module = CustomerPaymentMethodModel::getModuleByCustomer($id_customer);

        if (!$assigned_module) {
            return [];
        }

        $filtered = [];
        foreach ($paymentOptions as $module_name => $options) {
            if ($module_name === $assigned_module) {
                $filtered[$module_name] = $options;
            }
        }

        return $filtered;
    }
}
PHP;
    }

    /* ------------------------------------------------------------------ */
    /* Tab admin                                                            */
    /* ------------------------------------------------------------------ */

    private function installTab(): bool
    {
        $id_parent = (int) Tab::getIdFromClassName('AdminParentCustomer');
        if (!$id_parent) {
            $id_parent = (int) Tab::getIdFromClassName('AdminCustomers');
        }

        $tab = new Tab();
        $tab->active     = 1;
        $tab->class_name = 'AdminCustomerPaymentMethod';
        $tab->module     = $this->name;
        $tab->id_parent  = $id_parent;
        $tab->icon       = 'credit_card';

        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[$lang['id_lang']] = 'Métodos de Pago';
        }

        return (bool) $tab->add();
    }

    private function uninstallTab(): bool
    {
        $id_tab = (int) Tab::getIdFromClassName('AdminCustomerPaymentMethod');
        if ($id_tab) {
            $tab = new Tab($id_tab);
            return (bool) $tab->delete();
        }
        return true;
    }

    /* ================================================================== */
    /* Hook PS 8 y 9                                                        */
    /* ================================================================== */

    public function hookActionPresentPaymentOptions(array $params)
    {
        if (!$this->context->customer->isLogged()) {
            return;
        }

        $id_customer     = (int) $this->context->customer->id;
        $assigned_module = CustomerPaymentMethodModel::getModuleByCustomer($id_customer);

        if (!$assigned_module) {
            $params['paymentOptions'] = [];
            return;
        }

        $filtered = [];
        foreach ($params['paymentOptions'] as $module_name => $options) {
            if ($module_name === $this->name) {
                continue;
            }
            if ($module_name === $assigned_module) {
                $filtered[$module_name] = $options;
            }
        }

        $params['paymentOptions'] = $filtered;
    }

    /* ================================================================== */
    /* Configuración                                                        */
    /* ================================================================== */

    public function getContent()
    {
        Tools::redirectAdmin(
            $this->context->link->getAdminLink('AdminCustomerPaymentMethod')
        );
    }
}
