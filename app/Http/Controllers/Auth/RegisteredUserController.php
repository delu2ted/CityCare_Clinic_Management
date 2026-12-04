<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Patient;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;


class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
        $user = DB::transaction(function () use ($request) {
    $user = new User([
        'name'     => $request->name,
        'email'    => $request->email,
        'password' => $request->password,
    ]);
    $user->role = 'patient';
    $user->save();

    Patient::create(['user_id' => $user->id, 'phone' => $request->phone]);

    return $user;
    })];

event(new Registered($user));

Auth::login($user);

return redirect(route('dashboard', absolute: false));
    }