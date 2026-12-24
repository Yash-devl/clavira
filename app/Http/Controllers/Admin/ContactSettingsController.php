<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin > Settings: phone, WhatsApp, email, social pages, store address. */
class ContactSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(collect(Contact::KEYS)->mapWithKeys(fn ($k) => [$k => $k === 'email' ? Contact::email() : Contact::get($k)]));
    }

    public function update(Request $request): JsonResponse
    {
        $url = ['nullable', 'string', 'max:255', 'url', 'starts_with:https://'];
        $d = $request->validate([
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{8,}$/'],
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{10,}$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'instagram' => $url, 'facebook' => $url, 'youtube' => $url, 'x' => $url, 'linkedin' => $url, 'pinterest' => $url,
            'store_address' => ['nullable', 'string', 'max:300'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'company_address' => ['nullable', 'string', 'max:300'],
            'cin' => ['nullable', 'string', 'max:30', 'regex:/^[A-Z0-9]+$/i'],
            'grievance_officer' => ['nullable', 'string', 'max:120'],
            'grievance_email' => ['nullable', 'email', 'max:120'],
        ]);
        Contact::save(array_map(fn ($v) => is_string($v) ? trim($v) : null, $d) + array_fill_keys(Contact::KEYS, null));

        return $this->show();
    }
}
