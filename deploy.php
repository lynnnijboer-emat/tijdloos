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
        '.env.*',
        'auth.json',
        'node_modules',
        'tests',
        'storage',
        '.github',
        '.ddev',
        'deploy.php',

        // Local-only artefacts: `public/hot` would make production load assets
        // from a Vite dev server; `public/storage` is created by storage:link.
        'public/hot',
        'public/storage',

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
    'storage/app/public',
    'storage/framework',
    'storage/framework/cache',
    'storage/framework/sessions',
    'storage/framework/views',
    'storage/logs',
]);

// Hosts — configured via environment variables (GitHub Environment vars in CI,
// or exported in the shell for a manual `vendor/bin/dep deploy`):
//
//   DEPLOY_HOST       SSH host                                   (required)
//   DEPLOY_USER       SSH user                                   (required)
//   DEPLOY_PATH       absolute path that holds releases/, shared/ and current (required)
//   DEPLOY_PORT       SSH port                                   (optional, default 22)
//   DEPLOY_PHP        PHP CLI binary, e.g. /opt/RZphp84/bin/php-cli on Strato
//                     shared hosting (optional, default: `php` on the PATH)
//   DEPLOY_WEB_ROOT   path the web server serves, kept as a symlink to
//                     current/public (optional, default {{deploy_path}}/public_html;
//                     `none` when the vhost already points at {{deploy_path}}/current/public)
//   DEPLOY_CRONTAB    `false` when the host has no user crontab and the scheduler
//                     is configured in the hosting panel instead (optional, default true)

/**
 * Read a deploy setting from the environment, treating unset and empty alike.
 */
function deployEnv(string $name, ?string $default = null): ?string
{
    $value = getenv($name);

    return is_string($value) && $value !== '' ? $value : $default;
}

$deployHost = deployEnv('DEPLOY_HOST');

if ($deployHost !== null) {
    foreach (['DEPLOY_USER', 'DEPLOY_PATH'] as $requiredSetting) {
        if (deployEnv($requiredSetting) === null) {
            throw new \RuntimeException("{$requiredSetting} must be set when DEPLOY_HOST is set.");
        }
    }

    $host = host($deployHost)
        ->set('remote_user', deployEnv('DEPLOY_USER'))
        ->set('deploy_path', deployEnv('DEPLOY_PATH'))
        ->set('web_root', deployEnv('DEPLOY_WEB_ROOT', '{{deploy_path}}/public_html'))
        ->set('manage_crontab', deployEnv('DEPLOY_CRONTAB', 'true') !== 'false');

    $deployPort = deployEnv('DEPLOY_PORT');

    if ($deployPort !== null) {
        if (! ctype_digit($deployPort)) {
            throw new \RuntimeException("DEPLOY_PORT must be a number, got \"{$deployPort}\".");
        }

        $host->set('port', (int) $deployPort);
    }

    if (deployEnv('DEPLOY_PHP') !== null) {
        $host->set('bin/php', deployEnv('DEPLOY_PHP'));
    }
}

// Tasks

/*
 * The release is built where `dep` runs (CI runner or a local checkout): rsync
 * ships vendor/ and public/build/ as they are, nothing is installed on the host.
 * Build first with `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build`.
 */
task('deploy:check_build', function (): void {
    $root = get('rsync_src');

    if (! file_exists("{$root}/vendor/autoload.php")) {
        throw error('vendor/ is missing: run `composer install --no-dev --optimize-autoloader` first.');
    }

    if (! file_exists("{$root}/public/build/manifest.json")) {
        throw error('public/build/manifest.json is missing: run `npm ci && npm run build` first.');
    }

    if (file_exists("{$root}/public/hot")) {
        throw error('public/hot exists: stop the Vite dev server (or delete the file) before deploying.');
    }

    if (is_dir("{$root}/vendor/pestphp")) {
        warning('vendor/ contains dev dependencies; run `composer install --no-dev --optimize-autoloader` for a lean release.');
    }
})->once();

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
    if (! get('manage_crontab', true)) {
        info('[scheduler] DEPLOY_CRONTAB=false: configure the scheduler in the hosting panel');

        return;
    }

    if (! test('command -v crontab >/dev/null 2>&1')) {
        warning('[scheduler] No crontab on this host: configure `artisan schedule:run` every minute in the hosting panel');

        return;
    }

    $deployPath = get('deploy_path');
    $php = get('bin/php');
    $currentCrontab = run('crontab -l 2>/dev/null || true');

    if (! str_contains($currentCrontab, 'schedule:run')) {
        info('[scheduler] Adding scheduler cron entry');
        run("(crontab -l 2>/dev/null; echo '* * * * * cd {$deployPath}/current && {$php} artisan schedule:run >> /dev/null 2>&1') | crontab -");
    } elseif (! str_contains($currentCrontab, "{$php} artisan schedule:run")) {
        warning("[scheduler] Cron entry exists but does not use {$php}: update it with `crontab -e`");
    } else {
        info('[scheduler] Cron entry already exists');
    }

    $crontab = run('crontab -l 2>/dev/null || true');
    info("[scheduler] Current crontab:\n{$crontab}");
});

task('deploy:public_html', function (): void {
    $publicHtml = get('web_root', '{{deploy_path}}/public_html');

    if ($publicHtml === 'none') {
        info('[public_html] DEPLOY_WEB_ROOT=none: the vhost serves current/public directly');

        return;
    }

    info("[public_html] Checking {$publicHtml}...");

    if (test("[ -d {$publicHtml} ] && [ ! -L {$publicHtml} ]")) {
        info('[public_html] Moving existing directory to public_html_old');
        run("mv {$publicHtml} {$publicHtml}_old");
    }

    // Relative target for the default location, so the link survives hosts where
    // SSH and the web server see the webspace under different mount paths.
    $target = $publicHtml === '{{deploy_path}}/public_html' ? 'current/public' : '{{deploy_path}}/current/public';
    run("ln -nfs {$target} {$publicHtml}");

    $after = run("ls -la {$publicHtml} 2>&1");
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
    'deploy:check_build',
    'deploy:setup',
    'deploy:lock',
    'deploy:release',
    'rsync',
    'deploy:shared',
    'deploy:writable',
    'artisan:storage:link',
    'artisan:optimize',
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
