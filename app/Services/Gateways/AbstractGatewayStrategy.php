<?php

namespace App\Services\Gateways;

use Exception;
use InvalidArgumentException;
use App\Enums\GatewayType;
use App\Models\Customer;

abstract class AbstractGatewayStrategy
{

    protected array $customersCache = [];

    abstract protected function getRequiredHeaders(): array;
    abstract protected function getRequiredColumns(): array;
    abstract protected function getGatewayType(): GatewayType;

    public function validateHeaders(array $headers): void
    {
        $required = $this->getRequiredHeaders();

        $missingHeaders = array_diff($required, $headers);

        if (!empty($missingHeaders)) {
            $missingList = implode(', ', $missingHeaders);
            throw new InvalidArgumentException(
                "The file is incomplete. The following columns are missing: {$missingList}"
            );
        }
    }

    protected function validateRow(array $row): void
    {
        $required = $this->getRequiredColumns();

        foreach($required as $column){
            if(empty($row[$column])){
                throw new Exception("Column {$column} is required for this Gateway!");
            }
        }
    }

    protected function convertToCents(mixed $amount): int
    {

        if (empty($amount)) {
            return 0;
        }

        $amount = (string) $amount;

        //keeps dot, comma and minus
        $amount = preg_replace('/[^\d\.\,\-]/', '', $amount);

        // string has comma AND dot
        if (str_contains($amount, '.') && str_contains($amount, ',')) {
            $lastDot = strrpos($amount, '.');
            $lastComma = strrpos($amount, ',');

            if ($lastComma > $lastDot) {
                // Brazilian format 0.000,00
                $amount = str_replace('.', '', $amount); // remove dot -> 0000,00
                $amount = str_replace(',', '.', $amount); // replace comma -> dot -> 0000.00
            } else {
                // american format 0,000.00
                $amount = str_replace(',', '', $amount); // remove comma -> 0000.00
            }
        } 
        // only comma
        else {
            // decimal brazilian format, replace comma to dot
            $amount = str_replace(',', '.', $amount);
        }

        return (int) bcmul($amount, 100, 0);
    } 

    public function preload(array $chunk): void
    {
        $emailColumn = $this->getGatewayType()->getCustomerEmailColumn();
        
        $emails = collect($chunk)
            ->pluck($emailColumn)
            ->filter()
            ->unique()
            ->toArray();

        if (empty($emails)) {
            return;
        }

        $this->customersCache = Customer::whereIn('email', $emails, 'and', false)
            ->pluck('id', 'email')
            ->toArray();

        $missingEmails = array_diff($emails, array_keys($this->customersCache));

        if (!empty($missingEmails)) {
            $newCustomers = array_map(fn($email) => [
                'email'      => $email,
                'name'       => 'Imported Client',
                'created_at' => now(),
                'updated_at' => now(),
            ], $missingEmails);

            Customer::insertOrIgnore($newCustomers);

            $this->customersCache = Customer::whereIn('email', $emails, 'and', false)
                ->pluck('id', 'email')
                ->toArray();
        }
    }

    protected function getCustomerId(array $row): ?int
    {
        $emailColumn = $this->getGatewayType()->getCustomerEmailColumn();
        $email = $row[$emailColumn] ?? null;
        
        return $this->customersCache[$email] ?? null;
    }


}
