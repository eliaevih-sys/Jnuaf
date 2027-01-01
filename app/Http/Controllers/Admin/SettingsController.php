<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'values' => [
                'event_date' => config('jnuaf.event_date'),
                'registrations_open' => (bool) config('jnuaf.registrations_open'),
                'retention_months' => config('jnuaf.privacy.retention_months'),
                'committee_retention_months' => config('jnuaf.privacy.committee_retention_months'),
                'notify_email' => config('jnuaf.notify_email'),
                'legal_controller' => config('jnuaf.legal.controller'),
                'legal_privacy_email' => config('jnuaf.legal.privacy_email'),
                'legal_publisher' => config('jnuaf.legal.publisher'),
                'legal_director' => config('jnuaf.legal.director'),
                'legal_host' => config('jnuaf.legal.host'),
                'seo_google_verification' => config('jnuaf.seo.google_verification'), 'seo_bing_verification' => config('jnuaf.seo.bing_verification'),
                'seo_ga4_id' => config('jnuaf.seo.ga4_id'), 'seo_ads_id' => config('jnuaf.seo.ads_id'),
                'notify_local_leads' => config('jnuaf.notify_local_leads') ? '1' : '0',
                'phx_hours_europe' => config('jnuaf.phenixia_hours.europe'), 'phx_hours_africa' => config('jnuaf.phenixia_hours.africa'),
                'auto_day_before' => config('jnuaf.auto.day_before') ? '1' : '0', 'auto_attestations' => config('jnuaf.auto.attestations') ? '1' : '0',
                'auto_survey' => config('jnuaf.auto.survey') ? '1' : '0', 'auto_weekly' => config('jnuaf.auto.weekly') ? '1' : '0',
            ] + collect(\App\Models\Setting::SIGNATORY_COUNTRIES)->flatMap(fn ($country, $code) => [
                "sign_{$code}_name" => config("jnuaf.letters.signatories.{$country}.name"),
                "sign_{$code}_gender" => config("jnuaf.letters.signatories.{$country}.gender", 'm'),
            ])->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'event_date' => ['required', 'date_format:Y-m-d'],
            'retention_months' => ['required', 'integer', 'min:1', 'max:60'],
            'committee_retention_months' => ['required', 'integer', 'min:1', 'max:60'],
            'notify_email' => ['nullable', 'email', 'max:150'],
            'legal_controller' => ['nullable', 'string', 'max:500'],
            'legal_privacy_email' => ['nullable', 'email', 'max:150'],
            'legal_publisher' => ['nullable', 'string', 'max:500'],
            'legal_director' => ['nullable', 'string', 'max:150'],
            'legal_host' => ['nullable', 'string', 'max:500'],
            'seo_google_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'seo_bing_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'seo_ga4_id' => ['nullable', 'regex:/^G-[A-Z0-9]{4,15}$/'],
            'seo_ads_id' => ['nullable', 'regex:/^AW-[0-9]{6,15}$/'],
            'notify_local_leads' => ['required', 'in:0,1'],
            'phx_hours_europe' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d-([01]\d|2[0-4]):[0-5]\d$/'],
            'phx_hours_africa' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d-([01]\d|2[0-4]):[0-5]\d$/'],
            'auto_day_before' => ['required', 'in:0,1'], 'auto_attestations' => ['required', 'in:0,1'],
            'auto_survey' => ['required', 'in:0,1'], 'auto_weekly' => ['required', 'in:0,1'],
        ] + collect(\App\Models\Setting::SIGNATORY_COUNTRIES)->keys()->flatMap(fn ($code) => [
            "sign_{$code}_name" => ['required', 'string', 'max:120'],
            "sign_{$code}_gender" => ['required', 'in:m,f'],
        ])->all());
        $data['registrations_open'] = $request->boolean('registrations_open') ? '1' : '0';

        Setting::store($data);
        Setting::applyToConfig();

        return back()->with('status', 'Paramètres enregistrés.');
    }
}
