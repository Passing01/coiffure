<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Salon;
use App\Models\SalonManager;

class SalonStatsController extends Controller
{
    private function canManage($userId, $salonId): bool
    {
        return Salon::where('id', $salonId)->where('owner_id', $userId)->exists()
            || SalonManager::where('salon_id', $salonId)->where('user_id', $userId)->exists();
    }

    // Public stats (safe aggregates)
    public function public($salonId)
    {
        $followers = DB::table('salon_follows')->where('salon_id', $salonId)->count();
        $uniqueClients = DB::table('bookings')->where('salon_id', $salonId)->distinct('user_id')->count('user_id');
        $upcoming = DB::table('bookings')->where('salon_id', $salonId)
            ->where('start_at', '>=', now())
            ->whereIn('status', ['pending','confirmed'])
            ->count();

        return response()->json([
            'followers' => $followers,
            'unique_clients' => $uniqueClients,
            'upcoming_bookings' => $upcoming,
        ]);
    }

    // Detailed stats (owner/managers only)
    public function private(Request $request, $salonId)
    {
        $user = $request->user();
        if (!$this->canManage($user->id, $salonId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $followers = DB::table('salon_follows')->where('salon_id', $salonId)->count();
        $uniqueClients = DB::table('bookings')->where('salon_id', $salonId)->distinct('user_id')->count('user_id');
        $upcoming = DB::table('bookings')->where('salon_id', $salonId)
            ->where('start_at', '>=', now())
            ->whereIn('status', ['pending','confirmed'])
            ->count();
        $today = DB::table('bookings')->where('salon_id', $salonId)
            ->whereDate('start_at', now()->toDateString())
            ->count();

        return response()->json([
            'followers' => $followers,
            'unique_clients' => $uniqueClients,
            'upcoming_bookings' => $upcoming,
            'today_bookings' => $today,
        ]);
    }
}
