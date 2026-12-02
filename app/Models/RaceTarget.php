<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RaceTarget extends Model {
    protected $fillable = ['user_id','name','race_date','distance_km','target_minutes','cutoff_minutes'];
    protected function casts(): array {
        return ['race_date'=>'date','distance_km'=>'float','target_minutes'=>'integer','cutoff_minutes'=>'integer','course'=>'array'];
    }
}
