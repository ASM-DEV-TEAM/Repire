<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Phase 0 Frontend Asset Integrity Tests:
 *  - Pinned offline AdminLTE 4.10.5 / Bootstrap 5.3.9 / Bootstrap Icons 1.13.2 install
 *  - Required runtime files, fonts, source maps, and license texts
 *  - No stale versions, no standalone Bootstrap CSS, and no AdminLTE 4.10.x deprecated sidebar role
 *
 * @internal
 */
final class FrontendAssetsTest extends CIUnitTestCase
{
    private function assetsPath(string $relative = ''): string
    {
        $base = rtrim(PUBLICPATH, '/\\') . '/assets/adminlte';

        return $relative === '' ? $base : $base . '/' . ltrim($relative, '/\\');
    }

    /**
     * @return list<string>
     */
    private function requiredRuntimeFiles(): array
    {
        return [
            'css/adminlte.min.css',
            'js/adminlte.min.js',
            'js/bootstrap.bundle.min.js',
            'icons/bootstrap-icons.min.css',
            'icons/fonts/bootstrap-icons.woff',
            'icons/fonts/bootstrap-icons.woff2',
        ];
    }

    /**
     * @return list<string>
     */
    private function requiredRepireAppFiles(): array
    {
        return [
            'public/assets/css/theme.css',
            'public/assets/css/repire.css',
            'public/assets/js/repire.js',
        ];
    }

    private function appRoot(string $relative = ''): string
    {
        $root = rtrim(ROOTPATH, '/\\') . '/';

        return $root . ltrim($relative, '/\\');
    }

    public function testPinnedRuntimeAssetsExistAndAreNonEmpty(): void
    {
        foreach ($this->requiredRuntimeFiles() as $relativePath) {
            $fullPath = $this->assetsPath($relativePath);

            $this->assertFileExists($fullPath, "Missing vendored asset: {$relativePath}");
            $this->assertGreaterThan(0, filesize($fullPath), "Empty vendored asset: {$relativePath}");
        }
    }

    public function testRepireOwnedCssAndJsLiveOutsideTheAdminLteVendorTree(): void
    {
        foreach ($this->requiredRepireAppFiles() as $relativePath) {
            $fullPath = $this->appRoot($relativePath);

            $this->assertFileExists($fullPath, "Missing Repire asset: {$relativePath}");
            $this->assertGreaterThan(0, filesize($fullPath), "Empty Repire asset: {$relativePath}");
        }

        $this->assertFileDoesNotExist($this->assetsPath('css/theme.css'));
        $this->assertFileDoesNotExist($this->assetsPath('css/repire.css'));
        $this->assertFileDoesNotExist($this->assetsPath('js/repire.js'));
        $this->assertDirectoryDoesNotExist($this->appRoot('public/assets/repire'));
    }

    public function testAssetHeadersDeclarePinnedVersions(): void
    {
        $expectedVersions = [
            'css/adminlte.min.css'       => 'AdminLTE v4.10.5',
            'js/adminlte.min.js'         => 'AdminLTE v4.10.5',
            'js/bootstrap.bundle.min.js' => 'Bootstrap v5.3.9',
            'icons/bootstrap-icons.min.css' => 'Bootstrap Icons v1.13.2',
        ];

        foreach ($expectedVersions as $relativePath => $expectedHeader) {
            $contents = (string) file_get_contents($this->assetsPath($relativePath));

            $this->assertStringContainsString(
                $expectedHeader,
                $contents,
                "Unexpected version header in {$relativePath}"
            );
        }
    }

