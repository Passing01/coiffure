<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\Otp;
use App\Models\User;
use App\Models\DeviceToken;

class OtpController extends Controller
{
    public function send(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required','string','max:32'],
            'fcm_token' => ['required','string','max:255'],
            'platform' => ['nullable','string','max:32'],
            'app_version' => ['nullable','string','max:32'],
        ]);

        // Normalize phone to improve matching (remove spaces, try without '+')
        $inputPhone = preg_replace('/\s+/', '', $data['phone']);
        $altPhone = ltrim($inputPhone, '+');
        $syntheticEmail = $inputPhone.'@phone.local';
        $user = User::where('phone', $inputPhone)
            ->orWhere('phone', $altPhone)
            ->orWhere('email', $syntheticEmail)
            ->first();
        if (!$user) {
            return response()->json(['message' => 'User not found. Please register first.'], 404);
        }

        $code = app()->environment() !== 'production' ? '123456' : (string) random_int(100000, 999999);
        Otp::create([
            'phone' => $user->phone,
            'code' => $code,
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        DeviceToken::updateOrCreate(
            ['token' => $data['fcm_token']],
            [
                'phone' => $user->phone,
                'platform' => $data['platform'] ?? null,
                'app_version' => $data['app_version'] ?? null,
                'user_id' => $user->id,
            ]
        );

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'code' => ['required','string','size:6'],
        ]);

        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated. Include access token from send OTP.'], 401);
        }

        $otp = Otp::where('phone', $user->phone)
            ->where('code', $data['code'])
            ->where('expires_at', '>', Carbon::now())
            ->latest('id')
            ->first();

        if (!$otp) {
            return response()->json(['message' => 'Invalid or expired code'], 422);
        }

        $otp->delete();

        return response()->json([
            'status' => 'verified',
            'user' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->currentAccessToken()->delete();
        }
        return response()->json(['status' => 'ok']);
    }
}
