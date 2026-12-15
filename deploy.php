<?php

namespace Deployer;

require 'recipe/laravel.php';
require 'contrib/rsync.php';

// Config

set('keep_releases', 5);
set('writable_mode', 'chmod');

set('rsync_src', __DIR__);

set('release_path', function () {
    return get('deploy_path').'/releases/'.get('release_name');
});
set('release_or_current_path', function () {
    return get('deploy_path').'/releases/'.get('release_name');
});
set('rsync', [
    'exclude' => [
        // Infra & secrets
        '.git',
        '.env',
        'auth.json',
        'node_modules',
        'tests',
        'storage',
        '.github',
        '.ddev',
        'deploy.php',

        // AI / editor tooling (niet nodig op prod)
        '.agents',
        '.ai',
        '.claude',
        '.idea',
        '.vscode',
        '.husky',
        'AGENTS.md',
        'CLAUDE.md',
        '.mcp.json',
        'boost.json',
        'opencode.json',

        // Dev-only configs
        'phpunit.xml',
        '.editorconfig',
        'README.md',
        'Makefile',
        'auth.json.example',
        'composer-auth.template.json',
        'components.json',
        'eslint.config.js',
        'tsconfig.json',
        'vite.config.ts',

        // OS / git metadata
        '.DS_Store',
        '.gitattributes',
        '.gitignore',
    ],
    'exclude-file' => false,
    'include' => [],
    'include-file' => false,
    'filter' => [],
    'filter-file' => false,
    'filter-perdir' => false,
    'flags' => 'rz',
    'options' => ['delete'],
    'timeout' => 300,
]);

add('shared_files', [
    '.env',
]);

add('shared_dirs', [
    'storage',
]);

add('writable_dirs', [
    'bootstrap/cache',
    'storage',
    'storage/app',
    'storage/framework',
    'storage/framework/cache',
    'storage/framework/sessions',
    'storage/framework/views',
    'storage/logs',
]);

// Hosts — configured via environment variables from CI/CD

host(getenv('DEPLOY_HOST'))
    ->set('remote_user', getenv('DEPLOY_USER'))
    ->set('deploy_path', getenv('DEPLOY_PATH'));

// Tasks

task('artisan:migrate', function (): void {
    info('[migrate] Running migrations...');
    $output = run('cd {{release_or_current_path}} && {{bin/php}} artisan migrate --force 2>&1');
    info("[migrate] Output: {$output}");
});

task('artisan:queue:restart', function (): void {
    info('[queue] Restarting workers...');
    $output = run('cd {{release_or_current_path}} && {{bin/php}} artisan queue:restart 2>&1 || true');
    info("[queue] Output: {$output}");
});

task('deploy:scheduler', function (): void {
    info('[scheduler] Checking crontab...');
    $deployPath = get('deploy_path');
    $currentCrontab = run('crontab -l 2>/dev/null || true');

    if (! str_contains($currentCrontab, 'schedule:run')) {
        info('[scheduler] Adding scheduler cron entry');
        run("(crontab -l 2>/dev/null; echo '* * * * * cd {$deployPath}/current && php artisan schedule:run >> /dev/null 2>&1') | crontab -");
    } else {
        info('[scheduler] Cron entry already exists');
    }

    $crontab = run('crontab -l 2>/dev/null || true');
    info("[scheduler] Current crontab:\n{$crontab}");
});

task('deploy:public_html', function (): void {
    $publicHtml = '{{deploy_path}}/public_html';

    info("[public_html] Checking {$publicHtml}...");

    if (test("[ -d {$publicHtml} ] && [ ! -L {$publicHtml} ]")) {
        info('[public_html] Moving existing directory to public_html_old');
        run("mv {$publicHtml} {$publicHtml}_old");
    }

    run("ln -nfs current/public {$publicHtml}");

    $after = run('ls -la {{deploy_path}}/public_html 2>&1');
    info("[public_html] After: {$after}");
});

task('deploy:cleanup', function (): void {
    $releases = get('deploy_path').'/releases';
    $keep = get('keep_releases') + 1;

    run("cd {$releases} && ls -t | tail -n +{$keep} | xargs -r rm -rf");
});

// Deploy flow

task('deploy', [
    'deploy:info',
    'deploy:setup',
    'deploy:lock',
    'deploy:release',
    'rsync',
    'deploy:shared',
    'deploy:writable',
    'artisan:storage:link',
    'artisan:config:cache',
    'artisan:route:cache',
    'artisan:view:cache',
    'artisan:event:cache',
    'artisan:migrate',
    'deploy:symlink',
    'deploy:public_html',
    'artisan:queue:restart',
    'deploy:scheduler',
    'deploy:unlock',
    'deploy:cleanup',
    'deploy:success',
]);

// Hooks

after('deploy:failed', 'deploy:unlock');