    public function testStaleVersionsAndStandaloneBootstrapCssAreAbsent(): void
    {
        $assertNoStaleVersion = function (string $relativePath, array $staleVersions): void {
            $header = substr((string) file_get_contents($this->assetsPath($relativePath)), 0, 512);

            foreach ($staleVersions as $staleVersion) {
                $this->assertStringNotContainsString(
                    $staleVersion,
                    $header,
                    "Stale version {$staleVersion} found in {$relativePath}"
                );
            }
        };

        $assertNoStaleVersion('css/adminlte.min.css', ['4.0.0-beta3']);
        $assertNoStaleVersion('js/adminlte.min.js', ['4.0.0-beta3']);
        $assertNoStaleVersion('js/bootstrap.bundle.min.js', ['5.3.3']);
        $assertNoStaleVersion('icons/bootstrap-icons.min.css', ['1.11.3']);

        // AdminLTE already compiles Bootstrap CSS into adminlte.min.css.
        $this->assertFileDoesNotExist($this->assetsPath('css/bootstrap.min.css'));
    }

    public function testBootstrapIconsFontReferencesResolveInsideIconsDirectory(): void
    {
        $css = (string) file_get_contents($this->assetsPath('icons/bootstrap-icons.min.css'));

        $this->assertMatchesRegularExpression('~url\("fonts/bootstrap-icons\.woff2\?[^"]+"\)~', $css);
        $this->assertMatchesRegularExpression('~url\("fonts/bootstrap-icons\.woff\?[^"]+"\)~', $css);

        preg_match_all('~url\("fonts/([^"?]+)~', $css, $matches);

        $fonts = array_values(array_unique($matches[1] ?? []));
        sort($fonts, SORT_STRING);

        $this->assertSame(['bootstrap-icons.woff', 'bootstrap-icons.woff2'], $fonts);

        foreach ($fonts as $font) {
            $this->assertFileExists($this->assetsPath('icons/fonts/' . $font));
        }
    }

    public function testJavaScriptAndCssSourceMapReferencesAreShipped(): void
    {
        $sourceMaps = [
            'css/adminlte.min.css'       => 'adminlte.min.css.map',
            'js/adminlte.min.js'         => 'adminlte.min.js.map',
            'js/bootstrap.bundle.min.js' => 'bootstrap.bundle.min.js.map',
        ];

        foreach ($sourceMaps as $relativePath => $mapName) {
            $asset = $this->assetsPath($relativePath);
            $map   = $this->assetsPath(dirname($relativePath) . '/' . $mapName);
            $tail  = substr((string) file_get_contents($asset), -256);

            $this->assertStringContainsString('sourceMappingURL=' . $mapName, $tail);
            $this->assertFileExists($map);
            $this->assertGreaterThan(0, filesize($map));
        }
    }

    public function testLicenseTextsAndVendorReadmeArePresent(): void
    {
        $licenseFiles = [
            'licenses/AdminLTE-LICENSE.txt',
            'licenses/Bootstrap-LICENSE.txt',
            'licenses/Bootstrap-Icons-LICENSE.txt',
        ];

        foreach ($licenseFiles as $relativePath) {
            $fullPath = $this->assetsPath($relativePath);

            $this->assertFileExists($fullPath);
            $this->assertGreaterThan(500, filesize($fullPath));
            $this->assertStringContainsString('MIT', (string) file_get_contents($fullPath));
        }

        $readme = (string) file_get_contents($this->assetsPath('README.md'));

        $this->assertStringContainsString('4.10.5', $readme);
        $this->assertStringContainsString('5.3.9', $readme);
        $this->assertStringContainsString('1.13.2', $readme);
    }

