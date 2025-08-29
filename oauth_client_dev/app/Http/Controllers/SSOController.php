<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SSOController extends Controller
{
    private $oauthService;

    public function __construct(OAuthService $oauthService)
    {
        $this->oauthService = $oauthService;
    }

    public function redirect(Request $request)
    {
        $state = bin2hex(random_bytes(16));
        $request->session()->put('oauth_state', $state);

        $authUrl = $this->oauthService->getAuthorizationUrl($state);

        return redirect($authUrl);
    }

    public function callback(Request $request)
    {
        if ($request->has('error')) {
            return redirect('/login')->withErrors(['error' => 'Authorization denied']);
        }

        $sessionState = $request->session()->pull('oauth_state');
        if (!$sessionState || $sessionState !== $request->state) {
            return redirect('/login')->withErrors(['error' => 'Invalid state']);
        }

        if (!$request->has('code')) {
            return redirect('/login')->withErrors(['error' => 'No authorization code']);
        }

        try {
            $tokenData = $this->oauthService->getAccessToken($request->code);
            $userInfo = $this->oauthService->getUserInfo($tokenData['access_token']);

            $user = User::where('sso_id', $userInfo['id'])
                ->orWhere('email', $userInfo['email'])
                ->first();

            if (!$user) {
                $user = User::create([
                    'name' => $userInfo['name'],
                    'email' => $userInfo['email'],
                    'sso_id' => $userInfo['id'],
                    'email_verified_at' => now(),
                ]);
            } else {
                if (!$user->sso_id) {
                    $user->sso_id = $userInfo['id'];
                    $user->save();
                }
            }

            Auth::login($user, true);

            return redirect()->intended('/dashboard');

        } catch (\Exception $e) {
            dd($e->getMessage());
            return redirect('/login')->withErrors(['error' => 'Authentication failed']);
        }
    }
}
