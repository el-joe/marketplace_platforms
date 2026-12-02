<?php

namespace App\Http\Controllers\Marketer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MarketerChallengeAward;
use App\Services\Marketer\MarketerChallengeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * M2-02: the marketer's challenges — progress per category bucket (provisional units so far, current tier, units to
 * the next tier, estimated award) and the awards already credited.
 */
class ChallengeController extends Controller
{
    public function index(MarketerChallengeService $challenges): View
    {
        $marketer = Auth::guard('marketer')->user()->marketer;

        $progress = $challenges->progressFor($marketer);
        $awards = MarketerChallengeAward::query()->where('marketer_id', $marketer->id)->with('challenge:id,name_ar,name_en')->latest()->limit(20)->get();
        $categoryNames = Category::query()
            ->whereIn('id', collect($progress)->flatMap(fn ($p) => collect($p['buckets'])->pluck('category_id'))->merge($awards->pluck('category_id'))->filter()->unique())
            ->get(['id', 'name_en', 'name_ar'])
            ->mapWithKeys(fn ($c) => [$c->id => localized($c)]);

        return view('marketer.challenges.index', compact('progress', 'awards', 'categoryNames'));
    }
}
