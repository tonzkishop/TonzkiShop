<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'name' => 'Parts Unlimited',
                'email' => 'sales@partsunlimited.com',
                'phone' => '+1 800 555 0101',
                'address' => '123 Supply Road, Los Angeles, CA 90001',
                'contact_person' => 'Michael Torres',
                'notes' => 'Primary distributor for brakes and suspension components. Net 30 payment terms.',
                'is_active' => true,
            ],
            [
                'name' => 'Tucker Rocky',
                'email' => 'info@tuckerrocky.com',
                'phone' => '+1 800 555 0202',
                'address' => '456 Distribution Ave, Fort Worth, TX 76102',
                'contact_person' => 'Sarah Kim',
                'notes' => 'Full-line distributor. Excellent reliability on delivery schedules.',
                'is_active' => true,
            ],
            [
                'name' => 'WPS Western Power Sports',
                'email' => 'contact@wps.com',
                'phone' => '+1 800 555 0303',
                'address' => '789 Power Street, Boise, ID 83702',
                'contact_person' => 'David Chen',
                'notes' => 'Specializes in engine parts and drivetrain components.',
                'is_active' => true,
            ],
            [
                'name' => 'Drag Specialties',
                'email' => 'orders@dragspecialties.com',
                'phone' => '+1 800 555 0404',
                'address' => '9839 Windisch Way, Janesville, WI 53546',
                'contact_person' => 'James Rodriguez',
                'notes' => 'Premium aftermarket parts. Minimum order $500.',
                'is_active' => true,
            ],
            [
                'name' => 'Mid-USA Motorcycle Parts',
                'email' => 'sales@mid-usa.com',
                'phone' => '+1 800 555 0505',
                'address' => '332 Coleridge Ave, Hazelwood, MO 63042',
                'contact_person' => 'Lisa Nguyen',
                'notes' => 'Budget-friendly replacement parts. Good for high-volume orders.',
                'is_active' => true,
            ],
            [
                'name' => 'Biker\'s Choice',
                'email' => 'supply@bikerschoice.com',
                'phone' => '+1 800 555 0606',
                'address' => '1701 Barrett Lakes Blvd, Kennesaw, GA 30144',
                'contact_person' => 'Robert Johnson',
                'notes' => 'V-twin specialist. Net 15 payment terms.',
                'is_active' => true,
            ],
            [
                'name' => 'Motul Asia Pacific',
                'email' => 'orders@motul-ap.com',
                'phone' => '+63 2 8888 1234',
                'address' => '45 Makati Ave, Makati City, Metro Manila 1226',
                'contact_person' => 'Ana Santos',
                'notes' => 'Lubricants and fluids supplier. Ships from local warehouse, 2-3 day lead time.',
                'is_active' => true,
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }
}
