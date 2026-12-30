<?php

// Synthetic, in-memory fixtures for visual QA. Never touches the active database.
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
$member = App\Models\User::factory()->create(['name' => 'Ana Cruz', 'role' => 'member', 'status' => 'active']);
$project = App\Models\Project::create(['created_by' => $member->id, 'chair_id' => $member->id,
    'title' => 'Community volunteer program', 'area' => 'Community Impact', 'status' => 'Ongoing', 'plan_locked_at' => now()]);
foreach (['In Progress', 'Blocked', 'To Do', 'Completed'] as $index => $status) {
    App\Models\Task::create(['project_id' => $project->id, 'title' => ['Prepare volunteer roster', 'Confirm community venue', 'Coordinate learning materials and partner donations', 'Finalize chapter event schedule'][$index],
        'description' => 'Coordinate with project volunteers and submit the updated plan to the Project Chair.',
        'assignees' => [$member->id], 'status' => $status, 'priority' => ['High', 'Urgent', 'Medium', 'Low'][$index],
        'deadline' => today()->addDays($index - 1)]);
}
Illuminate\Support\Facades\Auth::login($admin);
$request = Illuminate\Http\Request::create('/tasks?mine=0');
$app->instance('request', $request);
Illuminate\Support\Facades\URL::setRequest($request);
$request->setUserResolver(fn () => $admin);
$request->setLaravelSession($app['session']->driver());
$app['view']->share('errors', new Illuminate\Support\ViewErrorBag);
$response = $app->make(App\Http\Controllers\ChapterController::class)->tasks($request);
$html = $response->render();
$html = preg_replace('~https?://localhost(?::\d+)?/assets/~', '/assets/', $html);
$html = str_replace('/assets/css/chapter-bundle.php', '/assets/css/chapter-bundle.css', $html);
file_put_contents(__DIR__.'/task-ui-qa.html', $html);
echo "Rendered synthetic Task Monitoring page.\n";
