<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\KunciPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use Tests\TestCase;

/** PWA + push: langganan per perangkat, kanal push di Pemberitahuan, kunci VAPID otomatis. */
class PushNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_langganan_dan_kanal_push(): void
    {
        $u = User::factory()->create();
        $n = new Pemberitahuan('Judul uji', 'Pesan uji', 'https://contoh.test/x');
        $this->assertNotContains(WebPushChannel::class, $n->via($u));

        $data = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123', 'keys' => ['p256dh' => 'BPk3', 'auth' => 'xyz'], 'contentEncoding' => 'aes128gcm'];
        $this->postJson(route('push.simpan'), $data)->assertUnauthorized();
        $this->actingAs($u)->postJson(route('push.simpan'), $data)->assertOk();
        $this->assertSame(1, $u->pushSubscriptions()->count());
        $this->assertContains(WebPushChannel::class, $n->via($u->fresh()));

        $pesan = $n->toWebPush($u);
        $this->assertInstanceOf(WebPushMessage::class, $pesan);
        $this->assertSame('https://contoh.test/x', $pesan->toArray()['data']['url']);

        // Perangkat sama dipakai akun lain → langganan pindah pemilik.
        $lain = User::factory()->create();
        $this->actingAs($lain)->postJson(route('push.simpan'), $data)->assertOk();
        $this->assertSame(0, $u->pushSubscriptions()->count());

        $this->actingAs($lain)->deleteJson(route('push.hapus'), ['endpoint' => $data['endpoint']])->assertOk();
        $this->assertSame(0, $lain->pushSubscriptions()->count());
    }

    public function test_kunci_vapid_dibuat_sekali_dan_aset_pwa_ada(): void
    {
        $a = app(KunciPush::class)->publik();
        $this->assertNotEmpty($a);
        app()->forgetScopedInstances();
        $this->assertSame($a, app(KunciPush::class)->publik());
        app(KunciPush::class)->terapkan();
        $this->assertSame($a, config('webpush.vapid.public_key'));
        $this->assertStringStartsWith('mailto:', config('webpush.vapid.subject'));

        $this->actingAs(User::factory()->create())->get(route('profile.edit'))->assertOk()->assertSee('manifest.webmanifest', false)->assertSee('name="push-key"', false);
        foreach (['manifest.webmanifest', 'sw.js', 'offline.html', 'img/ikon-192.png', 'img/ikon-512.png', 'img/badge-96.png'] as $f) {
            $this->assertFileExists(public_path($f));
        }
    }
}
