<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'banned'    => [
        'permanent' => 'You\'ve been permanently banned.',
        'temporary' => '{1} You\'ve been banned for :days day.|[2,*] You\'ve been banned for :days days.',
    ],
    'confirm'   => [
        'confirm'   => 'Confirm',
        'error'     => 'Invalid password, please try again.',
        'helper'    => 'Please confirm your password before being able to continue.',
        'title'     => 'Password confirmation',
    ],
    'continue'  => [
        'facebook'  => 'Continue with Facebook',
        'google'    => 'Continue with Google',
        'x'         => 'Continue with X',
    ],
    'failed'    => 'These credentials do not match our records.',
    'helpers'   => [
        'password'  => 'Show / Hide password',
    ],
    'login'     => [
        'fields'                => [
            '2fa'       => 'One time password',
            'email'     => 'Email',
            'password'  => 'Password',
        ],
        'no-account'            => 'Don\'t have an account?',
        'or'                    => 'OR',
        'password_forgotten'    => 'Forgot your password?',
        'sign-up'               => 'Sign up',
        'submit'                => 'Login',
        'title'                 => 'Login',
    ],
    'oauth'     => [
        'authorize'                     => 'Authorize',
        'deny'                          => 'Deny',
        'full_access'                   => 'This application will have full access to your account and campaigns.',
        'heading'                       => 'Authorization Request',
        'mcp_subscription_description'  => 'Your account does not currently have access to Kanka MCP. Upgrade your subscription to connect AI assistants like Claude or ChatGPT.',
        'mcp_subscription_required'     => 'Kanka MCP requires a Wyvern or Elemental subscription.',
        'redirect_uris'                 => 'Redirect URIs',
        'request'                       => 'The application :client is requesting permission to access your Kanka account.',
        'scopes_intro'                  => 'This application will be able to:',
        'title'                         => 'Kanka OAuth Authorization',
        'unsure'                        => 'If you are unsure why you are seeing this, contact us at :email or reach out directly on :discord.',
        'upgrade'                       => 'Upgrade subscription',
    ],
    'register'  => [
        'already'   => 'Already have an account? :login',
        'errors'    => [
            'general_error' => 'An error occurred while registering your account. Please try again.',
            'unavailable'   => 'An account for :email is already registered with another login method.',
        ],
        'fields'    => [
            'email'     => 'Email',
            'name'      => 'Username',
            'password'  => 'Password',
        ],
        'log-in'    => 'Log in',
        'submit'    => 'Register',
        'title'     => 'Register',
        'tos'       => 'By registering an account, you agree to our :terms and :privacy.',
    ],
    'reset'     => [
        'fields'    => [
            'email'                 => 'Email Address',
            'password'              => 'Password',
            'password_confirmation' => 'Confirm your password',
        ],
        'send'      => 'Send Password Reset Link',
        'submit'    => 'Reset password',
        'title'     => 'Reset password',
    ],
    'tfa'       => [
        'helper'    => 'Two-factor authentication is enabled. Please provide the One Time Password (OTP) provided by your authenticator app.',
        'title'     => 'Two-Factor Authentication',
    ],
    'throttle'  => 'Too many login attempts. Please try again in :seconds seconds.',
    'x-twitter' => 'X',
];
