<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\Salon;
use App\Models\Booking;
use App\Models\AvailabilitySlot;

class BookingController extends Controller
{
    public function availability(Request $request, $salonId)
    {
        $data = $request->validate([
            'date' => ['required','date']
        ]);
        $date = Carbon::parse($data['date'])->toDateString();

        $slots = AvailabilitySlot::where('salon_id', $salonId)
            ->whereDate('start_at', $date)
            ->orderBy('start_at')
            ->get()
            ->map(function ($slot) {
                $booked = Booking::where('salon_id', $slot->salon_id)
                    ->where('status', 'confirmed')
                    ->where(function($q) use ($slot) {
                        $q->whereBetween('start_at', [$slot->start_at, $slot->end_at])
                          ->orWhereBetween('end_at', [$slot->start_at, $slot->end_at])
                          ->orWhere(function($x) use ($slot) {
                              $x->where('start_at', '<=', $slot->start_at)
                                ->where('end_at', '>=', $slot->end_at);
                          });
                    })->count();
                $available = max(0, ($slot->capacity ?? 1) - $booked);
                return [
                    'id' => $slot->id,
                    'start_at' => $slot->start_at,
                    'end_at' => $slot->end_at,
                    'capacity' => $slot->capacity,
                    'available' => $available,
                ];
            });

        return response()->json(['slots' => $slots]);
    }

    public function createBooking(Request $request, $salonId)
    {
        $user = $request->user();
        $data = $request->validate([
            'start_at' => ['required','date'],
            'end_at' => ['required','date','after:start_at'],
        ]);

        $salon = Salon::findOrFail($salonId);

        // Ensure inside an availability slot and capacity not exceeded
        $slot = AvailabilitySlot::where('salon_id', $salon->id)
            ->where('start_at', '<=', $data['start_at'])
            ->where('end_at', '>=', $data['end_at'])
            ->first();
        if (!$slot) {
            return response()->json(['message' => 'No availability for this time'], 422);
        }

        $overlap = Booking::where('salon_id', $salon->id)
            ->whereIn('status', ['pending','confirmed'])
            ->where(function($q) use ($data) {
                $q->whereBetween('start_at', [$data['start_at'], $data['end_at']])
                  ->orWhereBetween('end_at', [$data['start_at'], $data['end_at']])
                  ->orWhere(function($x) use ($data) {
                      $x->where('start_at', '<=', $data['start_at'])
                        ->where('end_at', '>=', $data['end_at']);
                  });
            })->count();

        if ($overlap >= ($slot->capacity ?? 1)) {
            return response()->json(['message' => 'Slot is full'], 422);
        }

        $booking = Booking::create([
            'salon_id' => $salon->id,
            'user_id' => $user->id,
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'],
            'status' => 'pending',
        ]);

        return response()->json($booking, 201);
    }

    public function myBookings(Request $request)
    {
        $user = $request->user();
        $bookings = Booking::where('user_id', $user->id)
            ->orderByDesc('start_at')
            ->paginate(20);
        return response()->json($bookings);
    }

    public function cancel(Request $request, $id)
    {
        $user = $request->user();
        $booking = Booking::where('id', $id)
            ->where('user_id', $user->id)
            ->firstOrFail();
        if (!in_array($booking->status, ['pending','confirmed'])) {
            return response()->json(['message' => 'Cannot cancel'], 422);
        }
        $booking->status = 'cancelled';
        $booking->save();
        return response()->json($booking);
    }

    public function confirm(Request $request, $id)
    {
        $user = $request->user();
        $booking = Booking::findOrFail($id);
        // Only salon owner can confirm
        $owns = Salon::where('id', $booking->salon_id)->where('owner_id', $user->id)->exists();
        if (!$owns) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $booking->status = 'confirmed';
        $booking->save();
        return response()->json($booking);
    }
}
