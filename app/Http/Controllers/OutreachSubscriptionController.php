<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubscribeToOutreachRequest;
use App\Mail\OutreachUpdateMail;
use App\Models\OutreachSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class OutreachSubscriptionController extends Controller
{
    public function store(SubscribeToOutreachRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $subscriber = OutreachSubscriber::firstOrCreate(
            ['email' => $data['email']],
            [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
            ],
        );

        if ($subscriber->wasRecentlyCreated || $subscriber->unsubscribed_at !== null) {
            $subscriber->forceFill([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'unsubscribed_at' => null,
            ])->save();

            $unsubscribeUrl = URL::signedRoute('outreach.unsubscribe', [
                'subscriber' => $subscriber->getKey(),
            ]);

            Mail::to($subscriber->email)->queue(new OutreachUpdateMail(
                'Welcome to AkuaBa outreach updates',
                "Hello {$subscriber->first_name},\n\nThank you for signing up to receive occasional AkuaBa STEM Girls outreach updates. We will share news about our activities, upcoming outreach, and ways to get involved.",
                $unsubscribeUrl,
            ));

            return redirect()->route('outreach.signup')->with('status', 'Thanks for signing up. A welcome email has been queued for delivery.');
        }

        return redirect()->route('outreach.signup')->with('status', 'You are already signed up for AkuaBa outreach updates.');
    }

    public function showUnsubscribe(Request $request, OutreachSubscriber $subscriber): View
    {
        return view('outreach-unsubscribe', [
            'subscriber' => $subscriber,
            'unsubscribeUrl' => $request->fullUrl(),
            'isUnsubscribed' => false,
        ]);
    }

    public function unsubscribe(Request $request, OutreachSubscriber $subscriber): View
    {
        $subscriber->forceFill(['unsubscribed_at' => now()])->save();

        return view('outreach-unsubscribe', [
            'subscriber' => $subscriber,
            'unsubscribeUrl' => $request->fullUrl(),
            'isUnsubscribed' => true,
        ]);
    }
}
