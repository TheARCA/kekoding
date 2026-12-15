<?php

namespace App\Services;

use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Two\GithubProvider;

class GithubOAuthProvider extends GithubProvider
{
    // Socialite's default state keys are shared. Keep GitHub separate so opening
    // Google in another tab cannot replace GitHub's state or PKCE verifier.
    public function redirect()
    {
        $session = $this->request->session();
        $session->put('github.state', $state = $this->getState());
        $session->put('github.verifier', $this->getCodeVerifier());
        return new RedirectResponse($this->getAuthUrl($state));
    }

    protected function hasInvalidState()
    {
        $expected = $this->request->session()->pull('github.state');
        $actual = $this->request->input('state');
        return !is_string($expected) || $expected === '' || !is_string($actual) || !hash_equals($expected, $actual);
    }

    protected function getCodeChallenge()
    {
        return rtrim(strtr(base64_encode(hash('sha256', $this->request->session()->get('github.verifier'), true)), '+/', '-_'), '=');
    }

    protected function getTokenFields($code)
    {
        // Keep the standard confidential-client token exchange, replacing only
        // the session key used for the verifier.
        return array_merge(['grant_type' => 'authorization_code', 'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret, 'code' => $code, 'redirect_uri' => $this->redirectUrl,
            'code_verifier' => $this->request->session()->pull('github.verifier')], $this->parameters);
    }
}
