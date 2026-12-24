<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|max:190',
            'source' => 'nullable|string|max:40',
        ]);

        NewsletterSubscriber::updateOrCreate(
            ['email' => strtolower($data['email'])],
            ['status' => 'subscribed', 'source' => $data['source'] ?? 'footer']
        );

        return response()->json(['ok' => true, 'message' => 'Welcome to the Clavira circle — thank you for subscribing.']);
    }

    /** The signed link at the foot of every marketing email. */
    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['e' => 'required|email|max:190', 's' => 'required|string|max:64']);
        if (! \App\Support\Unsubscribe::valid($data['e'], $data['s'])) {
            return response()->json(['message' => 'This unsubscribe link is not valid. Please use the link from your latest email.'], 422);
        }
        \App\Support\Unsubscribe::apply($data['e']);

        return response()->json(['ok' => true, 'message' => 'You are unsubscribed. We will not send marketing emails to '.strtolower($data['e']).' again.']);
    }
}
