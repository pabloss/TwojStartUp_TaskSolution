<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Requests\StoreUserRequest;
use Illuminate\Support\Facades\DB;

class UserController extends Controller {

    public function index() {
        return User::with('emails')->paginate(10);
    }

    public function store(StoreUserRequest $request) {
        return DB::transaction(static function () use ($request) {
            $user = User::create($request->only(['first_name', 'last_name', 'address']));

            $emails = collect($request->emails)->map(fn($email) => ['email' => $email]);
            $user->emails()->createMany($emails);

            return response()->json($user->load('emails'), 201);
        });
    }

    public function show(User $user) {
        return $user->load('emails');
    }

    public function update(StoreUserRequest $request, User $user) {
        return DB::transaction(static function () use ($request, $user) {
            $user->update($request->only(['first_name', 'last_name', 'address']));

            // Prosta synchronizacja: usuń stare, dodaj nowe
            $user->emails()->delete();
            $emails = collect($request->emails)->map(fn($email) => ['email' => $email]);
            $user->emails()->createMany($emails);

            return $user->load('emails');
        });
    }

    public function destroy(User $user) {
        $user->delete();
        return response()->noContent();
    }
}
