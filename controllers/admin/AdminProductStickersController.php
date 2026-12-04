<?php
if (!defined('_PS_VERSION_')) { exit; }
class AdminProductStickersController extends ModuleAdminController
{
    public function __construct() { $this->bootstrap=true; parent::__construct(); }
    public function initContent()
    {
        parent::initContent();
        $this->context->smarty->assign([
            'ps_api'=>$this->context->link->getAdminLink('AdminProductStickers'),
            'ps_token'=>$this->token,
            'ps_images'=>$this->module->getPathUri().'uploads/',
            'ps_single'=>Shop::getContext()===Shop::CONTEXT_SHOP,
        ]);
        $this->setTemplate('manage.tpl');
    }
    public function setMedia($isNewTheme=false)
    {
        parent::setMedia($isNewTheme);
        $this->addCSS($this->module->getPathUri().'views/css/admin.css');
        $this->addJS($this->module->getPathUri().'views/js/admin.js');
    }
    private function reply($value,$status=200)
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        die(json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    }
    public function ajaxProcessStickers()
    {
        if (!$this->context->employee || !$this->context->employee->isLoggedBack()) {
            $this->reply(['error'=>'Sesja wygasła. Zaloguj się ponownie do panelu i odśwież stronę modułu.'],401);
        }
        if (!$this->checkToken()) {
            $this->reply(['error'=>'Nieprawidłowy token bezpieczeństwa. Odśwież stronę konfiguracji modułu.'],403);
        }
        if (!$this->access('view')) {
            $this->reply(['error'=>'Brak uprawnień do zakładki Naklejki produktów. Administrator powinien nadać Twojemu profilowi uprawnienie Wyświetlanie w Zaawansowane > Zespół > Uprawnienia.'],403);
        }
        if (Shop::getContext()!==Shop::CONTEXT_SHOP) { $this->reply(['error'=>'Wybierz jeden sklep w przełączniku multistore.'],400); }
        $shop=(int)$this->context->shop->id; $lang=(int)$this->context->language->id;
        try {
            $op=Tools::getValue('op','list');
            if ($op==='list') { $this->reply(['rows'=>StickerRules::rows($shop),'defaults'=>StickerRules::defaults()]); }
            if ($op==='search') {
                $selected=Tools::getValue('ids','');
                $ids=$selected!=='' ? array_slice(array_filter(array_map('intval',explode(',',(string)$selected))),0,200) : [];
                $this->reply(['items'=>$this->lookup((string)Tools::getValue('kind'),(string)Tools::getValue('q',''),$ids)]);
            }
            if ($op==='preview') {
                $s=StickerRules::normalize(json_decode((string)Tools::getValue('settings'),true));
                $this->reply(StickerRules::matching($s,$shop,$lang,null,true));
            }
            if ($_SERVER['REQUEST_METHOD']!=='POST') { $this->reply(['error'=>'Wymagana metoda POST.'],405); }
            $id=(int)Tools::getValue('id',0);
            $old=$id ? Db::getInstance()->getRow('SELECT * FROM `'._DB_PREFIX_.'product_sticker` WHERE id_sticker='.$id.' AND id_shop='.$shop) : false;
            if ($id && !$old) { throw new InvalidArgumentException('Nie znaleziono naklejki w bieżącym sklepie.'); }
            $permission=$op==='delete'?'delete':($id?'edit':'add');
            if (!$this->access($permission)) { $this->reply(['error'=>'Brak uprawnień do tej operacji.'],403); }
            if ($op==='delete') {
                if (!$old || !Db::getInstance()->delete('product_sticker','id_sticker='.$id.' AND id_shop='.$shop)) { throw new RuntimeException('Nie udało się usunąć naklejki.'); }
                $this->reply(['ok'=>true]);
            }
            if ($op!=='save') { throw new InvalidArgumentException('Nieznana operacja.'); }
            $name=trim((string)Tools::getValue('name',''));
            if ($name==='' || Tools::strlen($name)>160) { throw new InvalidArgumentException('Podaj nazwę o długości do 160 znaków.'); }
            $s=StickerRules::normalize(json_decode((string)Tools::getValue('settings'),true));
            $priority=Tools::getValue('priority',0);
            if (filter_var($priority,FILTER_VALIDATE_INT)===false || abs((int)$priority)>100000) { throw new InvalidArgumentException('Priorytet musi być liczbą od -100000 do 100000.'); }
            $image=$old ? $old['image'] : '';
            $newImage='';
            if (isset($_FILES['image']) && $_FILES['image']['error']!==UPLOAD_ERR_NO_FILE) {
                $file=$_FILES['image'];
                if ($file['error']!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size']>4*1024*1024) { throw new InvalidArgumentException('Nie udało się wgrać obrazu. Maksymalny rozmiar: 4 MB.'); }
                $info=@getimagesize($file['tmp_name']);
                $types=[IMAGETYPE_PNG=>'png',IMAGETYPE_JPEG=>'jpg',IMAGETYPE_GIF=>'gif',IMAGETYPE_WEBP=>'webp'];
                if (!$info || !isset($types[$info[2]]) || $info[0]>6000 || $info[1]>6000 || $info[0]*$info[1]>16000000) { throw new InvalidArgumentException('Wybierz PNG, WebP, JPG lub GIF, maks. 6000 px i 16 mln pikseli.'); }
                $newImage=bin2hex(random_bytes(16)).'.'.$types[$info[2]];
                if (!move_uploaded_file($file['tmp_name'],_PS_MODULE_DIR_.'productstickers/uploads/'.$newImage)) { throw new RuntimeException('Brak możliwości zapisu obrazu w katalogu uploads modułu.'); }
                $image=$newImage;
            }
            if (!$image) { throw new InvalidArgumentException('Dodaj obraz naklejki.'); }
            $data=['id_shop'=>$shop,'name'=>pSQL($name),'image'=>pSQL($image),'active'=>(int)(Tools::getValue('active')==='1'),'priority'=>(int)$priority,'settings'=>pSQL(json_encode($s))];
            $ok=$id ? Db::getInstance()->update('product_sticker',$data,'id_sticker='.$id.' AND id_shop='.$shop) : Db::getInstance()->insert('product_sticker',$data);
            if (!$ok) {
                if ($newImage) { @unlink(_PS_MODULE_DIR_.'productstickers/uploads/'.$newImage); }
                throw new RuntimeException('Nie udało się zapisać reguły.');
            }
            $this->reply(['ok'=>true,'id'=>$id?:Db::getInstance()->Insert_ID()]);
        } catch (InvalidArgumentException $e) { $this->reply(['error'=>$e->getMessage()],400);
        } catch (Throwable $e) {
            PrestaShopLogger::addLog('productstickers: '.$e->getMessage(),3);
            $this->reply(['error'=>'Operacja nie powiodła się. Sprawdź dziennik PrestaShop i prawa zapisu modułu.'],500);
        }
    }
    private function lookup($kind,$q,$ids)
    {
        $p=_DB_PREFIX_; $shop=(int)$this->context->shop->id; $lang=(int)$this->context->language->id;
        switch ($kind) {
            case 'products': case 'exclude':
                $from='`'.$p.'product` x INNER JOIN `'.$p.'product_shop` xs ON xs.id_product=x.id_product AND xs.id_shop='.$shop.' INNER JOIN `'.$p.'product_lang` l ON l.id_product=x.id_product AND l.id_shop='.$shop.' AND l.id_lang='.$lang;
                $id='x.id_product'; $label="CONCAT(l.name,' [',COALESCE(x.reference,''),']')"; $search="CONCAT(l.name,' ',COALESCE(x.reference,''))"; break;
            case 'categories':
                $from='`'.$p.'category` x INNER JOIN `'.$p.'category_shop` xs ON xs.id_category=x.id_category AND xs.id_shop='.$shop.' INNER JOIN `'.$p.'category_lang` l ON l.id_category=x.id_category AND l.id_shop='.$shop.' AND l.id_lang='.$lang;
                $id='x.id_category';
                $label="CONCAT(COALESCE((SELECT parent.name FROM `".$p."category_lang` parent WHERE parent.id_category=x.id_parent AND parent.id_shop=".$shop." AND parent.id_lang=".$lang."),''),' / ',l.name)"; $search='l.name'; break;
            case 'manufacturers':
                $from='`'.$p.'manufacturer` x INNER JOIN `'.$p.'manufacturer_shop` xs ON xs.id_manufacturer=x.id_manufacturer AND xs.id_shop='.$shop;
                $id='x.id_manufacturer'; $label=$search='x.name'; break;
            case 'features':
                $from='`'.$p.'feature_value` x INNER JOIN `'.$p.'feature_value_lang` l ON l.id_feature_value=x.id_feature_value AND l.id_lang='.$lang.' INNER JOIN `'.$p.'feature_lang` g ON g.id_feature=x.id_feature AND g.id_lang='.$lang.' INNER JOIN `'.$p.'feature_shop` xs ON xs.id_feature=x.id_feature AND xs.id_shop='.$shop;
                $id='x.id_feature_value'; $label=$search="CONCAT(g.name,': ',l.value)"; break;
            case 'attributes':
                $from='`'.$p.'attribute` x INNER JOIN `'.$p.'attribute_lang` l ON l.id_attribute=x.id_attribute AND l.id_lang='.$lang.' INNER JOIN `'.$p.'attribute_group_lang` g ON g.id_attribute_group=x.id_attribute_group AND g.id_lang='.$lang.' INNER JOIN `'.$p.'attribute_shop` xs ON xs.id_attribute=x.id_attribute AND xs.id_shop='.$shop;
                $id='x.id_attribute'; $label=$search="CONCAT(g.name,': ',l.name)"; break;
            default: throw new InvalidArgumentException('Nieznany rodzaj filtra.');
        }
        $q=Tools::substr(trim($q),0,100);
        $where=$ids ? $id.' IN ('.implode(',',array_map('intval',$ids)).')' : '1=1';
        if (!$ids && $q!=='') {
            $number=ltrim($q,'#');
            $where='('.$search." LIKE '%".pSQL($q)."%'".(ctype_digit($number)?' OR '.$id.'='.(int)$number:'').')';
        }
        return Db::getInstance()->executeS('SELECT DISTINCT '.$id.' AS id,'.$label.' AS label FROM '.$from.' WHERE '.$where.' ORDER BY label LIMIT '.($ids?'200':'40'));
    }
}
