<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserController extends Controller
{
    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function showMe(Request $request)
    {
        return response()->json($request->user());
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['nullable','string','max:255'],
            'client_type' => ['nullable','in:standard,star,femme'],
            'avatar' => ['nullable','string','max:255'],
        ]);
        $user->fill($data);
        $user->save();
        return response()->json($user);
    }
}
