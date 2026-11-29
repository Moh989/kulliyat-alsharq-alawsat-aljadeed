<?php
namespace Tests\Unit;
use App\Models\{Depart,InstitutionalResource};
use App\Support\FacultyProfiles;
use PHPUnit\Framework\TestCase;

class FacultyProfilesTest extends TestCase
{
    private function profile(string $body,array $metadata=[]): InstitutionalResource
    {
        $item=(new InstitutionalResource())->forceFill(['kind'=>'faculty','title_ar'=>'أية حسن','title_en'=>'Aya Hasan','body_ar'=>$body,'body_en'=>$body,'metadata'=>$metadata]);
        $item->setRelation('department',(new Depart())->forceFill(['depart_title'=>'قسم التخدير','depart_title_en'=>'Department of Anesthesia']));return $item;
    }
    public function test_normalization_matches_arabic_hamza_diacritics_and_spacing(): void
    {
        $this->assertSame(FacultyProfiles::normalise('أية حَسن'),FacultyProfiles::normalise('اية حسن'));
        $this->assertSame('ayaharith',FacultyProfiles::normalise('Aya Harith'));
    }
    public function test_repeated_orcid_prefix_is_normalized_using_only_the_existing_identifier(): void
    {
        $this->assertSame('https://orcid.org/0000-0002-6890-7085',FacultyProfiles::canonicalUrl('orcid_url','https://orcid.org/https://orcid.org/0000-0002-6890-7085'));
    }
    public function test_placeholders_private_hosts_and_spoofed_domains_are_not_researcher_links(): void
    {
        foreach(['https://orcid.org/www.google.com','https://orcid.org.evil.test/0000-0002-6890-7085','http://orcid.org/0000-0002-6890-7085','https://10.0.2.81/cv.pdf']as $url)$this->assertNull(FacultyProfiles::canonicalUrl('orcid_url',$url));
        $this->assertNull(FacultyProfiles::canonicalUrl('scholar_url','https://www.google.com/'));
    }
    public function test_profile_links_and_definite_research_links_are_separated_without_losing_the_biography(): void
    {
        $item=$this->profile('<p>أية حسن</p><p>قسم تقنيات التخدير</p><p>نبذة أكاديمية حقيقية.</p><ul><li><a href="https://scholar.google.com/citations?user=ABC1234">Google Scholar</a></li><li><a href="https://www.researchgate.net/publication/12345_work">Published work</a></li></ul>',['official_email'=>'aya@meuc.edu.iq']);
        $data=FacultyProfiles::content($item);$this->assertArrayHasKey('scholar_url',$data['accounts']);$this->assertCount(1,$data['works']);$this->assertSame('Published work',$data['works'][0]['title']);$this->assertStringContainsString('نبذة أكاديمية حقيقية',$data['bio']);$this->assertStringNotContainsString('تقنيات التخدير',$data['bio']);$this->assertStringNotContainsString('Google Scholar',$data['bio']);$this->assertSame('aya@meuc.edu.iq',$data['email']);
    }
    public function test_explicit_empty_account_setting_hides_the_legacy_body_link(): void
    {
        $item=$this->profile('<ul><li><a href="https://orcid.org/0000-0002-6890-7085">ORCID</a></li></ul>',['orcid_url'=>'']);
        $this->assertArrayNotHasKey('orcid_url',FacultyProfiles::content($item)['accounts']);
    }
    public function test_explicit_account_setting_takes_precedence_over_legacy_link(): void
    {
        $item=$this->profile('<a href="https://scholar.google.com/citations?user=ABC1234">Google Scholar</a>',['scholar_url'=>'https://scholar.google.com/citations?user=XYZ9876']);
        $this->assertSame('https://scholar.google.com/citations?user=XYZ9876',FacultyProfiles::content($item)['accounts']['scholar_url']['url']);
    }
    public function test_unknown_qualifications_and_private_cv_links_are_not_invented_or_used(): void
    {
        $data=FacultyProfiles::content($this->profile('<p>أية حسن</p>',['cv_url'=>'http://10.0.2.81/cv.pdf']));
        $this->assertSame([],$data['accounts']);$this->assertSame([],$data['works']);$this->assertNull($data['email']);$this->assertStringNotContainsString('10.0.2.81',$data['bio']);
    }
}
