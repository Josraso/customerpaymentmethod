<?php
/**
 * Limpia lo que dejaban las versiones anteriores a la 1.1.0: el override de
 * PaymentOptionsFinder (PrestaShop 1.7), la pestaña del menú y archivos sin uso.
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class CustomerPaymentMethodCleaner
{
    /** No había override del módulo */
    const NONE = 'none';

    /** Había override y se ha quitado */
    const REMOVED = 'removed';

    /** Hay override y no se ha podido quitar */
    const FAILED = 'failed';

    public static function getOverrideFile()
    {
        return _PS_ROOT_DIR_ . '/override/classes/checkout/PaymentOptionsFinder.php';
    }

    /** ¿Queda código de este módulo en el override? */
    public static function hasOverride()
    {
        $file = self::getOverrideFile();
        clearstatcache(true, $file);

        return is_file($file) && self::isOurs((string) file_get_contents($file));
    }

    protected static function isOurs($code)
    {
        return stripos($code, 'customerpaymentmethod') !== false;
    }

    /**
     * Quita del override solo lo que puso este módulo. Si no queda nada más, borra el
     * archivo; si otro módulo tiene ahí su código, lo respeta.
     */
    public static function removeOverride()
    {
        if (!self::hasOverride()) {
            Configuration::deleteByName('CPM_OVERRIDE_PREEXISTED');

            return self::NONE;
        }

        $file = self::getOverrideFile();
        $code = self::stripOurCode((string) file_get_contents($file));

        if ($code === '') {
            $done = @unlink($file);
        } else {
            $tmp = $file . '.cpm';
            $done = !self::isOurs($code) && @file_put_contents($tmp, $code) !== false && @rename($tmp, $file);
            if (!$done && is_file($tmp)) {
                @unlink($tmp);
            }
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
        if (!$done || self::hasOverride()) {
            return self::FAILED;
        }

        // Para que PrestaShop deje de buscar la clase en el override
        $autoload = class_exists('PrestaShop\\Autoload\\PrestashopAutoload')
            ? 'PrestaShop\\Autoload\\PrestashopAutoload' // PrestaShop 9
            : 'PrestaShopAutoload';
        call_user_func(array($autoload, 'getInstance'))->generateIndex();
        Configuration::deleteByName('CPM_OVERRIDE_PREEXISTED');

        return self::REMOVED;
    }

    /**
     * Devuelve el código sin el método present() de este módulo ni los comentarios que lo
     * nombran, o cadena vacía si la clase se queda sin contenido.
     */
    public static function stripOurCode($code)
    {
        $tokens = token_get_all($code);
        $total = count($tokens);
        $drop = array();

        for ($i = 0; $i < $total; ++$i) {
            if (is_array($tokens[$i]) && in_array($tokens[$i][0], array(T_COMMENT, T_DOC_COMMENT), true) && self::isOurs($tokens[$i][1])) {
                $drop[$i] = true;
            }
            if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) {
                continue;
            }

            $name = $i + 1;
            while ($name < $total && is_array($tokens[$name]) && $tokens[$name][0] === T_WHITESPACE) {
                ++$name;
            }
            if ($name >= $total || !is_array($tokens[$name]) || Tools::strtolower($tokens[$name][1]) !== 'present') {
                continue;
            }

            // Hasta la llave que cierra el método
            $depth = 0;
            $body = '';
            for ($end = $name; $end < $total; ++$end) {
                $token = $tokens[$end];
                $body .= is_array($token) ? $token[1] : $token;
                if ($token === '{' || (is_array($token) && in_array($token[0], array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES), true))) {
                    ++$depth;
                } elseif ($token === '}' && --$depth === 0) {
                    break;
                }
            }
            if ($end >= $total || !self::isOurs($body)) {
                continue;
            }

            // Desde "public" y su comentario, si los tiene
            $start = $i;
            $before = array(T_WHITESPACE, T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_FINAL, T_DOC_COMMENT);
            while ($start > 0 && is_array($tokens[$start - 1]) && in_array($tokens[$start - 1][0], $before, true)) {
                --$start;
            }
            for ($j = $start; $j <= $end; ++$j) {
                $drop[$j] = true;
            }
            $i = $end;
        }

        $clean = '';
        $inClass = false;
        $hasContent = false;
        foreach ($tokens as $i => $token) {
            if (isset($drop[$i])) {
                continue;
            }
            $clean .= is_array($token) ? $token[1] : $token;
            if ($token === '{') {
                $hasContent = $hasContent || $inClass;
                $inClass = true;
            } elseif ($inClass && $token !== '}' && !(is_array($token) && in_array($token[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_CLOSE_TAG), true))) {
                $hasContent = true;
            }
        }

        return $hasContent ? $clean : '';
    }

    /** Pestaña del menú de versiones anteriores: ahora todo está en Configurar */
    public static function removeTab()
    {
        $idTab = (int) Db::getInstance()->getValue(
            'SELECT `id_tab` FROM `' . _DB_PREFIX_ . 'tab` WHERE `class_name` = \'AdminCustomerPaymentMethod\'',
            false
        );
        if ($idTab) {
            $tab = new Tab($idTab);
            $tab->delete();
        }
    }

    /** Las actualizaciones no borran los archivos que ya no existen en la versión nueva */
    public static function removeOldFiles()
    {
        $dir = _PS_MODULE_DIR_ . 'customerpaymentmethod/';
        $files = array(
            'controllers/admin/AdminCustomerPaymentMethodController.php',
            'views/templates/admin/list.tpl',
            'sql/install.sql',
            'sql/uninstall.sql',
        );
        foreach ($files as $file) {
            if (is_file($dir . $file)) {
                @unlink($dir . $file);
            }
        }
        foreach (array('controllers/admin', 'controllers', 'sql') as $folder) {
            // rmdir solo borra carpetas vacías
            if (is_dir($dir . $folder)) {
                @rmdir($dir . $folder);
            }
        }
    }
}
