<?php

namespace Tests\Unit;

use App\Services\TopCalculatorService;
use Tests\TestCase;

class TopCalculatorTest extends TestCase
{
    public function test_basic_calculation()
    {
        $service = new TopCalculatorService();

        $result = $service->calculate(7, 5, 3);

        $this->assertEquals(15, $result);
    }

    public function test_pod_capped_and_total_capped()
    {
        $service = new TopCalculatorService();

        $result = $service->calculate(10, 35, 25);

        $this->assertEquals(45, $result);
    }

    public function test_both_max_delay()
    {
        $service = new TopCalculatorService();

        $result = $service->calculate(20, 30, 30);

        $this->assertEquals(45, $result);
    }

    public function test_no_penalty()
    {
        $service = new TopCalculatorService();

        $result = $service->calculate(14, 0, 0);

        $this->assertEquals(14, $result);
    }

    public function test_negative_pod()
    {
        $service = new TopCalculatorService();

        $result = $service->calculate(5, -2, 0);

        $this->assertEquals(5, $result);
    }

    public function test_total_exceeds_cap()
    {
        $service = new TopCalculatorService();

        $result = $service->calculate(15, 20, 15);

        $this->assertEquals(45, $result);
    }

    public function test_pod_max_epod_zero()
    {
        $service = new TopCalculatorService();

        $result = $service->calculate(10, 30, 0);

        $this->assertEquals(40, $result);
    }

    public function test_baseline_max()
    {
        $service = new TopCalculatorService();

        $result = $service->calculate(45, 0, 0);

        $this->assertEquals(45, $result);
    }
}
