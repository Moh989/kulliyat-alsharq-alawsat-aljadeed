<?php

namespace App\Support;

final class InstitutionHtml
{
    public static function clean(?string $html): string
    {
        if (trim((string) $html) === '') return '';
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="institution-content">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $allowed = ['div', 'p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'a', 'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'blockquote', 'span', 'hr', 'sup', 'sub'];
        $nodes = iterator_to_array($document->getElementsByTagName('*'));
        foreach (array_reverse($nodes) as $node) {
            if (in_array(strtolower($node->tagName), ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'link', 'meta', 'base', 'svg', 'math'], true)) {
                $node->parentNode?->removeChild($node);
                continue;
            }
            if (!in_array(strtolower($node->tagName), $allowed, true)) {
                while ($node->firstChild) $node->parentNode?->insertBefore($node->firstChild, $node);
                $node->parentNode?->removeChild($node);
                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                $value = trim($attribute->value);
                $permitted = in_array($name, ['alt', 'title', 'colspan', 'rowspan'], true);
                if($name==='dir')$permitted=in_array($value,['rtl','ltr','auto'],true);
                if($name==='style'){
                    $value=self::safeStyle($value,strtolower($node->tagName));
                    $permitted=$value!=='';
                    if($permitted)$node->setAttribute('style',$value);
                }
                if (in_array($name, ['href', 'src'], true)) {
                    $permitted = self::safeUrl($value);
                    if ($name === 'src') $permitted = $permitted && !str_starts_with($value, 'mailto:') && !str_starts_with($value, 'tel:');
                }
                if (!$permitted) $node->removeAttribute($attribute->name);
            }
            if ($node->tagName === 'a') $node->setAttribute('rel', 'noopener noreferrer');
            if ($node->tagName === 'img') $node->setAttribute('loading', 'lazy');
        }
        $root = $document->getElementById('institution-content');
        // The wrapper id is removed during sanitizing; use the first remaining div instead.
        $root ??= $document->getElementsByTagName('div')->item(0);
        if (!$root) return '';
        $result = '';
        foreach ($root->childNodes as $child) $result .= $document->saveHTML($child);
        return $result;
    }

    private static function safeStyle(string $style,string $tag): string
    {
        $kept=[];
        foreach(explode(';',$style)as $declaration){
            if(!str_contains($declaration,':'))continue;
            [$property,$value]=array_map(fn($part)=>strtolower(trim($part)),explode(':',$declaration,2));
            $allowed=$property==='text-align'&&in_array($value,['left','right','center','justify'],true);
            if(in_array($property,['margin-left','margin-right'],true)&&preg_match('/^(\d{1,3})px$/',$value,$match)&&(int)$match[1]<=150)$allowed=true;
            if($tag==='img'&&$property==='float'&&in_array($value,['left','right','none'],true))$allowed=true;
            if($tag==='img'&&$property==='width'&&preg_match('/^(\d{1,4})(%|px)$/',$value,$match)&&(int)$match[1]>=1&&(int)$match[1]<=($match[2]==='%'?100:2000))$allowed=true;
            if($allowed)$kept[$property]=$value;
        }
        return implode('; ',array_map(fn($key,$value)=>$key.': '.$value,array_keys($kept),array_values($kept)));
    }

    private static function safeUrl(string $value): bool
    {
        if (preg_match('/[\x00-\x20\\\\]/', $value)) return false;
        if (str_starts_with($value, '#')) return true;
        if (str_starts_with($value, '/') && !str_starts_with($value, '//')) return true;
        return in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?: ''), ['http', 'https', 'mailto', 'tel'], true);
    }
}
