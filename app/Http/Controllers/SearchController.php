<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Salon;

class SearchController extends Controller
{
    public function salons(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable','string','max:255'],
            'city' => ['nullable','string','max:100'],
            'district' => ['nullable','string','max:100'],
            'specialty' => ['nullable','string','max:100'],
        ]);

        $q = Salon::query();

        if (!empty($data['q'])) {
            $term = '%'.$data['q'].'%';
            $q->where(function($sub) use ($term) {
                $sub->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }
        if (!empty($data['city'])) {
            $q->where('city', $data['city']);
        }
        if (!empty($data['district'])) {
            $q->where('district', $data['district']);
        }
        if (!empty($data['specialty'])) {
            $q->whereJsonContains('specialties', $data['specialty']);
        }

        return $q->orderByDesc('id')->paginate(20);
    }
}
