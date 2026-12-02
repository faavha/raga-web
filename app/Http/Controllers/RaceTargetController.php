<?php
namespace App\Http\Controllers;
use App\Models\RaceTarget;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
class RaceTargetController extends Controller {
    public function checkIn(Request $request): RedirectResponse {
        app(\App\Services\Health\DailyCheckInService::class)->save($request->user(), array_merge($request->only(['sleep_quality','energy','soreness','mood','motivation','symptoms','safety_answers']), ['date'=>today()->toDateString()]));
        return redirect()->back()->with('status','Check-in hari ini disimpan.');
    }
    public function upload(Request $request): RedirectResponse {
        $request->validate(['gpx'=>'required|file|max:5120']);
        $race = RaceTarget::where('user_id',$request->user()->id)->firstOrFail();
        try {
            $course = app(\App\Services\Trail\GpxCourseAnalyzer::class)->analyze(file_get_contents($request->file('gpx')->getRealPath()));
        } catch (\InvalidArgumentException $e) {
            throw \Illuminate\Validation\ValidationException::withMessages(['gpx'=>$e->getMessage()]);
        }
        $race->course = $course;
        $race->save();
        return redirect()->route('training')->with('status','Rute GPX dianalisis.');
    }
    public function store(Request $request): RedirectResponse {
        $data = $request->validate([
            'name'=>'required|string|max:160',
            'race_date'=>'required|date_format:Y-m-d',
            'distance_km'=>'required|numeric|min:0.1|max:1000',
            'target_minutes'=>'nullable|integer|min:1|max:100800',
            'cutoff_minutes'=>'nullable|integer|min:1|max:100800',
        ]);
        if (isset($data['target_minutes'], $data['cutoff_minutes']) && $data['target_minutes'] > $data['cutoff_minutes']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['target_minutes'=>'Target finish tidak boleh melebihi COT.']);
        }
        $race = RaceTarget::firstOrNew(['user_id'=>$request->user()->id]);
        if ($race->exists && ($race->name !== $data['name'] || $race->race_date->format('Y-m-d') !== $data['race_date'] || $race->distance_km !== (float)$data['distance_km'])) {
            $race->course = null;
        }
        $race->fill($data + ['target_minutes'=>null,'cutoff_minutes'=>null])->save();
        return redirect()->route('training')->with('status','Target race disimpan.');
    }
}
