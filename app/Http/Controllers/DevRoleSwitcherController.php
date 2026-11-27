<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DevRoleSwitcherController extends Controller
{
    /**
     * Ensure this controller is only accessible in development or testing environments.
     */
    private function assertDevEnvironment(): void
    {
        if (! app()->environment('local', 'testing') && ! config('app.debug')) {
            abort(404, 'Dev role switcher is only accessible in local/testing environment.');
        }
    }

    /**
     * Switch session to a specific user.
     */
    public function switchUser(Request $request, User $user): RedirectResponse
    {
        $this->assertDevEnvironment();

        if (Auth::check() && ! $request->session()->has('dev_original_admin_id')) {
            $currentUser = Auth::user();
            if ($currentUser->hasRole('Administrator') || $currentUser->hasRole('SRV Engineer') || $currentUser->hasRole('Supervisor')) {
                $request->session()->put('dev_original_admin_id', $currentUser->id);
            }
        }

        Auth::login($user);

        $roleNames = $user->getRoleNames()->join(', ') ?: 'User';

        $redirect = $request->input('redirect_to');
        if (! $redirect) {
            $prev = url()->previous();
            $isHome = $prev === url('/') || $prev === url('') || $prev === 'http://localhost';
            if ($prev && ! $isHome && ! str_contains($prev, '/login') && ! str_contains($prev, '/dev/')) {
                $redirect = $prev;
            } else {
                $redirect = route('dashboard');
            }
        }

        return redirect()->to($redirect)->with('status', "Sesi pengujian dialihkan ke: {$user->name} ({$roleNames})");
    }

    /**
     * Switch session by role name or alias.
     */
    public function switchRole(Request $request, string $role): RedirectResponse
    {
        $this->assertDevEnvironment();

        $user = match (strtolower(trim($role))) {
            'admin', 'administrator', 'supervisor', 'srv-engineer' => User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Administrator', 'SRV Engineer', 'Supervisor']))->first(),
            'operator', 'operator-a' => User::where('email', 'operator.a@srv-ops.test')->first()
                ?? User::whereHas('roles', fn ($q) => $q->where('name', 'Operator CCTV'))->first(),
            'operator-b' => User::where('email', 'operator.b@srv-ops.test')->first(),
            'operator-c' => User::where('email', 'operator.c@srv-ops.test')->first(),
            'operator-d' => User::where('email', 'operator.d@srv-ops.test')->first(),
            'technician', 'technician-a', 'teknisi', 'teknisi-a' => User::where('email', 'technician.a@srv-ops.test')->first()
                ?? User::whereHas('roles', fn ($q) => $q->where('name', 'Technician'))->first(),
            'technician-b', 'teknisi-b' => User::where('email', 'technician.b@srv-ops.test')->first(),
            default => User::whereHas('roles', fn ($q) => $q->where('name', $role))->first(),
        };

        if (! $user) {
            return back()->with('error', "User untuk role '{$role}' tidak ditemukan.");
        }

        return $this->switchUser($request, $user);
    }

    /**
     * Restore session to the original administrator user.
     */
    public function restoreOriginal(Request $request): RedirectResponse
    {
        $this->assertDevEnvironment();

        $originalId = $request->session()->pull('dev_original_admin_id');

        if ($originalId && ($originalUser = User::find($originalId))) {
            Auth::login($originalUser);

            return back()->with('status', "Sesi dikembalikan ke akun awal: {$originalUser->name}");
        }

        // Fallback to finding an administrator
        $admin = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Administrator', 'SRV Engineer']))->first();
        if ($admin) {
            Auth::login($admin);

            return back()->with('status', "Sesi dialihkan kembali ke Administrator: {$admin->name}");
        }

        return back();
    }
}
