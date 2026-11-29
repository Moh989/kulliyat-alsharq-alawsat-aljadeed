<?php

namespace App\Support;

use App\Models\InstitutionalResource;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

final class SiteContent
{
    public const HOME = [
        'hero'=>['السلايدر','Hero slider'], 'counters'=>['العدادات','Counters'],
        'about'=>['عن الكلية','About the college'], 'why'=>['لماذا كليتنا؟','Why our college?'],
        'news'=>['آخر الأخبار','Latest news'], 'announcements'=>['الإعلانات','Announcements'],
        'links'=>['روابط مهمة','Important links'], 'numbers'=>['أرقام عن الكلية','The college in numbers'],
        'top_students'=>['الطلبة الأوائل','Top students'], 'videos'=>['مكتبة الفيديو','Video library'],
    ];

    public static function read(string $group): array
    {
        $path=Storage::disk('local')->path('meuc-content-'.$group.'.json');
        $data=is_readable($path)?json_decode(File::get($path),true):[];
        return is_array($data)?$data:[];
    }

    public static function write(string $group, array $data): void
    {
        File::ensureDirectoryExists(storage_path('app'));
        File::replace(Storage::disk('local')->path('meuc-content-'.$group.'.json'),json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
    }

    public static function chatEnabled(): bool
    {
        return (bool)(self::read('chat')['enabled'] ?? true);
    }

    public static function home(): array
    {
        $saved=self::read('home');$blocks=[];
        foreach (self::HOME as $key=>$labels) {
            $value=$saved[$key]??[];
            $blocks[$key]=['enabled'=>true,'order'=>count($blocks)*10,'title_ar'=>$labels[0],'title_en'=>$labels[1],'eyebrow_ar'=>self::eyebrows()[$key][0]??'','eyebrow_en'=>self::eyebrows()[$key][1]??''];
            foreach (array_keys($blocks[$key]) as $field) if(array_key_exists($field,$value))$blocks[$key][$field]=$value[$field];
        }
        foreach($blocks as &$block){$block['enabled']=(bool)$block['enabled'];$block['order']=(int)$block['order'];}unset($block);
        uasort($blocks,fn($a,$b)=>$a['order']<=>$b['order']);
        return $blocks;
    }

    private static function eyebrows(): array
    {
        return ['about'=>['أقرب إلى كليتك','GET TO KNOW US'],'why'=>['معرفة اليوم، أثر المستقبل','A CAMPUS OF POSSIBILITIES'],
            'news'=>['الكلية في حركة','ON CAMPUS'],'announcements'=>['كل ما يهمك','STAY INFORMED'],'links'=>['وصول سريع','QUICK ACCESS'],
            'numbers'=>['أرقام عن الكلية','THE COLLEGE IN NUMBERS'],'top_students'=>['نفخر بطلبتنا','PROUD OF OUR STUDENTS'],'videos'=>['آخر اللقطات من كليتنا','THE LATEST FROM CAMPUS']];
    }

    public static function homeEyebrow(string $key,bool $english): string
    {
        return (string)(self::home()[$key][$english?'eyebrow_en':'eyebrow_ar']??'');
    }

    public static function homeTitle(string $key,bool $english): string
    {
        $row=self::home()[$key]??[];
        return $row[$english?'title_en':'title_ar']??'';
    }

    public static function bindings(): array
    {
        $defaults=OfficialContent::ready()?['about'=>'college-history','admissions'=>'admissions-2026-2027','organization'=>'organization-chart']:['about'=>'','admissions'=>'','organization'=>''];
        return array_replace($defaults,array_intersect_key(self::read('bindings'),$defaults));
    }

    public static function bound(string $key,bool $published=true): ?InstitutionalResource
    {
        $slug=self::bindings()[$key]??'';
        if (!$slug)return null;
        $query=InstitutionalResource::where('slug',$slug);
        return ($published?$query->published():$query)->first();
    }

    public static function pageBody(string $key,bool $english,?string $legacy): string
    {
        if (empty(self::bindings()[$key]))return (string)$legacy;
        $item=self::bound($key);
        return (string)($item?->{$english?'body_en':'body_ar'}??'');
    }


    public static function directory(bool $includeHidden=false): array
    {
        $saved=self::read('directory');$sections=[];
        foreach (config('institution.sections') as $slug=>$definition) {
            $row=$saved[$slug]??[];
            if (!$includeHidden && isset($row['enabled']) && !$row['enabled'])continue;
            $sections[$slug]=[$row['title_ar']??$definition[0],$row['title_en']??$definition[1],$definition[2],
                'order'=>$row['order']??count($sections)*10,'enabled'=>(bool)($row['enabled']??true)];
        }
        uasort($sections,fn($a,$b)=>$a['order']<=>$b['order']);
        return $sections;
    }

    public static function footerText(bool $english): string
    {
        return self::read('contact')[$english?'footer_en':'footer_ar']??($english?"We plant knowledge to harvest excellence\nPaving the way for a brighter future":"نغرس العلم، لنحصد التميز\nنمهد الطريق لمستقبل مشرق");
    }

    public static function mapUrl(): string
    {
        return self::read('contact')['map_url']??'https://maps.google.com/?q='.rawurlencode('كلية الشرق الأوسط الجامعة بغداد');
    }

    public static function address(bool $english): string
    {
        $contact=self::read('contact');
        $default=$english?'Baghdad, old Al-Ameriya–Abu Ghraib road, next to Al-Karkh University of Science':'بغداد، طريق العامرية–أبو غريب القديم، مجاور جامعة الكرخ للعلوم';
        return $contact[$english?'address_en':'address_ar']??$default;
    }
}