    public function testLayoutsLoadPinnedAssetsWithoutStandaloneBootstrapCss(): void
    {
        $layoutFiles = [
            APPPATH . 'Views/layouts/admin.php',
            APPPATH . 'Views/layouts/public.php',
            APPPATH . 'Views/layouts/print.php',
        ];

        foreach ($layoutFiles as $layoutFile) {
            $source = (string) file_get_contents($layoutFile);

            $this->assertStringNotContainsString('css/bootstrap.min.css', $source, "Standalone Bootstrap CSS referenced in {$layoutFile}");
            $this->assertStringContainsString('assets/adminlte/icons/bootstrap-icons.min.css', $source);
        }

        $adminLayout = (string) file_get_contents(APPPATH . 'Views/layouts/admin.php');

        $this->assertStringContainsString('assets/adminlte/css/adminlte.min.css', $adminLayout);
        $this->assertStringContainsString('assets/adminlte/js/bootstrap.bundle.min.js', $adminLayout);
        $this->assertStringContainsString('assets/adminlte/js/adminlte.min.js', $adminLayout);
        $this->assertStringContainsString('assets/adminlte/plugins/tabulator/tabulator_bootstrap5.min.css', $adminLayout);
        $this->assertStringContainsString('assets/adminlte/plugins/tabulator/tabulator.min.js', $adminLayout);
        $this->assertStringContainsString('assets/css/theme.css', $adminLayout);
        $this->assertStringContainsString('assets/css/repire.css', $adminLayout);
        $this->assertStringContainsString('assets/js/repire.js', $adminLayout);
        $this->assertStringNotContainsString('assets/adminlte/css/theme.css', $adminLayout);
        $this->assertStringNotContainsString('assets/adminlte/css/repire.css', $adminLayout);
        $this->assertStringNotContainsString('assets/adminlte/js/repire.js', $adminLayout);
        $this->assertStringNotContainsString('assets/repire/', $adminLayout);
        $this->assertTrue(
            strpos($adminLayout, 'assets/css/theme.css') < strpos($adminLayout, 'assets/css/repire.css'),
            'theme.css must load before repire.css'
        );

        $publicLayout = (string) file_get_contents(APPPATH . 'Views/layouts/public.php');

        $this->assertStringContainsString('assets/css/theme.css', $publicLayout);
        $this->assertStringContainsString('assets/css/repire.css', $publicLayout);
        $this->assertStringContainsString('assets/js/repire.js', $publicLayout);
        $this->assertStringNotContainsString('assets/adminlte/css/theme.css', $publicLayout);
        $this->assertStringNotContainsString('assets/adminlte/css/repire.css', $publicLayout);
        $this->assertStringNotContainsString('assets/adminlte/js/repire.js', $publicLayout);
        $this->assertStringNotContainsString('assets/repire/', $publicLayout);
    }

    public function testTabulatorAssetsAreVendoredOfflineWithLicense(): void
    {
        $required = [
            'plugins/tabulator/tabulator.min.js',
            'plugins/tabulator/tabulator.min.css',
            'plugins/tabulator/tabulator_bootstrap5.min.css',
            'licenses/Tabulator-LICENSE.txt',
        ];

        foreach ($required as $relativePath) {
            $fullPath = $this->assetsPath($relativePath);
            $this->assertFileExists($fullPath, "Missing vendored Tabulator asset: {$relativePath}");
            $this->assertGreaterThan(0, filesize($fullPath), "Empty vendored Tabulator asset: {$relativePath}");
        }

        $jsHeader = substr((string) file_get_contents($this->assetsPath('plugins/tabulator/tabulator.min.js')), 0, 256);
        $this->assertStringContainsString('Tabulator v6.3.1', $jsHeader);

        $license = (string) file_get_contents($this->assetsPath('licenses/Tabulator-LICENSE.txt'));
        $this->assertStringContainsString('MIT', $license);

        $readme = (string) file_get_contents($this->assetsPath('README.md'));
        $this->assertStringContainsString('Tabulator', $readme);
        $this->assertStringContainsString('6.3.1', $readme);
    }

    public function testSidebarUsesCurrentAdminLteAccessibleMarkup(): void
    {
        $sidebar = (string) file_get_contents(APPPATH . 'Views/partials/admin/sidebar.php');

        $this->assertStringContainsString('data-lte-toggle="treeview"', $sidebar);
        $this->assertStringNotContainsString('role="menu"', $sidebar);
    }
}
