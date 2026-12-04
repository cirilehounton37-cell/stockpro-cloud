<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Affiche le formulaire de création d'espace entreprise.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Crée une nouvelle entreprise et son administrateur principal.
     */
    public function store(Request $request): RedirectResponse
    {
        if (Schema::hasTable('platform_settings')) {
            $open = PlatformSetting::getValue('registrations_open', true);
            if ($open === false || $open === '0') {
                return back()->withErrors([
                    'email' => 'Les inscriptions de nouvelles entreprises sont temporairement fermées par la plateforme.',
                ])->withInput();
            }
        }

        $request->validate([
            'company_name'  => ['nullable', 'string', 'max:120'],
            'company_phone' => ['nullable', 'string', 'max:50'],
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password'      => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $companyName = trim((string) $request->input('company_name'));
        if ($companyName === '') {
            $companyName = 'Entreprise de ' . $request->input('name');
        }

        $defaultPlan = Schema::hasTable('platform_settings')
            ? (string) PlatformSetting::getValue('default_plan', 'free')
            : 'free';

        [$user, $company] = DB::transaction(function () use ($request, $companyName, $defaultPlan) {
            $company = app(CompanyProvisioningService::class)->createCompany([
                'name'      => $companyName,
                'email'     => $request->email,
                'phone'     => $request->input('company_phone'),
                'plan_code' => $defaultPlan,
            ]);

            $user = User::create([
                'company_id'     => $company->id,
                'name'           => $request->name,
                'email'          => $request->email,
                'password'       => Hash::make($request->password),
                'is_super_admin' => false,
                'is_active'      => true,
                'last_login_at'  => now(),
            ]);

            TenantContext::runFor($company->id, function () use ($user) {
                $user->assignRole('admin');
            });

            return [$user, $company];
        });

        AuditService::log(
            'company.registered',
            "Inscription de l'entreprise {$company->name}",
            $company,
            ['admin_email' => $user->email],
            $company->id,
            $user->id
        );

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
