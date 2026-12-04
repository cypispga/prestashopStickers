<?php
if (!defined('_PS_VERSION_')) { exit; }
require_once __DIR__ . '/classes/StickerRules.php';
class ProductStickers extends Module
{
    public function __construct()
    {
        $this->name = 'productstickers';
        $this->tab = 'advertising_marketing';
        $this->version = '1.0.0';
        $this->author = 'cypis.net';
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.8.0', 'max' => '9.99.99'];
        parent::__construct();
        $this->displayName = 'Naklejki na zdjęciach produktów';
        $this->description = 'Naklejki w pięciu pozycjach dopasowywane według kategorii, marek, produktów, cech i atrybutów.';
        $this->confirmUninstall = 'Odinstalowanie usunie reguły naklejek. Obrazy pozostaną w katalogu modułu.';
    }
    public function install()
    {
        if (!parent::install()) { return false; }
        $ok = Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'product_sticker` (
            id_sticker INT UNSIGNED NOT NULL AUTO_INCREMENT, id_shop INT UNSIGNED NOT NULL,
            name VARCHAR(160) NOT NULL, image VARCHAR(80) NOT NULL, active TINYINT UNSIGNED NOT NULL DEFAULT 1,
            priority INT NOT NULL DEFAULT 0, settings MEDIUMTEXT NOT NULL,
            PRIMARY KEY (id_sticker), KEY shop_active (id_shop,active)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
        $tab = new Tab();
        $tab->class_name = 'AdminProductStickers';
        $tab->module = $this->name;
        $tab->id_parent = (int) Tab::getIdFromClassName('AdminCatalog');
        foreach (Language::getLanguages(false) as $lang) { $tab->name[$lang['id_lang']] = 'Naklejki produktów'; }
        return $ok && $tab->add() && $this->registerHook('actionFrontControllerSetMedia');
    }
    public function uninstall()
    {
        $tab = new Tab((int) Tab::getIdFromClassName('AdminProductStickers'));
        return (!$tab->id || $tab->delete())
            && Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'product_sticker`')
            && parent::uninstall();
    }
    public function getContent()
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminProductStickers'));
    }
    public function hookActionFrontControllerSetMedia()
    {
        $this->context->controller->registerStylesheet('productstickers', 'modules/' . $this->name . '/views/css/front.css', ['media' => 'all', 'priority' => 200]);
        $this->context->controller->registerJavascript('productstickers', 'modules/' . $this->name . '/views/js/front.js', ['position' => 'bottom', 'priority' => 200]);
        Media::addJsDef(['productStickersConfig' => [
            'url' => $this->context->link->getModuleLink($this->name, 'stickers', [], true),
            'productId' => $this->context->controller->php_self === 'product' ? (int) Tools::getValue('id_product') : 0,
        ]]);
    }
}
