<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Salon;
use App\Models\SalonManager;
use App\Models\AvailabilitySlot;
use App\Models\Booking;

class SalonAdminController extends Controller
{
    private function canManage($userId, $salonId): bool
    {
        return Salon::where('id', $salonId)->where('owner_id', $userId)->exists()
            || SalonManager::where('salon_id', $salonId)->where('user_id', $userId)->exists();
    }

    public function addSlot(Request $request, $salonId)
    {
        $user = $request->user();
        if (!$this->canManage($user->id, $salonId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $data = $request->validate([
            'start_at' => ['required','date'],
            'end_at' => ['required','date','after:start_at'],
            'capacity' => ['nullable','integer','min:1','max:20'],
        ]);
        $data['salon_id'] = (int) $salonId;
        $slot = AvailabilitySlot::create([
            'salon_id' => $data['salon_id'],
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'],
            'capacity' => $data['capacity'] ?? 1,
        ]);
        return response()->json($slot, 201);
    }

    public function deleteSlot(Request $request, $salonId, $slotId)
    {
        $user = $request->user();
        if (!$this->canManage($user->id, $salonId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $slot = AvailabilitySlot::where('id', $slotId)->where('salon_id', $salonId)->firstOrFail();
        $slot->delete();
        return response()->json(['deleted' => true]);
    }

    public function updatePricing(Request $request, $salonId)
    {
        $user = $request->user();
        if (!$this->canManage($user->id, $salonId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $data = $request->validate([
            'price_cards' => ['required','array'],
        ]);
        $salon = Salon::findOrFail($salonId);
        $salon->price_cards = $data['price_cards'];
        $salon->save();
        return response()->json($salon);
    }

    public function salonBookings(Request $request, $salonId)
    {
        $user = $request->user();
        if (!$this->canManage($user->id, $salonId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $bookings = Booking::where('salon_id', $salonId)
            ->orderByDesc('start_at')
            ->paginate(20);
        return response()->json($bookings);
    }
}
