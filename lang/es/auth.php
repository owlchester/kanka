<?php

return [
    'banned'    => [
        'permanent' => 'Has sido baneado permanentemente.',
        'temporary' => '{1} Has sido baneado por :days dia.|[2,*] Has sido baneado por :days dias.',
    ],
    'confirm'   => [
        'confirm'   => 'Confirmar',
        'error'     => 'Contraseña no válida, inténtalo de nuevo.',
        'helper'    => 'Por favor confirma tu contraseña antes de continuar.',
        'title'     => 'Confirmación de contraseña.',
    ],
    'continue'  => [
        'facebook'  => 'Continuar con Facebook',
        'google'    => 'Continuar con Google',
        'x'         => 'Continuar con X',
    ],
    'failed'    => 'Los datos introducidos no coinciden con ningún usuario registrado.',
    'helpers'   => [
        'password'  => 'Mostrar/ocultar contraseña',
    ],
    'login'     => [
        'fields'                => [
            '2fa'       => 'Contraseña de un solo uso',
            'email'     => 'Email',
            'password'  => 'Contraseña',
        ],
        'no-account'            => '¿No tienes una cuenta?',
        'or'                    => 'o bien',
        'password_forgotten'    => '¿Olvidaste tu contraseña?',
        'sign-up'               => 'Registrarse',
        'submit'                => 'Acceder',
        'title'                 => 'Acceder',
    ],
    'oauth'     => [
        'authorize'                     => 'Autorizar',
        'deny'                          => 'Denegar',
        'full_access'                   => 'Esta aplicación tendrá acceso completo a tu cuenta y tus campañas.',
        'heading'                       => 'Solicitud de autorización',
        'mcp_subscription_description'  => 'Tu cuenta actualmente no tiene acceso a Kanka MCP. Mejora tu suscripción para conectar asistentes de IA como Claude o ChatGPT.',
        'mcp_subscription_required'     => 'Kanka MCP requiere una suscripción Wyvern o Elemental.',
        'redirect_uris'                 => 'URI de redirección',
        'request'                       => 'La aplicación :client está solicitando permiso para acceder a tu cuenta de Kanka.',
        'scopes_intro'                  => 'Esta aplicación podrá:',
        'title'                         => 'Autorización OAuth de Kanka',
        'unsure'                        => 'Si no estás seguro de por qué ves esto, contáctanos en :email o escríbenos directamente en :discord.',
        'upgrade'                       => 'Mejorar suscripción',
    ],
    'register'  => [
        'already'   => '¿Ya tienes una cuenta? :login',
        'errors'    => [
            'general_error' => 'Ha ocurrido un error mientras se registraba la cuenta. Inténtalo de nuevo.',
            'unavailable'   => 'Ya existe una cuenta para :email registrada con otro método de inicio de sesión.',
        ],
        'fields'    => [
            'email'     => 'Correo electrónico',
            'name'      => 'Usuario',
            'password'  => 'Contraseña',
        ],
        'log-in'    => 'Iniciar sesión',
        'submit'    => 'Registrarse',
        'title'     => 'Registrarse',
        'tos'       => 'Al registrar una cuenta, usted acepta nuestros :terms y :privacy.',
    ],
    'reset'     => [
        'fields'    => [
            'email'                 => 'Dirección de correo electronico',
            'password'              => 'Contraseña',
            'password_confirmation' => 'Confirma la contraseña',
        ],
        'send'      => 'Enviar enlace para restablecer la contraseña',
        'submit'    => 'Restablecer contraseña',
        'title'     => 'Restablecer contraseña',
    ],
    'tfa'       => [
        'helper'    => 'La autenticación de dos factores está activada. Introduzca la contraseña de un solo uso (OTP) proporcionada por su aplicación de autenticación.',
        'title'     => 'Autenticación de dos factores',
    ],
    'throttle'  => 'Demasiados intentos de acceso. Por favor inténtelo en :seconds segundos.',
    'x-twitter' => 'X antes conocido como Twitter',
];
