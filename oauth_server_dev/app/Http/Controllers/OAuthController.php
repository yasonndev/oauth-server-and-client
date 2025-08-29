<?php

namespace App\Http\Controllers;

use App\Helpers\Logger;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\Client;

class OAuthController extends Controller
{
    public function authorize(Request $request)
    {
        $request->validate([
            'client_id' => 'required',
            'redirect_uri' => 'required|url',
            'response_type' => 'required|in:code',
        ]);

        if (!Auth::check()) {
            $request->session()->put('oauth_request', $request->all());
            return redirect()->route('login');
        }

        $client = Client::find($request->client_id);
        if (!$client) {
            return response()->json(['error' => 'invalid_client'], 400);
        }

        $request->session()->put('oauth_request', $request->all());

        return view('oauth.authorize', [
            'client' => $client,
            'scopes' => $request->scope ?? '',
            'user' => Auth::user(),
        ]);
    }

    public function approve(Request $request)
    {
        $oauthRequest = $request->session()->get('oauth_request');

        if (!$oauthRequest || !Auth::check()) {
            return redirect()->route('login');
        }

        $authCode = 'auth_' . bin2hex(random_bytes(32));

        cache()->put('auth_code_' . $authCode, [
            'user_id' => Auth::id(),
            'client_id' => $oauthRequest['client_id'],
            'redirect_uri' => $oauthRequest['redirect_uri'],
        ], now()->addMinutes(10));

        $request->session()->forget('oauth_request');

        $query = http_build_query([
            'code' => $authCode,
            'state' => $oauthRequest['state'] ?? null,
        ]);

        return redirect($oauthRequest['redirect_uri'] . '?' . $query);
    }

    public function token(Request $request)
    {
        $request->validate([
            'grant_type' => 'required|in:authorization_code',
            'code' => 'required',
            'client_id' => 'required',
            'client_secret' => 'required',
            'redirect_uri' => 'required|url',
        ]);

        $client = Client::find($request->client_id);

        if (!$client || !password_verify($request->client_secret, $client->secret)) {
            return response()->json(['error' => 'invalid_client'], 401);
        }

        $codeData = cache()->get('auth_code_' . $request->code);
        if (!$codeData) {
            return response()->json(['error' => 'invalid_grant'], 400);
        }

        if ($codeData['redirect_uri'] !== $request->redirect_uri) {
            return response()->json(['error' => 'invalid_grant'], 400);
        }

        cache()->forget('auth_code_' . $request->code);

        $user = \App\Models\User::find($codeData['user_id']);
        $tokenResult = $user->createToken('OAuth Access Token');
        $token = $tokenResult->token;
        $token->save();

        return response()->json([
            'access_token' => $tokenResult->accessToken,
            'token_type' => 'Bearer',
            'expires_in' => 86400,
        ]);
    }

    public function userinfo(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => !is_null($user->email_verified_at),
        ]);
    }
}
