<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SalonFollow;
use App\Models\Salon;
use App\Models\User;

class FollowController extends Controller
{
    public function follow(Request $request, $id)
    {
        $user = $request->user();
        $salon = Salon::findOrFail($id);
        SalonFollow::firstOrCreate([
            'user_id' => $user->id,
            'salon_id' => $salon->id,
        ]);
        return response()->json(['following' => true]);
    }

    public function unfollow(Request $request, $id)
    {
        $user = $request->user();
        SalonFollow::where('user_id', $user->id)->where('salon_id', $id)->delete();
        return response()->json(['following' => false]);
    }

    public function myFollows(Request $request)
    {
        $user = $request->user();
        $salons = Salon::whereIn('id', function($q) use ($user) {
            $q->select('salon_id')->from('salon_follows')->where('user_id', $user->id);
        })->paginate(20);
        return response()->json($salons);
    }

    public function salonFollowers($id)
    {
        $salon = Salon::findOrFail($id);
        $followers = User::whereIn('id', function($q) use ($salon) {
            $q->select('user_id')->from('salon_follows')->where('salon_id', $salon->id);
        })->paginate(20);
        return response()->json($followers);
    }
}
