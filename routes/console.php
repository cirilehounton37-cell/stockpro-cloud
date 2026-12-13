<?php

use App\Models\Company;
use App\Services\BackupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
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

    foreach ($companies as $company) {
        $path = $backupService->storeSnapshot($company);
        $this->info("Sauvegarde créée pour {$company->name} : {$path}");
    }

    $this->info("Total sauvegardes : {$companies->count()} entreprise(s).");
})->purpose('Crée une sauvegarde JSON isolée par entreprise active');

Schedule::command('stockpro:backup')->dailyAt('02:00');
