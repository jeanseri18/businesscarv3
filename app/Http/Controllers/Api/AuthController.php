<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Mail\ResetPasswordMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'accept_terms' => ['required', 'boolean'],
            'role' => ['required', 'string'],
            'code_commercial' => ['nullable', 'string', 'max:100', 'unique:users,code_commercial'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        if ($data['role'] === 'commercial' && empty($data['code_commercial'])) {
            $data['code_commercial'] = $this->generateUniqueCommercialCode();
        }

        $user = User::create($data);
        return response()->json($user, 201);
    }

    private function generateUniqueCommercialCode(): string
    {
        do {
            $code = 'ABC-' . strtoupper(bin2hex(random_bytes(3))); // e.g. ABC-A1B2C3
        } while (User::where('code_commercial', $code)->exists());

        return $code;
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);
        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Identifiants invalides'], 422);
        }
        return response()->json($user);
    }

    public function logout()
    {
        return response()->json(['message' => 'Déconnecté']);
    }

    public function forgotPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $code = rand(100000, 999999);
        
        try {
            Mail::to($data['email'])->send(new ResetPasswordMail($code));
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de l\'envoi de l\'email.',
                'error' => $e->getMessage(),
                'reset_code' => $code // Fallback pour le développement local
            ], 500);
        }
        
        return response()->json([
            'message' => 'Un code de réinitialisation a été envoyé à votre adresse email.',
            'reset_code' => $code // Pour le test en local
        ]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::where('email', $data['email'])->first();
        $user->password = $data['password']; // Le model User doit avoir un mutateur ou on le hash ici
        $user->save();

        return response()->json(['message' => 'Votre mot de passe a été réinitialisé avec succès.']);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'unique:users,email,' . $request->user_id],
        ]);

        $user = User::find($data['user_id']);
        $user->update(array_filter($data));

        return response()->json([
            'message' => 'Profil mis à jour avec succès',
            'user' => $user
        ]);
    }

    public function updatePhoto(Request $request)
    {
        $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'photo' => ['required', 'image', 'max:2048'],
        ]);

        $user = User::find($request->user_id);
        
        if ($request->hasFile('photo')) {
            // Supprimer l'ancienne photo si elle existe
            if ($user->photo_path) {
                Storage::disk('public')->delete($user->photo_path);
            }
            
            $path = $request->file('photo')->store('profiles', 'public');
            $user->update(['photo_path' => $path]);
        }

        return response()->json([
            'message' => 'Photo de profil mise à jour',
            'user' => $user
        ]);
    }
}
