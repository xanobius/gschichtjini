<?php

namespace Deployer;

use RuntimeException;

require 'recipe/laravel.php';
require 'contrib/rsync.php';

// Everything is built before (see .github/workflows/deploy.yml). The server only receives files,
// so it needs neither Composer, Node nor access to the repository.

set('application', 'Audio platform');
set('keep_releases', 5);
set('release_name', fn () => date('Ymd-His'));

// "storage" (all audio!) and ".env" are shared between releases by the Laravel recipe.

// On shared hosting, PHP runs as the SSH user, who owns all files and can write to them already.
set('writable_mode', 'skip');

set('rsync_src', __DIR__);
set('rsync_dest', '{{release_path}}');
set('rsync', [
    // A leading slash means the project root, so folders of the same name inside vendor/ are kept.
    'exclude' => [
        '.git', '.DS_Store', '.idea', '/.github', '/node_modules', '/tests', '/deploy.php', '/phpunit.xml',
        '/.env', '/.env.*', '/auth.json', '/public/hot', '/public/storage', '/database/*.sqlite*',
        // Only the empty folder structure. Local audio or logs must never reach the server.
        '/storage/app/private/*', '/storage/app/public/*', '/storage/logs/*', '/storage/framework/*/*',
        '/bootstrap/cache/config.php', '/bootstrap/cache/routes*.php', '/bootstrap/cache/events.php',
    ],
    'exclude-file' => false,
    'include' => [],
    'include-file' => false,
    'filter' => [],
    'filter-file' => false,
    'filter-perdir' => false,
    'flags' => 'rz',
    'options' => ['delete'],
    'timeout' => 900,
]);

// The only target, so "dep deploy" needs no host name. The values come from the GitHub environment "production".

$setting = fn (string $name): string => getenv($name) ?: throw new RuntimeException("{$name} is not set, see DEPLOYMENT.md.");

host('production')
    ->setHostname($setting('DEPLOY_HOST'))
    ->setPort((int) (getenv('DEPLOY_PORT') ?: 22))
    ->setRemoteUser($setting('DEPLOY_USER'))
    ->setDeployPath(rtrim($setting('DEPLOY_PATH'), '/'));

// Shared hosts often have several PHP versions, and plain "php" is an old one.
if ($php = getenv('DEPLOY_PHP')) {
    set('bin/php', $php);
}

// Tasks

desc('Checks the local build before anything is uploaded');
task('build:check', function () {
    foreach (['vendor/autoload.php', 'public/build/manifest.json'] as $file) {
        if (! file_exists(__DIR__.'/'.$file)) {
            throw new RuntimeException("{$file} is missing. Run composer install and npm run build first.");
        }
    }
})->once();

// Not a GracefulShutdownException: that would skip deploy:failed and leave the deployment locked.

desc('Checks the PHP version and .env on the server');
task('deploy:check', function () {
    if (! test('{{bin/php}} -r "exit(PHP_VERSION_ID >= 80500 ? 0 : 1);"')) {
        throw new RuntimeException(parse(
            '{{bin/php}} on the server is missing or older than 8.5. Set DEPLOY_PHP to the full path of PHP 8.5, see DEPLOYMENT.md.',
        ));
    }

    if (! test('grep -q "^APP_KEY=base64:" {{deploy_path}}/shared/.env')) {
        throw new RuntimeException(
            parse('Fill in {{deploy_path}}/shared/.env on the server first (template: .env.production.example), then deploy again.'),
        );
    }
});

desc('Deploys the application');
task('deploy', [
    'build:check',
    'deploy:info',
    'deploy:setup',
    'deploy:lock',
    'deploy:release',
    'rsync',
    'deploy:shared',
    'deploy:writable',
    'deploy:check',
    'artisan:optimize',
    // Last step before the switch: if it fails, visitors stay on the old release.
    'artisan:migrate',
    'deploy:symlink',
    'deploy:unlock',
    'deploy:cleanup',
    'deploy:success',
]);

after('deploy:failed', 'deploy:unlock');
