<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Langganan push notification per perangkat (opt-in dari tombol "Aktifkan notifikasi"). */
class PushController extends Controller
{
    public function simpan(Request $request): JsonResponse
    {
        $d = $request->validate([
            'endpoint' => ['required', 'url', 'max:1024'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'in:aesgcm,aes128gcm'],
        ]);
        $request->user()->updatePushSubscription($d['endpoint'], $d['keys']['p256dh'], $d['keys']['auth'], $d['contentEncoding'] ?? 'aes128gcm');

        return response()->json(['ok' => true]);
    }

    public function hapus(Request $request): JsonResponse
    {
        $d = $request->validate(['endpoint' => ['required', 'string', 'max:1024']]);
        $request->user()->deletePushSubscription($d['endpoint']);

        return response()->json(['ok' => true]);
    }
}
