<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Sin administradores el sitio no se puede gestionar: no se elimina al último.
        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            throw ValidationException::withMessages([
                'password' => 'No puedes eliminar la única cuenta de administrador.',
            ])->errorBag('userDeletion');
        }
        // Las cotizaciones son el registro del taller, también las canceladas (borrado lógico): la base no deja borrar al dueño.
        if ($user->quotes()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'password' => 'No puedes eliminar tu cuenta mientras tengas cotizaciones. Contacta al taller para gestionarlo.',
            ])->errorBag('userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
