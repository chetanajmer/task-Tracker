<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Device;
use App\Models\Report;
use App\Models\User;
use App\Support\Days;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $mine = Alert::where('user_id', $request->user()->id);
        $alerts = (clone $mine)->latest('id')->limit(50)->get(); // read before marking, so new ones still stand out
        (clone $mine)->whereNull('read_at')->update(['read_at' => now()]);

        return view('alerts', ['alerts' => $alerts]);
    }

    /** Asked every half minute by open pages. */
    public function fresh(Request $request)
    {
        $mine = Alert::where('user_id', $request->user()->id);
        $last = (clone $mine)->latest('id')->first();

        return response()->json(['unread' => $mine->whereNull('read_at')->count(), 'last' => $last?->only('id', 'title', 'body', 'url')]);
    }

    /** A manager writes to everyone, to those whose report is missing, or to one person. */
    public function send(Request $request)
    {
        $me = $request->user();
        $data = $request->validate(['to' => ['required', 'regex:/^(all|waiting|\d+)$/'], 'body' => 'required|string|max:280'], ['to.*' => 'Choose who should get it.', 'body.required' => 'Write a message.', 'body.max' => 'Keep it under 280 letters.']);
        $people = User::where('active', true)->where('id', '!=', $me->id);
        if ($data['to'] === 'waiting') {
            $done = Report::where('day', Days::today())->where(fn ($q) => $q->whereNotNull('sent_at')->orWhere('on_leave', true))->pluck('user_id');
            $people->where('reports', true)->whereNotIn('id', $done);
        } elseif ($data['to'] !== 'all') {
            $people->whereKey((int) $data['to']);
        }
        $people = $people->get();
        if ($people->isEmpty()) {
            return back()->withErrors(['to' => $data['to'] === 'waiting' ? 'Everyone has already sent the report.' : 'There is nobody to send this to.']);
        }
        Notify::send($people, "Message from {$me->firstName()}", $data['body'], '/alerts');
        Alert::where('created_at', '<', now()->subDays(90))->delete();

        $on = Device::whereIn('user_id', $people->pluck('id'))->distinct()->pluck('user_id')->count();
        $off = $people->count() - $on;
        $who = $people->count() === 1 ? $people->first()->firstName() : $people->count().' people';

        return back()->with('ok', "Sent to $who.".($off ? ($people->count() === 1 ? ' Their notifications are off, so they will see it in the app.' : " $off ".Str::plural('has', $off === 1 ? 1 : 2).' notifications off and will see it in the app.') : ''));
    }

    /** Remembers this browser for the person who is logged in on it now. */
    public function device(Request $request)
    {
        $data = $request->validate(['endpoint' => 'required|string|max:1000', 'p256dh' => ['required', 'regex:/^[A-Za-z0-9_-]{80,100}={0,2}$/'], 'auth' => ['required', 'regex:/^[A-Za-z0-9_-]{16,40}={0,2}$/']]);
        abort_unless(Device::allowed($data['endpoint']), 422);
        $hash = hash('sha256', $data['endpoint']);
        Device::updateOrCreate(['hash' => $hash], ['user_id' => $request->user()->id] + $data);
        $request->session()->put('device', $hash);

        return response()->json(['ok' => true]);
    }

    public function test(Request $request)
    {
        Notify::send(collect([$request->user()]), 'Test notification', 'Notifications are working on this phone.', '/alerts');

        return back()->with('ok', 'Test sent. It should ring in a few seconds.');
    }
}
