<?php
if (!defined('_PS_VERSION_')) { exit; }
class ProductStickersStickersModuleFrontController extends ModuleFrontController
{
    public $ajax=true;
    public function initContent()
    {
        parent::initContent();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $raw=Tools::getValue('ids','');
        if (!is_string($raw) || strlen($raw)>1600 || !preg_match('/^\\d+(,\\d+)*$/',$raw)) { http_response_code(400); die('{"error":"Invalid product IDs"}'); }
        $ids=array_values(array_unique(array_filter(array_map('intval',explode(',',$raw)))));
        if (count($ids)>100) { http_response_code(400); die('{"error":"Maximum 100 products"}'); }
        $shop=(int)$this->context->shop->id; $lang=(int)$this->context->language->id;
        $out=array_fill_keys($ids,[]); $today=date('Y-m-d');
        foreach (StickerRules::rows($shop,true) as $row) {
            $s=$row['settings'];
            if (($s['start'] && $s['start']>$today) || ($s['end'] && $s['end']<$today)) { continue; }
            $matches=StickerRules::matching($s,$shop,$lang,$ids);
            foreach ($matches as $id) {
                $out[$id][]=['id'=>(int)$row['id_sticker'],'name'=>$row['name'],
                    'image'=>$this->module->getPathUri().'uploads/'.$row['image'],
                    'position'=>$s['position'],'width'=>$s['width'],'offset'=>$s['offset'],'opacity'=>$s['opacity'],
                    'listing'=>$s['listing'],'detail'=>$s['detail'],'thumbnails'=>$s['thumbnails']];
            }
        }
        die(json_encode(['products'=>(object)$out],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    }
}
