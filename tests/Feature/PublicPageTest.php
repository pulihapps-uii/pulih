<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Halaman informasi puskesmas terbuka untuk siapa saja. */
class PublicPageTest extends TestCase
{
    public static function halamanPublik(): array
    {
        return [
            'puskesmas' => ['home', '/puskesmas'],
            'profil' => ['profile', '/profil'],
            'layanan' => ['services', '/layanan'],
            'berita' => ['news', '/berita'],
            'kontak' => ['contact', '/kontak'],
        ];
    }

    #[DataProvider('halamanPublik')]
    public function test_tamu_bisa_membuka_halaman_publik(string $name, string $url): void
    {
        $this->assertSame(url($url), route("public.{$name}"));

        $this->get($url)->assertOk()->assertViewIs("public.{$name}");
        $this->assertGuest('admin');
        $this->assertGuest('patient');
    }
}
