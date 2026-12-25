<?php

namespace Classivo\Transport\Tests\Feature;

use Classivo\Transport\Filament\Pages\TransportReports;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Tests\TestCase;

class VehicleDocumentsTest extends TestCase
{
    public function test_expiry_alert_flags_soon_expiring_vehicles_only(): void
    {
        $this->foundation();

        Vehicle::create(['vehicle_number' => 'SOON-01', 'type' => 'van', 'capacity' => 12, 'insurance_expiry' => now()->addDays(10)->toDateString(), 'status' => true]);
        Vehicle::create(['vehicle_number' => 'FINE-01', 'type' => 'van', 'capacity' => 12,
            'insurance_expiry' => now()->addYears(2)->toDateString(),
            'pollution_expiry' => now()->addYears(2)->toDateString(),
            'fitness_expiry' => now()->addYears(2)->toDateString(), 'status' => true]);

        $numbers = (new TransportReports)->documentExpiryAlerts(30)->pluck('vehicle_number')->all();

        $this->assertContains('SOON-01', $numbers);
        $this->assertNotContains('FINE-01', $numbers);
    }

    public function test_next_expiring_document_picks_the_earliest(): void
    {
        $this->foundation();
        $vehicle = Vehicle::create([
            'vehicle_number' => 'V-9', 'status' => true,
            'insurance_expiry' => now()->addDays(25)->toDateString(),
            'fitness_expiry' => now()->addDays(5)->toDateString(),
        ]);

        $this->assertSame('Fitness', $vehicle->nextExpiringDocument(30)['label']);
        $this->assertNull($vehicle->nextExpiringDocument(2));
    }
}
