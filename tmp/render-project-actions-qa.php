<?php

// Visual fixtures stay in an in-memory SQLite database.
require __DIR__.'/../vendor/autoload.php';
foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'MAIL_MAILER' => 'array', 'BCRYPT_ROUNDS' => '4'] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
$admin = App\Models\User::factory()->create(['name' => 'Chapter Administrator', 'role' => 'admin', 'status' => 'active']);
$member = App\Models\User::factory()->create(['name' => 'Michael Alfonso Castro', 'role' => 'member', 'status' => 'active']);
foreach (['Ongoing', 'Cancelled', 'Cancelled', 'Completed', 'Completed', 'Cancelled'] as $index => $status) {
    $project = App\Models\Project::create(['created_by' => $admin->id, 'chair_id' => $member->id,
        'title' => 'International Volunteer Year 2026 - CALABARZON Forum '.($index + 1),
        'reference' => 'JCI-2026-'.str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
        'area' => 'Community Impact', 'status' => $status, 'proposed_budget' => 10200,
        'starts_on' => today(), 'ends_on' => today(), 'completed_at' => $status === 'Completed' ? now() : null,
        'archived_at' => in_array($index, [2, 4, 5]) ? now() : null]);
    if ($status === 'Cancelled') {
        $project->reviews()->create(['user_id' => $admin->id, 'action' => 'cancel', 'from_status' => 'Ongoing',
            'to_status' => 'Cancelled', 'comments' => 'The venue is no longer available for the planned event.', 'snapshot' => []]);
    }
    if ($index === 5) $project->delete();
}
Illuminate\Support\Facades\Auth::login($admin);
$app['view']->share('errors', new Illuminate\Support\ViewErrorBag);
foreach (['active' => ['/projects', 'projects'], 'cancelled' => ['/projects/archived?archive=cancelled', 'archivedProjects'],
    'completed' => ['/projects/library', 'completedProjects'], 'removed' => ['/projects/removed', 'removedProjects']] as $name => [$url, $method]) {
    $request = Illuminate\Http\Request::create($url);
    $app->instance('request', $request);
    Illuminate\Support\Facades\URL::setRequest($request);
    $request->setUserResolver(fn () => $admin);
    $request->setLaravelSession($app['session']->driver());
    $html = $app->make(App\Http\Controllers\ChapterController::class)->{$method}($request)->render();
    $html = preg_replace('~https?://localhost(?::\d+)?/assets/~', '/assets/', $html);
    $html = str_replace('/assets/css/chapter-bundle.php', '/assets/css/chapter-bundle.css', $html);
    file_put_contents(__DIR__.'/project-actions-'.$name.'-qa.html', $html);
    echo "Rendered {$name} project actions.\n";
}
