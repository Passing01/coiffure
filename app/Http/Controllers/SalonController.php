<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Salon;
use App\Models\SalonManager;
use Illuminate\Support\Facades\Storage;

class SalonController extends Controller
{
    public function index(Request $request)
    {
        $q = Salon::query();
        if ($request->filled('owner_id')) {
            $q->where('owner_id', $request->integer('owner_id'));
        }
        return $q->paginate(20);
    }

    public function show($id)
    {
        $salon = Salon::findOrFail($id);
        // Charger propriétaire et coiffures si relations existent
        if (method_exists($salon, 'owner')) {
            $salon->loadMissing('owner');
        }
        if (method_exists($salon, 'hairstyles')) {
            $salon->loadMissing(['hairstyles' => function ($q) {
                $q->where('is_active', true)->orderBy('name');
            }]);
        }
        return $salon;
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'logo' => ['nullable','string','max:255'],
            'city' => ['nullable','string','max:100'],
            'district' => ['nullable','string','max:100'],
            'lat' => ['nullable','numeric'],
            'lng' => ['nullable','numeric'],
            'address' => ['nullable','string','max:255'],
            'description' => ['nullable','string'],
            'specialties' => ['nullable','array'],
            'price_cards' => ['nullable','array'],
            'schedule' => ['nullable','array'],
            'photos' => ['nullable','array'],
            'videos' => ['nullable','array'],
        ]);
        $data['owner_id'] = $request->user()->id;
        $salon = Salon::create($data);
        return response()->json($salon, 201);
    }

    public function update(Request $request, $id)
    {
        $salon = Salon::where('id', $id)->where('owner_id', $request->user()->id)->firstOrFail();
        $data = $request->validate([
            'name' => ['sometimes','string','max:255'],
            'logo' => ['sometimes','nullable','string','max:255'],
            'city' => ['sometimes','nullable','string','max:100'],
            'district' => ['sometimes','nullable','string','max:100'],
            'lat' => ['sometimes','nullable','numeric'],
            'lng' => ['sometimes','nullable','numeric'],
            'address' => ['sometimes','nullable','string','max:255'],
            'description' => ['sometimes','nullable','string'],
            'specialties' => ['sometimes','nullable','array'],
            'price_cards' => ['sometimes','nullable','array'],
            'schedule' => ['sometimes','nullable','array'],
            'photos' => ['sometimes','nullable','array'],
            'videos' => ['sometimes','nullable','array'],
        ]);
        $salon->fill($data);
        $salon->save();
        return response()->json($salon);
    }

    // Mes salons (propriétaire + managers délégués)
    public function mine(Request $request)
    {
        $user = $request->user();
        $q = Salon::query();
        $q->where(function($x) use ($user) {
            $x->where('owner_id', $user->id)
            ->orWhereIn('id', function ($s) use ($user) {
                $s->select('salon_id')->from('salon_managers')->where('user_id', $user->id);
            });
        });
        return $q->orderBy('id','desc')->paginate(20);
    }

    // Upload photo salon
    public function uploadPhoto(Request $request, $id)
    {
        $user = $request->user();
        $salon = Salon::findOrFail($id);
        $can = $salon->owner_id === $user->id || SalonManager::where('salon_id', $salon->id)->where('user_id', $user->id)->exists();
        if (!$can) return response()->json(['message' => 'Forbidden'], 403);

        $request->validate([
            'file' => ['required','file','mimes:jpg,jpeg,png,webp','max:5120']
        ]);
        $path = $request->file('file')->store("salons/{$salon->id}/photos", 'public');
        $url = Storage::disk('public')->url($path);
        $photos = (array) ($salon->photos ?? []);
        $photos[] = $url;
        $salon->photos = $photos;
        $salon->save();
        return response()->json(['url' => $url, 'photos' => $photos]);
    }

    // Upload vidéo salon
    public function uploadVideo(Request $request, $id)
    {
        $user = $request->user();
        $salon = Salon::findOrFail($id);
        $can = $salon->owner_id === $user->id || SalonManager::where('salon_id', $salon->id)->where('user_id', $user->id)->exists();
        if (!$can) return response()->json(['message' => 'Forbidden'], 403);

        $request->validate([
            'file' => ['required','file','mimetypes:video/mp4,video/quicktime','max:51200'] // ~50MB
        ]);
        $path = $request->file('file')->store("salons/{$salon->id}/videos", 'public');
        $url = Storage::disk('public')->url($path);
        $videos = (array) ($salon->videos ?? []);
        $videos[] = $url;
        $salon->videos = $videos;
        $salon->save();
        return response()->json(['url' => $url, 'videos' => $videos]);
    }
}
