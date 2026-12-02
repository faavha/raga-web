<?php
namespace App\Services\Trail;

use InvalidArgumentException;

class GpxCourseAnalyzer {
    public function analyze(string $xml): array {
        if (strlen($xml) > 5 * 1024 * 1024 || preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) {
            throw new InvalidArgumentException('GPX tidak valid atau terlalu besar.');
        }
        $root = @simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
        if (!$root || $root->getName() !== 'gpx') {
            throw new InvalidArgumentException('File harus berupa GPX yang valid.');
        }
        $segments = $root->xpath('//*[local-name()="trkseg"]') ?: [];
        if (!$segments) { $segments = $root->xpath('//*[local-name()="rte"]') ?: []; }
        $distance = $gain = $loss = 0.0;
        $count = $edges = $elevationEdges = 0;
        $profile = [];
        $route = [];
        $terrain = [];
        $segmentIndex = 0;
        foreach ($segments as $segment) {
            $segmentIndex++;
            $previous = null;
            $anchor = null;
            $points = $segment->xpath('./*[local-name()="trkpt" or local-name()="rtept"]') ?: [];
            foreach ($points as $point) {
                if (++$count > 100000) { throw new InvalidArgumentException('Terlalu banyak titik GPX.'); }
                $lat = (string) $point['lat']; $lon = (string) $point['lon'];
                if (!is_numeric($lat) || !is_numeric($lon) || abs((float)$lat)>90 || abs((float)$lon)>180) {
                    throw new InvalidArgumentException('Koordinat GPX tidak valid.');
                }
                $ele = $point->xpath('./*[local-name()="ele"]');
                $raw = isset($ele[0]) ? (string)$ele[0] : '';
                $e = is_numeric($raw) && is_finite((float)$raw) && (float)$raw >= -500 && (float)$raw <= 10000 ? (float)$raw : null;
                $p = [(float)$lat,(float)$lon,$e];
                if ($previous !== null) {
                    $a = sin(deg2rad($p[0]-$previous[0])/2)**2 + cos(deg2rad($p[0]))*cos(deg2rad($previous[0]))*sin(deg2rad($p[1]-$previous[1])/2)**2;
                    $distance += 6371000 * 2 * asin(sqrt(max(0,min(1,$a))));
                    $edges++;
                    if ($e !== null && $previous[2] !== null) {
                        $delta = $e-$previous[2]; $gain += max(0,$delta); $loss += max(0,-$delta); $elevationEdges++;
                    }
                }
                $profile[] = ['distance_m'=>round($distance,1),'elevation_m'=>$e,'segment'=>$segmentIndex];
                $route[] = ['lat'=>$p[0],'lon'=>$p[1],'segment'=>$segmentIndex];
                if ($e === null) { $anchor = null; }
                elseif ($anchor === null) { $anchor = [$distance,$e]; }
                elseif ($distance - $anchor[0] >= 100) {
                    $grade = 100 * ($e-$anchor[1])/($distance-$anchor[0]);
                    $terrain[] = ['segment'=>$segmentIndex,'start_m'=>round($anchor[0]),'end_m'=>round($distance),'grade_percent'=>round($grade,1),'gain_m'=>round($e-$anchor[1],1)];
                    $anchor = [$distance,$e];
                }
                $previous = $p;
            }
        }
        if (!$edges || $distance <= 0) { throw new InvalidArgumentException('GPX tidak memiliki rute yang dapat dianalisis.'); }
        $stride = max(1,(int)ceil(count($profile)/500));
        $sample = array_values(array_filter($profile, fn($p,$i)=>$i % $stride === 0 || $i === count($profile)-1, ARRAY_FILTER_USE_BOTH));
        return ['distance_m'=>round($distance,1),'gain_m'=>$elevationEdges === $edges ? round($gain,1) : null,'loss_m'=>$elevationEdges === $edges ? round($loss,1) : null,'elevation_coverage'=>$elevationEdges/$edges,'point_count'=>$count,'segment_count'=>count($segments),'profile'=>$sample,'route'=>array_values(array_filter($route, fn($p,$i)=>$i % $stride === 0 || $i === count($route)-1 || ($i>0 && $route[$i-1]['segment'] !== $p['segment']) || (isset($route[$i+1]) && $route[$i+1]['segment'] !== $p['segment']), ARRAY_FILTER_USE_BOTH)),'terrain'=>$terrain,'method'=>'haversine_raw_elevation_v1'];
    }
}
