<?php
namespace Tests\Unit;
use App\Services\Trail\GpxCourseAnalyzer;
use PHPUnit\Framework\TestCase;
class GpxCourseAnalyzerTest extends TestCase {
    public function test_route_distance_and_elevation(): void {
        $r=(new GpxCourseAnalyzer)->analyze('<gpx xmlns="http://www.topografix.com/GPX/1/1"><trk><trkseg><trkpt lat="0" lon="0"><ele>100</ele></trkpt><trkpt lat="0" lon="0.001"><ele>120</ele></trkpt><trkpt lat="0" lon="0.002"><ele>110</ele></trkpt></trkseg></trk></gpx>');
        $this->assertEqualsWithDelta(222.4,$r['distance_m'],0.2);
        $this->assertEquals(20,$r['gain_m']);
        $this->assertEquals(10,$r['loss_m']);
        $this->assertCount(2,$r['terrain']);
        $this->assertCount(3,$r['route']);
    }
    public function test_missing_elevation_is_not_zero(): void {
        $r=(new GpxCourseAnalyzer)->analyze('<gpx><rte><rtept lat="0" lon="0"/><rtept lat="0" lon="0.001"><ele>120</ele></rtept></rte></gpx>');
        $this->assertNull($r['gain_m']);
        $this->assertNull($r['loss_m']);
    }
    public function test_rejects_doctype(): void {
        $this->expectException(\InvalidArgumentException::class);
        (new GpxCourseAnalyzer)->analyze('<!DOCTYPE gpx [<!ENTITY x SYSTEM "file:///etc/passwd">]><gpx>&x;</gpx>');
    }
}
