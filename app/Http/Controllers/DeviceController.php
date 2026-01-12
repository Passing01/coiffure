<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DeviceToken;

class DeviceController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'phone' => ['nullable','string','max:32'],
            'fcm_token' => ['required','string','max:255'],
            'platform' => ['nullable','string','max:32'],
            'app_version' => ['nullable','string','max:32'],
        ]);

        $userId = optional($request->user())->id;

        $token = DeviceToken::updateOrCreate(
            ['token' => $data['fcm_token']],
            [
                'user_id' => $userId,
                'phone' => $data['phone'] ?? null,
                'platform' => $data['platform'] ?? null,
                'app_version' => $data['app_version'] ?? null,
            ]
        );

        return response()->json($token);
    }
}
