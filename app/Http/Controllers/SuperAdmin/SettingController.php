<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $settings = [
            'platform_name'      => (string) PlatformSetting::getValue('platform_name', 'STOCKPRO CLOUD'),
            'support_email'      => (string) PlatformSetting::getValue('support_email', 'support@stockpro.cloud'),
            'support_phone'      => (string) PlatformSetting::getValue('support_phone', ''),
            'registrations_open' => (bool) PlatformSetting::getValue('registrations_open', true),
            'default_plan'       => (string) PlatformSetting::getValue('default_plan', 'free'),
            'trial_days'         => (int) PlatformSetting::getValue('trial_days', 14),
        ];

        return view('super-admin.settings.edit', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform_name'      => ['required', 'string', 'max:100'],
            'support_email'      => ['required', 'email', 'max:150'],
            'support_phone'      => ['nullable', 'string', 'max:50'],
            'registrations_open' => ['nullable', 'boolean'],
            'default_plan'       => ['required', Rule::in(['free', 'starter', 'pro', 'enterprise'])],
            'trial_days'         => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        $data['registrations_open'] = $request->boolean('registrations_open');

        foreach ($data as $key => $value) {
            PlatformSetting::setValue($key, $value);
        }

        AuditService::log(
            'super_admin.platform_settings_updated',
            'Paramètres globaux de la plateforme STOCKPRO CLOUD mis à jour',
            null,
            $data
        );

        return redirect()->route('super-admin.settings.edit')->with('success', 'Paramètres globaux enregistrés.');
    }
}
