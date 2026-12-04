<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pwa_manifest_service_worker_and_icons_exist(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame('/', $manifest['id'] ?? null);
        $this->assertSame('STOCKPRO', $manifest['short_name'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('#101d35', $manifest['theme_color'] ?? null);

        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('pwa/icon-192.png'));
        $this->assertFileExists(public_path('pwa/icon-512.png'));
        $this->assertFileExists(public_path('pwa/apple-touch-icon.png'));
        $this->assertFileExists(public_path('pwa/icon.svg'));

        $assetLinksPath = public_path('.well-known/assetlinks.json');
        $this->assertFileExists($assetLinksPath);
        $assetLinks = json_decode((string) file_get_contents($assetLinksPath), true);
        $this->assertIsArray($assetLinks);
        $this->assertSame('com.onrender.stockpro_cloud.twa', $assetLinks[0]['target']['package_name'] ?? null);
    }

    public function test_welcome_and_login_pages_expose_pwa_manifest_and_install_action(): void
    {
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('manifest.webmanifest', false);
        $home->assertSee('/pwa/icon-192.png', false);
        $home->assertSee('installStockProPwa()', false);
        $home->assertSee("Installer l'application", false);

        $login = $this->get('/login');
        $login->assertOk();
        $login->assertSee('manifest.webmanifest', false);
        $login->assertSee('navigator.serviceWorker.register', false);
    }
}
