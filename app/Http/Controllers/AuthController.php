<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register', [
            'defaultFuelPrices' => Vehicle::DEFAULT_FUEL_PRICES,
        ]);
    }

    public function register(Request $request)
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'unique:users,email',
                'regex:/@(g\.)?bracu\.ac\.bd$/i',
            ],
            'student_id' => ['required', 'string', 'max:20', 'unique:users,student_id'],
            'phone' => ['required', 'string', 'max:20'],
            'gender' => ['required', 'in:male,female,other'],
            'home_area' => ['required', 'string', 'max:100'],
            'role' => ['required', 'in:rider,driver'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($request->input('role') === 'driver') {
            $rules = array_merge($rules, [
                'license_number' => ['required', 'string', 'max:50'],
                'vehicle_type' => ['required', 'string', 'max:50'],
                'model_name' => ['nullable', 'string', 'max:80'],
                'plate_number' => ['required', 'string', 'max:40', 'unique:vehicles,plate_number'],
                'seat_capacity' => ['required', 'integer', 'min:1', 'max:12'],
                'color' => ['required', 'string', 'max:40'],
                'fuel_type' => ['required', 'in:octane,petrol,diesel,cng,hybrid'],
                'fuel_efficiency_km_per_unit' => ['required', 'numeric', 'min:2', 'max:80'],
            ]);
        }

        $validated = $request->validate($rules, [
            'email.regex' => 'Please use a valid BRAC University email (@g.bracu.ac.bd or @bracu.ac.bd).',
        ]);

        $token = Str::random(48);

        $user = DB::transaction(function () use ($validated, $token) {
            $isDriver = $validated['role'] === 'driver';

            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower($validated['email']),
                'student_id' => $validated['student_id'],
                'phone' => $validated['phone'],
                'gender' => $validated['gender'],
                'home_area' => $validated['home_area'],
                'role' => $validated['role'],
                'license_number' => $isDriver ? $validated['license_number'] : null,
                'driver_status' => $isDriver ? 'pending' : 'not_applicable',
                'verification_token' => $token,
                'password' => $validated['password'], // automatically hashed via model cast
            ]);

            if ($isDriver) {
                $fuelType = $validated['fuel_type'];
                Vehicle::create([
                    'user_id' => $user->id,
                    'type' => $validated['vehicle_type'],
                    'model_name' => $validated['model_name'] ?? null,
                    'plate_number' => strtoupper($validated['plate_number']),
                    'seat_capacity' => $validated['seat_capacity'],
                    'color' => $validated['color'],
                    'fuel_type' => $fuelType,
                    'fuel_efficiency_km_per_unit' => $validated['fuel_efficiency_km_per_unit'],
                    'fuel_price_per_unit' => Vehicle::DEFAULT_FUEL_PRICES[$fuelType] ?? 135.00,
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')
            ->with('success', 'Account created! Please verify your BRAC University email to activate full access.');
    }

    public function showVerificationNotice(Request $request)
    {
        if ($request->user()->isEmailVerified()) {
            return $this->redirectByRole($request->user());
        }

        return view('auth.verify-email', ['user' => $request->user()]);
    }

    public function verifyEmail(Request $request, string $token)
    {
        $user = User::where('verification_token', $token)->firstOrFail();
        $user->update([
            'email_verified_at' => now(),
            'verification_token' => null,
        ]);

        Auth::login($user);
        return $this->redirectByRole($user)->with('success', 'University email verified! Welcome to Bracu Ride Share.');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            // Enforce Module 3 Feature 5 account moderation status
            if ($user->account_status === 'suspended' && $user->suspended_until && $user->suspended_until->isPast()) {
                $user->update(['account_status' => 'active', 'suspended_until' => null]);
            }

            if ($user->isRemoved()) {
                $reason = $user->status_reason ?: 'Policy violation.';
                Auth::logout();
                $request->session()->invalidate();
                return back()->withErrors(['email' => "This account has been removed by an administrator. Reason: {$reason}"])->onlyInput('email');
            }

            if ($user->isCurrentlySuspended()) {
                $untilText = $user->suspended_until ? ' until ' . $user->suspended_until->format('d M Y, h:i A') : '';
                $reason = $user->status_reason ?: 'Under administrative suspension.';
                Auth::logout();
                $request->session()->invalidate();
                return back()->withErrors(['email' => "This account is suspended{$untilText}. Reason: {$reason}"])->onlyInput('email');
            }

            if (!$user->isEmailVerified()) {
                return redirect()->route('verification.notice');
            }

            return $this->redirectByRole($user);
        }

        return back()->withErrors([
            'email' => 'Invalid email or password.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out securely.');
    }

    protected function redirectByRole(User $user)
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'driver' => redirect()->route('driver.dashboard'),
            default => redirect()->route('rider.dashboard'),
        };
    }
}
