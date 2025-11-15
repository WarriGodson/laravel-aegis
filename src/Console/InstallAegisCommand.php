<?php

declare(strict_types=1);

namespace Aegis\\Console;

use Illuminate\Console\Command;

class InstallAegisCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shield:install {--no-migrate} {--no-publish}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install Laravel Security Shield (config, migrations, defaults)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🛡️  Installing Laravel Security Shield...');
        $this->newLine();

        // Publish configuration and migrations unless --no-publish is set
        if (!$this->option('no-publish')) {
            $this->comment('Publishing configuration file...');
            $this->call('vendor:publish', [
                '--provider' => 'Aegis\\\AegisServiceProvider',
                '--tag' => 'config',
            ]);

            $this->newLine();
            $this->comment('Publishing migrations...');
            $this->call('vendor:publish', [
                '--provider' => 'Aegis\\\AegisServiceProvider',
                '--tag' => 'migrations',
            ]);
        }

        // Run migrations unless --no-migrate is set
        if (!$this->option('no-migrate')) {
            $this->newLine();
            if ($this->confirm('Run migrations now?', true)) {
                $this->comment('Running migrations...');
                $this->call('migrate');
            } else {
                $this->warn('⚠️  Remember to run migrations later with: php artisan migrate');
            }
        }

        $this->newLine();
        $this->info('✅ Laravel Security Shield installed successfully!');
        $this->newLine();
        $this->line('Configuration file: config/aegis.php');
        $this->line('Documentation: https://github.com/warrigodson/laravel-aegis');
        $this->newLine();
        $this->comment('Next steps:');
        $this->line('1. Review and customize config/aegis.php');
        $this->line('2. Set up Redis for behavior throttling (if enabled)');
        $this->line('3. Add ABUSEIPDB_API_KEY to .env for IP reputation (optional)');
        $this->line('4. Configure a "security" log channel in config/logging.php');
        $this->line('5. Add HasSecurityTokens trait to your User model for token features');

        return Command::SUCCESS;
    }
}

