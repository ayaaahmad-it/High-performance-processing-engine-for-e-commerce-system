<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
 use Laravel\Sanctum\PersonalAccessToken;



class UserController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'number' => 'required|string|unique:users|min:10|max:10',
            'password' => 'required|string|min:6|max:12'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first()
            ], 401);
        }
        $user = new User();
        $user->name = $request->name;
        $user->number = $request->number;
        $user->password = Hash::make($request->password);
        $user->save();
        $tokenResult = $user->createToken('personal access token');
        $token = $tokenResult->plainTextToken;
        return response()->json([
            'message' => "done",
            'token' => $token,
            'user' => $user
        ]);
    }

    //----------------------------------------------------------------------------------------------------------

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'number' => 'required',
            'password' => 'required|string|min:6'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first()
            ], 401);
        }
        $user = User::where('number', '=', $request->number)->first();
        if ($user) {
            if (Hash::check($request->password, $user->password)) {
                $tokenResult = $user->createToken('personal access token');
                $token = $tokenResult->plainTextToken;
                return response()->json([
                    'token' => $token,
                    'user' => $user
                ]);
            } else {
                return response()->json([
                    'message' => "check your password"
                ], 401);
            }
        } else {
            return response()->json([
                'message' => "your phone number is not found"
            ], 401);
        }
    }

    //----------------------------------------------------------------------------------------------------------
  
public function logout(Request $request)
{
    $accessToken = $request->bearerToken();

    if (!$accessToken) {
        return response()->json(['error' => 'No token provided'], 401);
    }

    $token = PersonalAccessToken::findToken($accessToken);

    if (!$token) {
        return response()->json(['error' => 'Invalid token'], 401);
    }

    $user = $token->tokenable;

    if ($user) {
        $token->delete(); // revoke token
        return response()->json(['message' => 'Logged out successfully']);
    }

    return response()->json(['error' => 'User not found'], 404);
}


public function getAllUsers(){
    $users=User::all();
    return $users;
}

public function getUserById($userId){
    $user=User::findOrFail($userId)->first();
    return $user;
}



}
