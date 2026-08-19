<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\progress;
use function Laravel\Prompts\warning;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Attributes\Description;
use SplFileObject;

#[Signature('stripe:mock-csv {--lines=100000 : Quantity of lines to generate} {--error-rate=0 : % of errors (ex: 5 to 5%)}')]
#[Description('Generates a giant CSV file with mocked Stripe data using Laravel Prompts')]
class GenerateStripeMockCsv extends Command
{

    public function handle(): void
    {
        $lines = (int) $this->option('lines');
        $errorRate = (int) $this->option('error-rate');
        $now = now()->format('YmdHis');
        $path = storage_path("app/{$now}_stripe_mock_massive_{$lines}_lines_{$errorRate}_error.csv");
        
        $file = new SplFileObject($path, 'w');

        $statuses = ['succeeded', 'available', 'pending', 'failed', 'canceled'];
        $types = ['charge', 'payment', 'refund', 'adjustment', 'payout', 'transfer', 'stripe_fee', 'network_cost', 'reserve_transaction'];
        $currencies = ['usd', 'brl', 'eur'];
        $brands = ['Visa', 'Mastercard', 'Amex', 'Discover', ''];
        $countries = ['US', 'BR', 'PT', 'ES', ''];

        $file->fputcsv([
            'id', 'Customer Email', 'Amount', 'Fee', 'Net', 'Currency', 
            'Type', 'Status', 'Created (UTC)', 'Customer ID', 
            'Description', 'Card Brand', 'Card Country'
        ]);

        info("Generating {$lines} lines.");
        note("Destiny: {$path}");

        if ($errorRate > 0) {
            warning("⚠️ WARNING: Injecting dirty data! About {$errorRate}% of the lines will have intentional errors.");
        }

        $progress = progress(label: 'Writting lines on CSV...', steps: $lines);
        $progress->start();

        for ($i = 1; $i <= $lines; $i++) {
            $type = $types[array_rand($types)];
            $isNegative = in_array($type, ['refund', 'payout', 'transfer', 'adjustment', 'stripe_fee', 'network_cost'], true);
            
            $amountBase = random_int(1000, 50000) / 100;
            $feeBase = random_int(0, 10) > 3 ? (random_int(50, 300) / 100) : 0; 
            
            if ($isNegative) {
                $amountBase *= -1;
                $feeBase = 0; 
            }
            
            $netBase = $amountBase - $feeBase;

            // perfect line
            $row = [
                'txn_' . Str::random(24),                             // 0: id
                "cliente{$i}@teste.com",                              // 1: Customer Email
                number_format($amountBase, 2, '.', ''),               // 2: Amount
                number_format($feeBase, 2, '.', ''),                  // 3: Fee
                number_format($netBase, 2, '.', ''),                  // 4: Net
                $currencies[array_rand($currencies)],                 // 5: Currency
                $type,                                                // 6: Type
                $statuses[array_rand($statuses)],                     // 7: Status
                now()->subMinutes(random_int(1, 500000))->format('Y-m-d H:i:s'), // 8: Created
                'cus_' . Str::random(14),                             // 9: Customer ID
                "Produto/Serviço Mock {$i}",                          // 10: Description
                $brands[array_rand($brands)],                         // 11: Card Brand
                $countries[array_rand($countries)]                    // 12: Card Country
            ];

            // Error rate
            if ($errorRate > 0 && random_int(1, 100) <= $errorRate) {
                $errorType = random_int(1, 4);
                
                match ($errorType) {
                    1 => $row[7] = 'not_mapped_status',      // TransactionStatus error
                    2 => $row[6] = 'not_mapped_type',        // TransactionType error
                    3 => $row[2] = '1.200,XX',               // error on money format
                    4 => $row[0] = '',                       // without id
                };
            }

            $file->fputcsv($row);
            $progress->advance();
        }

        $progress->finish();
        $file = null; 

        info('✅ Mocked file successfully created! If you configured errors, check your importer logs.');

    }
}