<?php

use App\Models\Company;
use App\Models\PlatformSetting;
use App\Services\BackupService;
use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('stockpro:backup {--company= : ID d\'une entreprise spécifique}', function (BackupService $backupService) {
    $companyId = $this->option('company');
    $companies = Company::query()
        ->where('status', Company::STATUS_ACTIVE)
        ->when($companyId, fn ($q) => $q->whereKey((int) $companyId))
        ->get();

    $succeeded = 0;
    $failures = 0;

    foreach ($companies as $company) {
        try {
            $path = $backupService->storeSnapshot($company);
            $this->info("Sauvegarde créée pour {$company->name} : {$path}");
            $succeeded++;
        } catch (\Throwable $e) {
            $failures++;
            Log::error("[STOCKPRO] Échec sauvegarde planifiée pour {$company->name} (#{$company->id}) : " . $e->getMessage());
            $this->error("Échec de sauvegarde pour {$company->name} : {$e->getMessage()}");
        }
    }

    if (! $companyId && $failures === 0) {
        PlatformSetting::setValue('last_auto_backup_date', now()->toDateString());
        PlatformSetting::setValue('last_auto_backup_at', now()->toIso8601String());
    }

    $this->info("Sauvegardes réussies : {$succeeded} / {$companies->count()} entreprise(s).");

    return $failures > 0 ? Command::FAILURE : Command::SUCCESS;
})->purpose('Crée une sauvegarde JSON isolée par entreprise active');

Artisan::command('stockpro:backup-if-due', function () {
    $today = now()->toDateString();
    $lastDate = (string) PlatformSetting::getValue('last_auto_backup_date', '');

    if ($lastDate === $today) {
        $this->info('Sauvegarde quotidienne déjà effectuée aujourd\'hui.');
        return Command::SUCCESS;
    }

    $lock = Cache::lock('stockpro:auto-backup-lock', 300);
    if (! $lock->get()) {
        return Command::SUCCESS;
    }

    try {
        if ((string) PlatformSetting::getValue('last_auto_backup_date', '') !== $today) {
            return Artisan::call('stockpro:backup');
        }
    } finally {
        $lock->release();
    }

    return Command::SUCCESS;
})->purpose('Déclenche la sauvegarde quotidienne si elle n\'a pas encore tourné aujourd\'hui');

Schedule::command('stockpro:backup')->dailyAt('02:00');
Schedule::command('stockpro:backup-if-due')->hourly();
