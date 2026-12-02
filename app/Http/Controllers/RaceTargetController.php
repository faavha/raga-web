<?php
namespace App\Http\Controllers;
use App\Models\RaceTarget;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
class RaceTargetController extends Controller {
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
        RaceTarget::updateOrCreate(['user_id'=>$request->user()->id], $data);
        return redirect()->route('training')->with('status','Target race disimpan.');
    }
}
