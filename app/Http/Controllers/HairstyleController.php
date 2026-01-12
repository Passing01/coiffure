<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Hairstyle;
use App\Models\Salon;
use App\Models\SalonManager;
use Illuminate\Support\Facades\Storage;

class HairstyleController extends Controller
{
    private function canManage($userId, $salonId): bool
    {
        return Salon::where('id', $salonId)->where('owner_id', $userId)->exists()
            || SalonManager::where('salon_id', $salonId)->where('user_id', $userId)->exists();
    }

    // Public: list hairstyles of a salon
    public function index($salonId)
    {
        return Hairstyle::where('salon_id', $salonId)
            ->where('is_active', true)
            ->orderBy('name')
            ->paginate(20);
    }

    // Owner/Managers: create
    public function store(Request $request, $salonId)
    {
        $user = $request->user();
        if (!$this->canManage($user->id, $salonId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'description' => ['nullable','string'],
            'photos' => ['nullable','array'],
            'price' => ['nullable','integer','min:0'],
            'duration_minutes' => ['nullable','integer','min:0','max:1440'],
            'is_active' => ['nullable','boolean'],
        ]);
        $data['salon_id'] = (int) $salonId;
        $hairstyle = Hairstyle::create($data);
        return response()->json($hairstyle, 201);
    }

    // Owner/Managers: update
    public function update(Request $request, $salonId, $id)
    {
        $user = $request->user();
        if (!$this->canManage($user->id, $salonId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $hs = Hairstyle::where('id', $id)->where('salon_id', $salonId)->firstOrFail();
        $data = $request->validate([
            'name' => ['sometimes','string','max:255'],
            'description' => ['sometimes','nullable','string'],
            'photos' => ['sometimes','nullable','array'],
            'price' => ['sometimes','nullable','integer','min:0'],
            'duration_minutes' => ['sometimes','nullable','integer','min:0','max:1440'],
            'is_active' => ['sometimes','boolean'],
        ]);
        $hs->fill($data);
        $hs->save();
        return response()->json($hs);
    }

    // Owner/Managers: delete
    public function destroy(Request $request, $salonId, $id)
    {
        $user = $request->user();
        if (!$this->canManage($user->id, $salonId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $hs = Hairstyle::where('id', $id)->where('salon_id', $salonId)->firstOrFail();
        $hs->delete();
        return response()->json(['deleted' => true]);
    }

    public function uploadPhoto(Request $request, $salonId, $id)
    {
        $user = $request->user();
        $can = \App\Models\Salon::where('id',$salonId)->where('owner_id',$user->id)->exists()
            || \App\Models\SalonManager::where('salon_id',$salonId)->where('user_id',$user->id)->exists();
        if (!$can) return response()->json(['message'=>'Forbidden'],403);
        $hs = \App\Models\Hairstyle::where('id',$id)->where('salon_id',$salonId)->firstOrFail();
        $request->validate([
            'file' => ['required','file','mimes:jpg,jpeg,png,webp','max:5120']
        ]);
        $path = $request->file('file')->store("salons/{$salonId}/hairstyles/{$id}/photos", 'public');
        $url = Storage::disk('public')->url($path);
        $photos = (array) ($hs->photos ?? []);
        $photos[] = $url;
        $hs->photos = $photos;
        $hs->save();
        return response()->json(['url'=>$url,'photos'=>$photos]);
    }

    public function uploadVideo(Request $request, $salonId, $id)
    {
        $user = $request->user();
        $can = \App\Models\Salon::where('id',$salonId)->where('owner_id',$user->id)->exists()
            || \App\Models\SalonManager::where('salon_id',$salonId)->where('user_id',$user->id)->exists();
        if (!$can) return response()->json(['message'=>'Forbidden'],403);
        // Si tu veux aussi des vidéos pour les coiffures, ajoute une colonne 'videos' dans la table hairstyles
        // et étends le modèle/casts. Sinon, garde uniquement les photos pour l’instant.
        return response()->json(['message'=>'Video upload for hairstyles not enabled yet'], 501);
    }
}
