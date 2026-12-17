<?php

namespace Tests\Unit;

use App\Support\NavParent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NavParentTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function levelOne(): array
    {
        return [
            'home' => ['/'],
            'empty' => [''],
            'berita' => ['berita'],
            'game' => ['game'],
            'komunitas' => ['komunitas'],
            'bedtime index' => ['bed-time-stories'],
            'dongeng index' => ['id/dongeng'],
            'akun' => ['akun'],
            'masuk' => ['masuk'],
            'static page' => ['tentang'],
            'trailing slash' => ['berita/'],
        ];
    }

    #[DataProvider('levelOne')]
    public function test_level_one_pages_have_no_up_link(string $path): void
    {
        $this->assertNull(NavParent::resolve($path));
    }

    public function test_own_profile_is_level_one_but_other_profiles_go_to_komunitas(): void
    {
        $this->assertNull(NavParent::resolve('u/andika', false, 'u/andika'));
        $this->assertSame(['url' => '/komunitas', 'label' => 'Komunitas'], NavParent::resolve('u/budi', false, 'u/andika'));
    }

    /** @return array<string, array{string, string, string, bool}> */
    public static function deeper(): array
    {
        return [
            'topic page' => ['berita/politik', '/berita', 'Berita', false],
            'article goes to its topic' => ['berita/politik/judul-artikel', '/berita/politik', 'Politik', false],
            'article comments go to the article' => ['berita/politik/judul-artikel/komentar', '/berita/politik/judul-artikel', 'Judul artikel', false],
            'unknown topic falls back to berita label' => ['berita/zzz/judul', '/berita/zzz', 'Berita', false],
            'bedtime story' => ['bed-time-stories/seikat-ranting', '/bed-time-stories', 'Bed Time Stories', false],
            'bedtime story EN' => ['bed-time-stories/seikat-ranting', '/bed-time-stories', 'Bed Time Stories', true],
            'dongeng story' => ['id/dongeng/seikat-ranting', '/id/dongeng', 'Dongeng', false],
            'game' => ['game/mahjong/play', '/game', 'Game', false],
            'game terms' => ['game/mahjong/syarat-ketentuan', '/game/mahjong/play', 'Game', false],
            'komunitas buat' => ['komunitas/buat', '/komunitas', 'Komunitas', false],
            'komunitas nested trims one segment' => ['komunitas/halamanku/import', '/komunitas/halamanku', 'Halamanku', false],
            'profile subpage' => ['u/budi/pengikut', '/u/budi', '@budi', false],
            'curhatan post' => ['u/budi/curhatan/12', '/u/budi', '@budi', false],
            'akun subpage' => ['akun/email/verifikasi/1/abc', '/akun', 'Akun', false],
            'password reset' => ['reset-password/tok', '/masuk', 'Masuk', false],
            'generic fallback trims the last segment' => ['foo/bar/baz', '/foo/bar', 'Bar', false],
        ];
    }

    #[DataProvider('deeper')]
    public function test_deeper_pages_point_one_level_up(string $path, string $url, string $label, bool $en): void
    {
        $up = NavParent::resolve($path, $en);
        $this->assertNotNull($up);
        $this->assertSame($url, $up['url']);
        if ($label !== 'Judul artikel') {
            $this->assertSame($label, $up['label']);
        }
    }

    public function test_labels_are_english_on_english_pages(): void
    {
        $this->assertSame('News', NavParent::resolve('berita/politik', true)['label']);
        $this->assertSame('Community', NavParent::resolve('komunitas/buat', true)['label']);
    }
}
