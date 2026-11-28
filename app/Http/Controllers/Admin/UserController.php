<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Usuarios del panel (administradores y empleados). Solo admin. */
class UserController extends Controller
{
    public function index()
    {
        return User::whereIn('role', ['admin', 'empleado'])->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        return response()->json(User::create($data), 201);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);
        $data = $this->validated($request, $user);
        if (empty($data['password'])) unset($data['password']);
        if ($user->id === $request->user()->id && ($data['role'] !== 'admin' || ! $data['is_active'])) {
            throw ValidationException::withMessages(['role' => 'No puedes quitarte el rol de administrador ni desactivarte.']);
        }
        $user->update($data);
        if (! $user->is_active) $user->tokens()->delete();
        return $user;
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['user' => 'No puedes eliminar tu propio usuario.']);
        }
        $user->tokens()->delete();
        $user->delete();
        return response()->noContent();
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:150',
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user?->id)],
            'phone' => 'nullable|string|max:30',
            'role' => 'required|in:admin,empleado',
            'is_active' => 'boolean',
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
        ], [], ['name' => 'nombre', 'email' => 'correo', 'password' => 'contraseña', 'role' => 'rol']);
    }
}
