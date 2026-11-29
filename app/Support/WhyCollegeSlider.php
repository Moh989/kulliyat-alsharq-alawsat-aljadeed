<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{File, Storage};
use Illuminate\Validation\ValidationException;

final class WhyCollegeSlider
{
    public const MAX_SLIDES = 12;

    public static function path(): string { return Storage::disk('local')->path('meuc-content-why-slider.json'); }

    public static function emptySlide(): array
    {
        return ['id'=>'','image'=>'','caption_ar'=>'','caption_en'=>'','alt_ar'=>'','alt_en'=>'','enabled'=>true,'focal_x'=>50,'focal_y'=>50];
    }

    public static function defaults(): array
    {
        return ['settings'=>['enabled'=>true,'autoplay'=>true,'interval'=>7,'transition_ms'=>650], 'slides'=>[
            array_replace(self::emptySlide(), ['id'=>'campus','image'=>'@campus','caption_ar'=>'الحرم الجامعي','caption_en'=>'Our campus','alt_ar'=>'حرم كلية الشرق الأوسط الجامعة','alt_en'=>'Middle East University College campus','focal_y'=>65]),
        ]];
    }

    public static function safeImage(string $path): bool
    {
        return in_array($path,['@campus','meuc-design/images/campus-wide.jpg'],true)
            || (bool)preg_match('~\Auploads/meuc-why-[a-f0-9]{32}\.(?:jpg|png|webp)\z~D',$path);
    }

    public static function image(array $slide): string
    {
        $path=(string)($slide['image']??'');
        // Existing saved galleries may still contain this retired built-in path.
        return in_array($path,['@campus','meuc-design/images/campus-wide.jpg'],true)
            ? CampusPhoto::path() : (self::safeImage($path) ? $path : '');
    }

    public static function load(): array
    {
        $defaults=self::defaults();
        $raw=is_readable(self::path()) ? json_decode(File::get(self::path()),true) : null;
        if(!is_array($raw)||!isset($raw['settings'],$raw['slides'])||!is_array($raw['settings'])||!is_array($raw['slides']))return $defaults;
        $settings=array_replace($defaults['settings'],array_intersect_key($raw['settings'],$defaults['settings']));
        $settings['enabled']=(bool)$settings['enabled'];$settings['autoplay']=(bool)$settings['autoplay'];
        $settings['interval']=max(4,min(20,(int)$settings['interval']));$settings['transition_ms']=max(250,min(1500,(int)$settings['transition_ms']));
        $slides=[];$ids=[];
        foreach(array_slice($raw['slides'],0,self::MAX_SLIDES)as $row){
            if(!is_array($row))continue;
            $slide=array_replace(self::emptySlide(),array_intersect_key($row,self::emptySlide()));
            if(!is_string($slide['id'])||!preg_match('/\A[a-zA-Z0-9-]{1,60}\z/D',$slide['id'])||isset($ids[$slide['id']])||!is_string($slide['image'])||!self::safeImage($slide['image']))continue;
            foreach(['caption_ar','caption_en','alt_ar','alt_en']as $field)$slide[$field]=is_string($slide[$field])?mb_substr(trim($slide[$field]),0,200):'';
            $slide['enabled']=(bool)$slide['enabled'];
            foreach(['focal_x','focal_y']as $field)$slide[$field]=max(0,min(100,(int)$slide[$field]));
            $slides[]=$slide;$ids[$slide['id']]=true;
        }
        return compact('settings','slides');
    }

    public static function revision(): string
    {
        return hash('sha256',is_readable(self::path())?File::get(self::path()):'initial');
    }

    public static function change(callable $callback,string $revision): void
    {
        File::ensureDirectoryExists(dirname(self::path()));
        $lock=fopen(self::path().'.lock','c');
        if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('تعذّر حفظ سلايدر لماذا كليتنا.');
        try{
            if(!hash_equals(self::revision(),$revision))throw ValidationException::withMessages(['revision'=>'تغيّر السلايدر بعد فتح هذه الصفحة. حدّث الصفحة لحماية التعديلات الأحدث.']);
            $data=$callback(self::load());
            File::replace(self::path(),json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n");
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }

    public static function store(UploadedFile $file): string
    {
        $extension=match($file->getMimeType()){'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp',default=>throw new \InvalidArgumentException('Unsupported image.')};
        $name='meuc-why-'.bin2hex(random_bytes(16)).'.'.$extension;
        File::ensureDirectoryExists(public_path('uploads'));
        $file->move(public_path('uploads'),$name);
        return 'uploads/'.$name;
    }

    public static function deleteOwned(?string $path): void
    {
        if($path&&preg_match('~\Auploads/meuc-why-[a-f0-9]{32}\.(?:jpg|png|webp)\z~D',$path))File::delete(public_path($path));
    }

    public static function visible(bool $english): array
    {
        $config=self::load();if(!$config['settings']['enabled'])return [];
        $result=[];
        foreach($config['slides']as $slide){
            $image=self::image($slide);
            if(!$slide['enabled']||!$image||!is_file(public_path($image)))continue;
            $slide['image']=$image;
            $slide['caption']=$english?$slide['caption_en']:$slide['caption_ar'];
            $slide['alt']=($english?$slide['alt_en']:$slide['alt_ar']) ?: ($slide['caption'] ?: ($english?'Middle East University College':'كلية الشرق الأوسط الجامعة'));
            $result[]=$slide;
        }
        return $result;
    }
}
