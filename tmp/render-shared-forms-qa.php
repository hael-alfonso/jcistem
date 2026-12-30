<?php
// Synthetic UI fixtures; the active database and user accounts are never used.
require __DIR__.'/../vendor/autoload.php';
foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'MAIL_MAILER' => 'array', 'BCRYPT_ROUNDS' => '4'] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
$admin = App\Models\User::factory()->create(['name' => 'Chapter Administrator', 'username' => 'chapter.admin', 'role' => 'admin', 'status' => 'active']);
$member = App\Models\User::factory()->create(['name' => 'Ana Cruz', 'username' => 'ana.cruz', 'role' => 'member', 'status' => 'active']);
Illuminate\Support\Facades\Auth::login($admin);
function renderFixture($path, $view, $data, $errors = []) {
    global $app, $admin;
    $request = Illuminate\Http\Request::create($path);
    $route = $app['router']->getRoutes()->match($request);
    $request->setRouteResolver(fn () => $route);
    $request->setUserResolver(fn () => $admin);
    $request->setLaravelSession($app['session']->driver());
    $app->instance('request', $request);
    Illuminate\Support\Facades\URL::setRequest($request);
    $app['view']->share('errors', (new Illuminate\Support\ViewErrorBag)->put('default', new Illuminate\Support\MessageBag($errors)));
    $html = view($view, $data)->render();
    $html = preg_replace('~https?://localhost(?::\d+)?/assets/~', '/assets/', $html);
    $html = str_replace('/assets/css/chapter-bundle.php', '/assets/css/chapter-bundle.css', $html);
    file_put_contents(__DIR__.'/shared-'.str_replace('.', '-', $view).'-qa.html', $html);
}
renderFixture('/account', 'chapter.account', ['member' => $admin], ['profile.phone' => 'The contact number must not exceed 40 characters.', 'email' => 'Enter a valid email address.']);
renderFixture('/members/'.$member->id.'/edit', 'chapter.member-form', ['member' => $member]);
renderFixture('/settings', 'chapter.settings', ['member' => $admin]);
renderFixture('/login', 'auth.login', [], ['login' => 'These sign-in details do not match an active account.']);
renderFixture('/register', 'auth.register', [], ['email' => 'This email address already has an application.', 'password' => 'Use at least 10 characters.']);
renderFixture('/contact', 'contact', ['categories' => App\Models\ContactInquiry::CATEGORIES], ['email' => 'Enter a valid email address.', 'message' => 'Please enter at least 30 characters.']);
echo "Rendered six shared form fixtures.\n";
