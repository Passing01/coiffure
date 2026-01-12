<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;

class RegisterController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'phone' => ['required','string','max:32'],
            'role' => ['required','in:client,coiffeur'],
            'client_type' => ['nullable','in:standard,star,femme'],
            'email' => ['nullable','email','max:255'],
            'password' => ['nullable','string','min:8'],
        ]);

        $email = $data['email'] ?? ($data['phone'].'@phone.local');
        $password = !empty($data['password']) ? $data['password'] : Str::random(16);

        // If a user already exists by phone or email, update it instead of failing
        $user = User::where('phone', $data['phone'])
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            $user->name = $data['name'];
            $user->phone = $data['phone'];
            $user->email = $email;
            $user->role = $data['role'];
            if (isset($data['client_type'])) {
                $user->client_type = $data['client_type'];
            }
            if (!empty($data['password'])) {
                $user->password = Hash::make($password);
            }
            $user->save();
        } else {
            $user = User::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $email,
                'role' => $data['role'],
                'client_type' => $data['client_type'] ?? null,
                'password' => Hash::make($password),
            ]);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ], 201);
    }
}
