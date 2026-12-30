<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

final class PublicPageCacheTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = null;

    protected function setUp(): void
    {
        parent::setUp();
        Services::reset();
        Services::context()->clear();
        helper('app');
    }

    protected function tearDown(): void
    {
        Services::context()->clear();
        Services::resetSingle('router');
        Services::resetSingle('routes');
        parent::tearDown();
    }

    public function testHomePageIsPublicStaticAndVersioned(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Run your repair business among the stars');
        $response->assertSee('Sign In');
        $response->assertSee('Plans');
        $response->assertSee('About');
        $response->assertSee(site_url('register'));
        $response->assertSee(site_url('lang/th'));
        $response->assertDontSee('csrf-token');
        $response->assertDontSee('Go to Dashboard');

        $version = app_version();
        $response->assertSee('assets/css/theme.css?v=' . $version);
        $response->assertSee('assets/js/repire.js?v=' . $version);
        $response->assertSee('assets/css/home.css?v=' . $version);
        $response->assertSee('assets/js/home.js?v=' . $version);

        $cacheControl = (string) $response->response()->getHeaderLine('Cache-Control');
        $etag         = (string) $response->response()->getHeaderLine('ETag');

        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertNotSame('', $etag);
    }

    public function testHomePageReturns304ForMatchingEtag(): void
    {
        $first = $this->get('/');
        $first->assertStatus(200);
        $etag = (string) $first->response()->getHeaderLine('ETag');
        $this->assertNotSame('', $etag);

        $second = $this->withHeaders(['If-None-Match' => $etag])->get('/');
        $second->assertStatus(304);
        $this->assertSame('', (string) $second->response()->getBody());
    }

    public function testHomePageEtagChangesWhenVersionChanges(): void
    {
        $first = $this->get('/');
        $first->assertStatus(200);
        $etagBefore = (string) $first->response()->getHeaderLine('ETag');

        $config = config('App');
        $original = $config->appVersion;
        $config->appVersion = $original . '-bust';

        try {
            Services::context()->clear();
            $second = $this->get('/');
            $second->assertStatus(200);
            $etagAfter = (string) $second->response()->getHeaderLine('ETag');
        } finally {
            $config->appVersion = $original;
        }

        $this->assertNotSame('', $etagBefore);
        $this->assertNotSame('', $etagAfter);
        $this->assertNotSame($etagBefore, $etagAfter);
    }

    public function testAuthPageUsesAuthLayoutAndIsNotPublicPageCached(): void
    {
        $response = $this->get('login');

        $response->assertStatus(200);
        $response->assertSee('csrf-token');
        $response->assertSee('name="email"');

        $etag = (string) $response->response()->getHeaderLine('ETag');
        $this->assertSame('', $etag);
    }

    public function testLocaleSwitchRouteRedirects(): void
    {
        $response = $this->get('lang/th');
        $response->assertRedirect();
    }

    public function testHomePageRendersThaiLocale(): void
    {
        $response = $this->withSession(['site_locale' => 'th'])->get('/');

        $response->assertStatus(200);
        $response->assertSee('แพ็กเกจ');
        $response->assertSee('เข้าสู่ระบบ');
        $response->assertSee('เลือกแพ็กเกจที่เหมาะกับวงโคจรของคุณ');
    }
}
