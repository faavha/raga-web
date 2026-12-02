<?php

namespace App\Services\Health;

class RouteEffortCalculator
{
    public function calculate(?float $distanceMeters, ?float $gainMeters, ?float $lossMeters): array
    {
        $distance = $this->valid($distanceMeters);
        $gain = $this->valid($gainMeters);
        $loss = $this->valid($lossMeters);
        $km = $distance === null ? null : $distance / 1000;

        return [
            'distance_km' => $km,
            'elevation_gain_meters' => $gain,
            'elevation_loss_meters' => $loss,
            'km_effort' => $km !== null && $gain !== null ? $km + $gain / 100 : null,
            'ascent_density_m_per_km' => $km !== null && $km > 0 && $gain !== null ? $gain / $km : null,
            'descent_density_m_per_km' => $km !== null && $km > 0 && $loss !== null ? $loss / $km : null,
        ];
    }

    private function valid(?float $value): ?float
    {
        return $value !== null && is_finite($value) && $value >= 0 ? $value : null;
    }
}
