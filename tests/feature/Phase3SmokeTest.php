<?php
declare(strict_types=1);
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

final class Phase3SmokeTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testLoginPageRenders(): void
    {
        $result = $this->get('login');
        $result->assertStatus(200);
        $result->assertSee('Sign In');
    }

    public function testRegisterPageRenders(): void
    {
        $result = $this->get('register');
        $result->assertStatus(200);
        $result->assertSee('Create Organization');
    }

    public function testAppDashboardRequiresAuth(): void
    {
        $result = $this->get('app/dashboard');
        $this->assertTrue(in_array($result->response()->getStatusCode(), [302, 401, 403], true));
    }
}