<?php

namespace App\Support;

use App\Models\ContentOrigin;
use App\Models\Depart;
use App\Models\InstitutionalResource;

final class AdmissionFees
{
    public static function rows(?InstitutionalResource $resource): array
    {
        $rows=$resource?->metadata['fee_rows']??[];
        $origins=null;$result=[];
        foreach ($rows as $row) {
            if (!isset($row['department_id']) && isset($row['department_remote_id'])) {
                $origins??=ContentOrigin::where('local_table','departs')->pluck('local_id','source_key');
                $row['department_id']=$origins['department:'.$row['department_remote_id']]??null;
            }
            $result[]=$row;
        }
        return $result;
    }

    public static function table(array $rows,bool $english): string
    {
        $departs=Depart::whereIn('id',array_column($rows,'department_id'))->get()->keyBy('id');
        return view('front.institution.fees',compact('rows','departs','english'))->render();
    }

    public static function replaceTable(?string $body,string $table): string
    {
        $document=new \DOMDocument();$previous=libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="fee-body">'.($body??'').'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();libxml_use_internal_errors($previous);
        $root=$document->getElementById('fee-body');
        $fragment=$document->createDocumentFragment();
        $fragment->appendXML($table);
        $existing=$root->getElementsByTagName('table')->item(0);
        if ($existing)$existing->parentNode->replaceChild($fragment,$existing);else$root->appendChild($fragment);
        $html='';foreach($root->childNodes as $node)$html.=$document->saveHTML($node);
        return InstitutionHtml::clean($html);
    }

    public static function posterUrl(?string $url): string
    {
        if(!$url)return '';
        $manifest=storage_path('app/official-source-cache/assets/manifest.json');
        if(is_readable($manifest))foreach(json_decode(file_get_contents($manifest),true)??[]as $asset){
            if(($asset['url']??'')!==$url)continue;
            $path='uploads/official-'.substr($asset['sha256'],0,24).'.'.$asset['format'];
            if(is_file(public_path($path)))return '/'.$path;
        }
        return $url;
    }

    public static function cutoff(?string $value,bool $english): string
    {
        if ($value===null || trim($value)==='')return '—';
        return $english?strtr($value,['علمي'=>'science','مهني'=>'vocational','صناعة'=>'industrial','لا يوجد'=>'Not offered']):$value;
    }
}
