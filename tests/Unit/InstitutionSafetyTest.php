<?php

namespace Tests\Unit;

use App\Support\InstitutionCatalog;
use App\Support\InstitutionHtml;
use PHPUnit\Framework\TestCase;

class InstitutionSafetyTest extends TestCase
{
    public function test_only_https_official_sources_are_accepted_without_credentials_or_fake_suffixes(): void
    {
        foreach (['https://meuc.edu.iq/about','https://academic.meuc.edu.iq/'] as $url) $this->assertTrue(InstitutionCatalog::officialUrl($url));
        foreach (['http://meuc.edu.iq/','https://meuc.edu.iq.evil.test/','https://user@meuc.edu.iq/','https://user:pass@meuc.edu.iq/','https://meuc.edu.iq:444/','javascript:alert(1)'] as $url) $this->assertFalse(InstitutionCatalog::officialUrl($url));
    }

    public function test_script_forms_event_handlers_and_unsafe_urls_are_removed(): void
    {
        $html=InstitutionHtml::clean('<p onclick="alert(1)">Hello<script>alert(2)</script></p><a href="jav&#x61;script:alert(3)">Link</a><img src="x" onerror="alert(4)"><form><input value="unsafe"></form><iframe src="https://evil.test"></iframe>');
        foreach (['<script','onclick','javascript:','onerror','<form','<input','<iframe'] as $unsafe) $this->assertStringNotContainsString($unsafe,$html);
        $this->assertStringContainsString('Hello',$html);
    }

    public function test_useful_document_structure_and_safe_links_are_preserved(): void
    {
        $html=InstitutionHtml::clean('<h2>عنوان</h2><table><tr><td>بيانات</td></tr></table><a href="https://meuc.edu.iq/about">المصدر</a><img src="/uploads/photo.jpg" alt="صورة">');
        foreach (['عنوان','<table>','بيانات','https://meuc.edu.iq/about','/uploads/photo.jpg','loading="lazy"'] as $value) $this->assertStringContainsString($value,$html);
    }

    public function test_the_transcribed_base_rubric_has_twenty_groups_and_one_thousand_points(): void
    {
        $rubric=json_decode(file_get_contents(__DIR__.'/../../resources/data/ministry-requirements.json'),true);
        $this->assertCount(20,$rubric['groups']);
        $this->assertSame(1000,array_sum(array_column($rubric['groups'],'weight')));
        foreach($rubric['groups'] as $group) $this->assertSame($group['weight'],array_sum(array_column($group['indicators'],'weight')));
        $this->assertCount(5,$rubric['bonus']);
    }
    public function test_editor_alignment_direction_and_image_size_survive_without_unsafe_css(): void
    {
        $html=InstitutionHtml::clean('<p dir="rtl" style="text-align:center;position:fixed;background:url(javascript:bad())" onclick="bad()">Text</p><img src="/uploads/photo.png" style="width:50%;height:9999px;float:left">');
        foreach(['dir="rtl"','text-align: center','width: 50%','float: left']as $safe)$this->assertStringContainsString($safe,$html);
        foreach(['position','background','javascript','9999','onclick']as $unsafe)$this->assertStringNotContainsString($unsafe,$html);
    }

}
