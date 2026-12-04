<?php
if (!defined('_PS_VERSION_')) { exit; }
class StickerRules
{
    public static function defaults()
    {
        return ['position'=>'top-left','width'=>25,'offset'=>3,'opacity'=>100,
            'listing'=>true,'detail'=>true,'thumbnails'=>false,'mode'=>'all','all_products'=>false,'descendants'=>true,
            'categories'=>[],'manufacturers'=>[],'products'=>[],'exclude'=>[],'features'=>[],'attributes'=>[],'flags'=>[],'start'=>'','end'=>''];
    }
    public static function normalize($input)
    {
        if (!is_array($input)) { throw new InvalidArgumentException('Nieprawidłowe ustawienia.'); }
        $s = self::defaults();
        foreach (['categories','manufacturers','products','exclude','features','attributes'] as $key) {
            $values = isset($input[$key]) ? $input[$key] : [];
            if (!is_array($values) || count($values)>200) { throw new InvalidArgumentException('Maksymalnie 200 pozycji w jednym filtrze.'); }
            foreach ($values as $id) {
                if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id<1) { throw new InvalidArgumentException('Nieprawidłowy identyfikator filtra.'); }
            }
            $s[$key] = array_values(array_unique(array_map('intval',$values)));
        }
        $s['position'] = isset($input['position']) ? $input['position'] : '';
        if (!in_array($s['position'],['top-left','top-right','bottom-left','bottom-right','center'],true)) { throw new InvalidArgumentException('Wybierz pozycję naklejki.'); }
        foreach (['width'=>[5,70],'offset'=>[0,20],'opacity'=>[10,100]] as $key=>$range) {
            if (!isset($input[$key]) || !is_numeric($input[$key]) || $input[$key]<$range[0] || $input[$key]>$range[1]) { throw new InvalidArgumentException('Nieprawidłowa wartość: '.$key); }
            $s[$key]=(int)$input[$key];
        }
        foreach (['listing','detail','thumbnails','all_products','descendants'] as $key) { $s[$key]=!empty($input[$key]); }
        $s['mode']=isset($input['mode']) && $input['mode']==='any' ? 'any' : 'all';
        $flags=isset($input['flags']) ? $input['flags'] : [];
        if (!is_array($flags) || array_diff($flags,['on_sale','new','virtual','orderable'])) { throw new InvalidArgumentException('Nieprawidłowe właściwości produktu.'); }
        $s['flags']=array_values(array_unique($flags));
        foreach (['start','end'] as $key) {
            $value=isset($input[$key]) ? $input[$key] : '';
            if (!is_string($value)) { throw new InvalidArgumentException('Nieprawidłowa data.'); }
            if ($value!=='') {
                $date=DateTime::createFromFormat('!Y-m-d',$value);
                if (!$date || $date->format('Y-m-d')!==$value) { throw new InvalidArgumentException('Nieprawidłowa data.'); }
            }
            $s[$key]=$value;
        }
        if ($s['start'] && $s['end'] && $s['start']>$s['end']) { throw new InvalidArgumentException('Data końcowa musi przypadać po początkowej.'); }
        $hasFilter=false;
        foreach (['categories','manufacturers','products','features','attributes','flags'] as $key) { $hasFilter=$hasFilter || !empty($s[$key]); }
        if (!$hasFilter && !$s['all_products']) { throw new InvalidArgumentException('Dodaj filtr lub zaznacz „Wszystkie produkty”.'); }
        if (!$s['listing'] && !$s['detail']) { throw new InvalidArgumentException('Włącz przynajmniej jedno miejsce wyświetlania.'); }
        return $s;
    }
    public static function rows($shop,$activeOnly=false)
    {
        $rows=Db::getInstance()->executeS('SELECT * FROM `'._DB_PREFIX_.'product_sticker` WHERE id_shop='.(int)$shop.($activeOnly?' AND active=1':'').' ORDER BY priority DESC,id_sticker DESC');
        foreach ($rows as &$row) { $row['settings']=array_merge(self::defaults(),(array)json_decode($row['settings'],true)); }
        return $rows;
    }
    public static function where($s,$shop)
    {
        $p=_DB_PREFIX_; $parts=[];
        $ids=function($values) { return implode(',',array_map('intval',$values)); };
        if ($s['categories']) {
            $list=$ids($s['categories']);
            if ($s['descendants']) {
                $parts[]='EXISTS (SELECT 1 FROM `'.$p.'category_product` cp INNER JOIN `'.$p.'category` child ON child.id_category=cp.id_category INNER JOIN `'.$p.'category` ancestor ON child.nleft>=ancestor.nleft AND child.nright<=ancestor.nright WHERE cp.id_product=p.id_product AND ancestor.id_category IN ('.$list.'))';
            } else { $parts[]='EXISTS (SELECT 1 FROM `'.$p.'category_product` cp WHERE cp.id_product=p.id_product AND cp.id_category IN ('.$list.'))'; }
        }
        if ($s['manufacturers']) { $parts[]='p.id_manufacturer IN ('.$ids($s['manufacturers']).')'; }
        if ($s['products']) { $parts[]='p.id_product IN ('.$ids($s['products']).')'; }
        if ($s['features']) { $parts[]='EXISTS (SELECT 1 FROM `'.$p.'feature_product` fp WHERE fp.id_product=p.id_product AND fp.id_feature_value IN ('.$ids($s['features']).'))'; }
        if ($s['attributes']) { $parts[]='EXISTS (SELECT 1 FROM `'.$p.'product_attribute` pa INNER JOIN `'.$p.'product_attribute_shop` pas ON pas.id_product_attribute=pa.id_product_attribute AND pas.id_shop='.(int)$shop.' INNER JOIN `'.$p.'product_attribute_combination` pac ON pac.id_product_attribute=pa.id_product_attribute WHERE pa.id_product=p.id_product AND pac.id_attribute IN ('.$ids($s['attributes']).'))'; }
        $flags=[];
        foreach ($s['flags'] as $flag) {
            if ($flag==='on_sale') { $flags[]='ps.on_sale=1'; }
            if ($flag==='virtual') { $flags[]='p.is_virtual=1'; }
            if ($flag==='orderable') { $flags[]='ps.available_for_order=1'; }
            if ($flag==='new') { $flags[]="ps.date_add >= '".pSQL(date('Y-m-d H:i:s',strtotime('-'.max(1,(int)Configuration::get('PS_NB_DAYS_NEW_PRODUCT')).' days')))."'"; }
        }
        if ($flags) { $parts[]='('.implode(' OR ',$flags).')'; }
        $where=$parts ? '('.implode($s['mode']==='any'?' OR ':' AND ',$parts).')' : ($s['all_products']?'1=1':'1=0');
        if ($s['exclude']) { $where.=' AND p.id_product NOT IN ('.$ids($s['exclude']).')'; }
        return $where;
    }
    public static function matching($s,$shop,$lang,$ids=null,$preview=false)
    {
        $base=' FROM `'._DB_PREFIX_.'product` p INNER JOIN `'._DB_PREFIX_.'product_shop` ps ON ps.id_product=p.id_product AND ps.id_shop='.(int)$shop.' WHERE '.self::where($s,$shop);
        if ($ids!==null) {
            if (!$ids) { return []; }
            $base.=' AND p.id_product IN ('.implode(',',array_map('intval',$ids)).') AND ps.active=1';
        }
        if (!$preview) { return array_map('intval',array_column(Db::getInstance()->executeS('SELECT p.id_product'.$base),'id_product')); }
        $count=(int)Db::getInstance()->getValue('SELECT COUNT(*)'.$base);
        $rows=Db::getInstance()->executeS('SELECT p.id_product,ps.active,(SELECT pl.name FROM `'._DB_PREFIX_.'product_lang` pl WHERE pl.id_product=p.id_product AND pl.id_lang='.(int)$lang.' AND pl.id_shop='.(int)$shop.') AS name'.$base.' ORDER BY p.id_product DESC LIMIT 50');
        return ['count'=>$count,'products'=>$rows];
    }
}
