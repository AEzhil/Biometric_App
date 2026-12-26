<?php

namespace App\Http\Controllers\mobile_app;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmployeeAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate(['login' => 'required', 'password' => 'required']);

        $field = str_contains($request->login, '@') ? 'email' : 'mobile_no';
        $user = User::where($field, $request->login)->whereNotNull('emp_id')->first();

        if (!$user || !Hash::check($request->password, $user->password)
            || $user->status != 1 || Employee::find($user->emp_id)?->status != 1) {
            return response()->json(['message' => 'Wrong email/mobile or password.'], 401);
        }

        return response()->json([
            'token' => $user->createToken('mobile', ['employee'], now()->addHours(8))->plainTextToken,
            'employee' => ['id' => $user->emp_id, 'name' => $user->name],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        abort_unless($user->status == 1 && Employee::find($user->emp_id)?->status == 1, 401);

        return response()->json(['id' => $user->emp_id, 'name' => $user->name]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Signed out']);
    }
}