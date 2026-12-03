<?php
namespace App\Services\Training;

use App\Models\RaceTarget;
use Illuminate\Support\Carbon;

class RaceWeekDraftService
{
    public function draft(RaceTarget $race, Carbon $today, array $advice, array $history): array
    {
        $days = [];
        for ($i=0;$i<7;$i++) {
            $date=$today->copy()->addDays($i);
            $remaining=(int)$date->copy()->startOfDay()->diffInDays($race->race_date->copy()->startOfDay(),false);
            $session = match(true) {
                $remaining<0 => 'Pemulihan; evaluasi sebelum kembali berlatih',
                $remaining===0 => 'Race day; evaluasi kondisi sebelum start',
                $remaining===1 => 'Istirahat atau mobilitas ringan yang biasa dilakukan',
                $remaining<=7 => $i%2===0 ? 'Opsional: aktivitas ringan yang sudah familiar' : 'Istirahat',
                ($history['activity_count'] ?? 0)<3 => 'Belum cukup riwayat; tinjau bersama Coach',
                default => 'Tinjau jadwal yang sudah ada; hindari penambahan beban otomatis',
            };
            if ($i===0 && $remaining!==0) {
                $session=match($advice['status']) {
                    'symptoms'=>'Tunda latihan berat dan evaluasi keluhan',
                    'reduce'=>'Pertimbangkan istirahat atau pengurangan beban',
                    'check_in_required'=>'Isi check-in sebelum menentukan latihan',
                    default=>$session,
                };
            }
            if ($i===0 && $remaining===0 && $advice['status']==='symptoms') $session='Evaluasi keluhan sebelum memutuskan start';
            $safety = $advice['safety_status'] ?? 'incomplete_screen';
            if ($safety === 'urgent_assessment') {
                $session = $i === 0 ? 'Hentikan latihan dan cari pertolongan medis segera' : 'Tunda rencana sampai evaluasi medis';
            } elseif ($safety === 'clinical_review') {
                $session = 'Tunda latihan sampai keluhan dievaluasi tenaga kesehatan';
            } elseif ($safety !== 'no_reported_flags') {
                $session = 'Lengkapi screening kesehatan sebelum menentukan latihan atau start';
            }
            $days[]=['date'=>$date->toDateString(),'session'=>$session];
        }
        return ['status'=>'review_required','days'=>$days,'persisted'=>false];
    }
}
