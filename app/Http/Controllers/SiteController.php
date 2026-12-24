<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Support\Days;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function index()
    {
        $week = Days::add(Days::today(), -6);
        $sites = Site::orderByDesc('active')->orderBy('name')
            ->withMax('tasks as last_day', 'day')
            ->withCount(['tasks as done_count' => fn ($q) => $q->where('status', 'done')->where('day', '>=', $week), 'tasks as stuck_count' => fn ($q) => $q->where('status', 'stuck')->where('moved', false)])->get();

        return view('sites', ['sites' => $sites]);
    }

    public function show(Request $request, Site $site)
    {
        // Work that moved to a later day is shown only on the latest day.
        $tasks = $site->tasks()->with('user', 'photos', 'site', 'creator')->where('moved', false)->where('day', '<=', Days::today())->orderByDesc('day')->orderByDesc('id')->simplePaginate(60);

        return view('site', ['site' => $site, 'page' => $tasks, 'days' => $tasks->getCollection()->groupBy('day')]);
    }

    private function fields(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:80', 'area' => 'nullable|string|max:120'], ['name.required' => 'Enter the site name.']);
    }

    public function store(Request $request)
    {
        Site::create($this->fields($request));

        return back()->with('ok', 'Site added.');
    }

    public function update(Request $request, Site $site)
    {
        $site->update($this->fields($request) + ['active' => $request->boolean('active')]);

        return back()->with('ok', 'Site saved.');
    }
}
