<?php

require dirname(__DIR__).'/vendor/autoload.php';
foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'array', 'MAIL_MAILER' => 'array', 'LOG_CHANNEL' => 'testing'] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach (['login', 'register'] as $page) {
    $request = Illuminate\Http\Request::create('/'.$page);
    $route = $app['router']->getRoutes()->match($request);
    $request->setRouteResolver(fn () => $route);
    $request->setLaravelSession($app['session']->driver());
    $app->instance('request', $request);
    Illuminate\Support\Facades\URL::setRequest($request);
    $errors = $page === 'login'
        ? ['login' => 'These sign-in details do not match an active account. Please check your username or email address.', 'password' => 'The password field is required.']
        : ['given_name' => 'The first name field is required.', 'email' => 'Enter a valid email address.',
            'password' => 'Use at least 10 characters.', 'title' => 'The selected title is invalid.',
            'occupation' => 'The selected current status is invalid.', 'motivation' => 'Use no more than 1,000 characters.',
            'consent' => 'Please confirm your consent before submitting your application.'];
    $app['view']->share('errors', (new Illuminate\Support\ViewErrorBag)->put('default', new Illuminate\Support\MessageBag($errors)));
    $html = view('auth.'.$page)->render();
    $html = preg_replace('~https?://localhost(?::\d+)?/assets/~', '/assets/', $html);
    file_put_contents(__DIR__.'/auth-layout-'.$page.'-error-qa.html', $html);
}
echo "Rendered isolated authentication error fixtures.\n";
