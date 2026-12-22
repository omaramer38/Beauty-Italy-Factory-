<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $clients = [
            [
                'code' => 'CUST-SEPHORA',
                'name' => 'Sephora Milano Flagship',
                'brand_name' => 'Sephora Collection Italia',
                'customer_type' => 'Retail Chain',
                'contact_person' => 'Giulia Ferraro',
                'phone' => '+39 02 7788 1200',
                'email' => 'purchasing@sephora-it.example',
                'address' => 'Corso Vittorio Emanuele II 24, 20122 Milano (MI), Italy',
                'tax_number' => 'IT03491820961',
                'payment_terms' => 'Net 30 Days',
                'status' => 'Active',
                'notes' => 'Key retail & private-label skincare partner.',
            ],
            [
                'code' => 'CUST-DOUGLAS',
                'name' => 'Douglas Italia Retail',
                'brand_name' => 'Douglas Naturals PL',
                'customer_type' => 'Private Label Brand',
                'contact_person' => 'Lorenzo Conti',
                'phone' => '+39 02 9920 4411',
                'email' => 'orders@douglas-it.example',
                'address' => 'Via Fratelli Castiglioni 8, 20144 Milano (MI), Italy',
                'tax_number' => 'IT08841200159',
                'payment_terms' => '30% Deposit / Balance on Delivery',
                'status' => 'Active',
                'notes' => 'Contract manufacturing partner for Anti-Aging Cream line.',
            ],
            [
                'code' => 'CUST-RINASCENTE',
                'name' => 'La Rinascente Beauty',
                'brand_name' => 'Rinascente Atelier',
                'customer_type' => 'Private Label Brand',
                'contact_person' => 'Valentina De Luca',
                'phone' => '+39 02 8852 1000',
                'email' => 'beauty.supply@rinascente.example',
                'address' => 'Piazza del Duomo, 20121 Milano (MI), Italy',
                'tax_number' => 'IT00891420152',
                'payment_terms' => 'Net 45 Days',
                'status' => 'Active',
                'notes' => 'Exclusive concentrated Vitamin C & Hyaluronic serum line.',
            ],
            [
                'code' => 'CUST-FARMACIA',
                'name' => 'Farmacia Centrale Roma',
                'brand_name' => 'Dermacare Roma',
                'customer_type' => 'Distributor',
                'contact_person' => 'Dr. Andrea Marino',
                'phone' => '+39 06 4880 2230',
                'email' => 'logistica@farmaciacentrale.example',
                'address' => 'Via Nazionale 112, 00184 Roma (RM), Italy',
                'tax_number' => 'IT05129841002',
                'payment_terms' => 'Prepaid / Immediate',
                'status' => 'Active',
                'notes' => 'Pharmacy dermocosmetic distributor across Lazio.',
            ],
        ];

        $custMap = [];
        foreach ($clients as $c) {
            $existing = DB::table('customers')->where('code', $c['code'])->first();
            if ($existing) {
                $custMap[$c['name']] = ['id' => $existing->id, 'brand' => $existing->brand_name];
            } else {
                $c['created_at'] = $now;
                $c['updated_at'] = $now;
                $id = DB::table('customers')->insertGetId($c);
                $custMap[$c['name']] = ['id' => $id, 'brand' => $c['brand_name']];
            }
        }

        // Link existing sales orders to seeded customers & backfill dispatched_qty cleanly
        $orders = DB::table('sales_orders')->get();
        foreach ($orders as $ord) {
            $updates = [];
            if (!$ord->customer_id && isset($custMap[$ord->customer_name])) {
                $updates['customer_id'] = $custMap[$ord->customer_name]['id'];
                $updates['brand_name'] = $custMap[$ord->customer_name]['brand'];
            }
            if ($ord->status === 'Dispatched' && (float)($ord->dispatched_qty ?? 0) === 0.0) {
                $updates['dispatched_qty'] = $ord->quantity;
                if (!DB::table('sales_dispatches')->where('sales_order_id', $ord->id)->exists()) {
                    DB::table('sales_dispatches')->insert([
                        'dispatch_number' => 'DN-' . str_replace('SO-', '', $ord->order_number),
                        'sales_order_id' => $ord->id,
                        'lot_number' => $ord->lot_number ?: 'FG-250415-A',
                        'quantity' => $ord->quantity,
                        'unit' => $ord->unit ?? 'pcs',
                        'dispatched_by' => 'Giulia Romano',
                        'notes' => 'Full order shipment',
                        'dispatched_at' => $ord->dispatched_at ?? $now,
                    ]);
                }
            }
            if (!empty($updates)) {
                $updates['updated_at'] = $now;
                DB::table('sales_orders')->where('id', $ord->id)->update($updates);
            }
        }
    }
}
