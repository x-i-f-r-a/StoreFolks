<?php

namespace App\Services\Imports;

use App\Models\Customer;
use App\Services\Csv\CsvReader;
use Illuminate\Support\Str;

/**
 * Imports customers from a Shopify-style customers CSV. Matches existing
 * customers by email, then by phone, and updates them.
 */
class CustomerImporter
{
    /** GST state codes and common abbreviations to full state names. */
    private const STATE_CODES = [
        'AN' => 'Andaman and Nicobar Islands', 'AP' => 'Andhra Pradesh', 'AR' => 'Arunachal Pradesh', 'AS' => 'Assam',
        'BR' => 'Bihar', 'CH' => 'Chandigarh', 'CG' => 'Chhattisgarh', 'CT' => 'Chhattisgarh', 'DN' => 'Dadra and Nagar Haveli and Daman and Diu',
        'DD' => 'Dadra and Nagar Haveli and Daman and Diu', 'DL' => 'Delhi', 'GA' => 'Goa', 'GJ' => 'Gujarat', 'HR' => 'Haryana',
        'HP' => 'Himachal Pradesh', 'JK' => 'Jammu and Kashmir', 'JH' => 'Jharkhand', 'KA' => 'Karnataka', 'KL' => 'Kerala',
        'LA' => 'Ladakh', 'LD' => 'Lakshadweep', 'MP' => 'Madhya Pradesh', 'MH' => 'Maharashtra', 'MN' => 'Manipur',
        'ML' => 'Meghalaya', 'MZ' => 'Mizoram', 'NL' => 'Nagaland', 'OR' => 'Odisha', 'OD' => 'Odisha', 'PY' => 'Puducherry',
        'PB' => 'Punjab', 'RJ' => 'Rajasthan', 'SK' => 'Sikkim', 'TN' => 'Tamil Nadu', 'TG' => 'Telangana', 'TS' => 'Telangana',
        'TR' => 'Tripura', 'UP' => 'Uttar Pradesh', 'UK' => 'Uttarakhand', 'UT' => 'Uttarakhand', 'WB' => 'West Bengal',
    ];

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    public function import(array $rows, bool $updateExisting = true): ImportResult
    {
        $result = new ImportResult;

        foreach ($rows as $line => $row) {
            $email = Str::lower(CsvReader::pick($row, 'email'));
            $email = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
            $phone = $this->phone(CsvReader::pick($row, 'phone', 'defaultaddressphone', 'mobile'));

            if (CsvReader::pick($row, 'phone') !== '' && $phone === null) {
                $result->warn("Row {$line}: phone number is not a valid Indian mobile, ignored.");
            }

            $first = CsvReader::pick($row, 'firstname');
            $last = CsvReader::pick($row, 'lastname') ?: null;

            if ($first === '' && $email === null && $phone === null) {
                $result->error("Row {$line}: needs a name, email or phone.");

                continue;
            }

            $first = $first !== '' ? $first : ($email ? Str::before($email, '@') : "Customer {$phone}");

            $customer = ($email ? Customer::query()->where('email', $email)->first() : null)
                ?? ($phone ? Customer::query()->where('phone', $phone)->first() : null);

            if ($customer && ! $updateExisting) {
                $result->skipped++;

                continue;
            }

            $marketing = in_array(strtolower(CsvReader::pick($row, 'acceptsemailmarketing', 'acceptsmarketing')), ['yes', 'true', '1'], true);

            $attributes = [
                'first_name' => $first,
                'last_name' => $last,
                'email' => $email,
                'phone' => $phone,
                'accepts_marketing' => $marketing,
                'tags' => array_values(array_filter(array_map('trim', explode(',', CsvReader::pick($row, 'tags'))))),
                'notes' => CsvReader::pick($row, 'note', 'notes') ?: null,
            ];

            if ($customer) {
                $customer->update(array_filter($attributes, fn ($v, $k) => $k === 'accepts_marketing' || ! blank($v), ARRAY_FILTER_USE_BOTH));
                $result->updated++;
            } else {
                $customer = Customer::create($attributes);
                $result->created++;
            }

            $this->address($customer, $row, $line, $result);
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $row
     */
    private function address(Customer $customer, array $row, int $line, ImportResult $result): void
    {
        $line1 = CsvReader::pick($row, 'address1', 'defaultaddressaddress1');

        if ($line1 === '') {
            return;
        }

        $zip = preg_replace('/\D/', '', CsvReader::pick($row, 'zip', 'defaultaddresszip', 'pincode', 'postalcode'));
        $state = $this->state(CsvReader::pick($row, 'province', 'provincecode', 'defaultaddressprovince', 'defaultaddressprovincecode', 'state'));

        if (! preg_match('/^[1-9]\d{5}$/', (string) $zip) || $state === null) {
            $result->warn("Row {$line}: address skipped, it needs a valid 6-digit PIN code and Indian state.");

            return;
        }

        $customer->addresses()->updateOrCreate(['is_default' => true], [
            'name' => $customer->full_name,
            'phone' => $customer->phone,
            'line1' => $line1,
            'line2' => CsvReader::pick($row, 'address2', 'defaultaddressaddress2') ?: null,
            'city' => CsvReader::pick($row, 'city', 'defaultaddresscity') ?: '-',
            'state' => $state,
            'pincode' => $zip,
        ]);
    }

    private function phone(string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', $raw);

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : null;
    }

    private function state(string $raw): ?string
    {
        $raw = trim($raw);

        if ($raw === '') {
            return null;
        }

        if (isset(self::STATE_CODES[strtoupper($raw)])) {
            return self::STATE_CODES[strtoupper($raw)];
        }

        foreach (config('storefolks.states') as $state) {
            if (strcasecmp($state, $raw) === 0) {
                return $state;
            }
        }

        return null;
    }
}
