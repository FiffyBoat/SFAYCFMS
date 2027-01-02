<?php

namespace App\Support;

use App\Actions\VerifyPayment;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Throwable;

class CsvImportService
{
    /**
     * @return array{imported: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importMembers(string $rawCsv): array
    {
        $rows = $this->parseRows($rawCsv);
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $rowIndex => $row) {
            $lineNo = $rowIndex + 2;
            $membershipNo = trim((string) ($row['membership_no'] ?? $row['member_no'] ?? $row['member_id'] ?? ''));
            $firstName = trim((string) ($row['first_name'] ?? ''));
            $lastName = trim((string) ($row['last_name'] ?? ''));

            if ($membershipNo === '' || $firstName === '' || $lastName === '') {
                $skipped++;
                $errors[] = "Row {$lineNo}: membership_no, first_name, and last_name are required.";

                continue;
            }

            $status = strtolower(trim((string) ($row['status'] ?? 'active')));
            if (! in_array($status, ['active', 'inactive', 'alumni', 'suspended'], true)) {
                $status = 'active';
            }

            $dateJoinedRaw = trim((string) ($row['date_joined'] ?? ''));
            $dateJoined = $this->parseDate($dateJoinedRaw) ?? CarbonImmutable::now()->toDateString();

            $phone = trim((string) ($row['phone'] ?? '')) ?: null;
            $email = trim((string) ($row['email'] ?? '')) ?: null;
            $emergency = trim((string) ($row['emergency_contact'] ?? '')) ?: null;

            $existing = Member::query()->where('membership_no', $membershipNo)->first();

            if ($existing !== null) {
                $existing->update([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'phone' => $phone ?? $existing->phone,
                    'email' => $email ?? $existing->email,
                    'date_joined' => $dateJoinedRaw !== '' ? $dateJoined : $existing->date_joined,
                    'status' => $status,
                    'emergency_contact' => $emergency ?? $existing->emergency_contact,
                ]);
                $updated++;
            } else {
                Member::query()->create([
                    'membership_no' => $membershipNo,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'phone' => $phone,
                    'email' => $email,
                    'date_joined' => $dateJoined,
                    'status' => $status,
                    'emergency_contact' => $emergency,
                ]);
                $imported++;
            }
        }

        return compact('imported', 'updated', 'skipped', 'errors');
    }

    /**
     * @return array{imported: int, verified: int, skipped: int, errors: array<int, string>}
     */
    public function importPayments(
        string $rawCsv,
        User $actor,
        bool $verifyAndAllocate = true,
        bool $isHistorical = true,
    ): array {
        $rows = $this->parseRows($rawCsv);
        $imported = 0;
        $verified = 0;
        $skipped = 0;
        $errors = [];
        $verifyAction = app(VerifyPayment::class);

        foreach ($rows as $rowIndex => $row) {
            $lineNo = $rowIndex + 2;
            $membershipNo = trim((string) ($row['membership_no'] ?? $row['member_no'] ?? $row['member_id'] ?? ''));
            $amountRaw = str_replace([',', 'GH₵', 'GHS', ' '], '', (string) ($row['amount'] ?? ''));
            $amount = is_numeric($amountRaw) ? round((float) $amountRaw, 2) : 0.0;
            $paymentDate = $this->parseDate(trim((string) ($row['payment_date'] ?? $row['date'] ?? '')));

            if ($membershipNo === '' || $amount <= 0 || $paymentDate === null) {
                $skipped++;
                $errors[] = "Row {$lineNo}: valid membership_no, payment_date, and positive amount are required.";

                continue;
            }

            $member = Member::query()
                ->whereRaw('LOWER(membership_no) = ?', [strtolower($membershipNo)])
                ->first();

            if ($member === null) {
                $skipped++;
                $errors[] = "Row {$lineNo}: member [{$membershipNo}] not found.";

                continue;
            }

            $methodRaw = strtolower(trim((string) ($row['method'] ?? 'cash')));
            $method = in_array($methodRaw, ['momo', 'mobile money', 'mobile_money'], true) ? 'momo' : 'cash';
            $reference = trim((string) ($row['reference'] ?? '')) ?: null;

            if ($reference !== null && Payment::query()->where('reference', $reference)->exists()) {
                $skipped++;
                $errors[] = "Row {$lineNo}: duplicate reference [{$reference}] skipped.";

                continue;
            }

            $payment = Payment::query()->create([
                'member_id' => $member->getKey(),
                'payment_date' => $paymentDate,
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'recorded_by' => $actor->getKey(),
                'status' => 'pending',
                'is_historical' => $isHistorical,
            ]);
            $imported++;

            if ($verifyAndAllocate && $actor->can('payments.verify')) {
                $verifyAction->handle($payment, $actor, true);
                $verified++;
            }
        }

        return compact('imported', 'verified', 'skipped', 'errors');
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function parseRows(string $rawCsv): array
    {
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', trim($rawCsv)) ?? '';
        if ($clean === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $clean) ?: [];
        $lines = array_values(array_filter($lines, fn (string $line): bool => trim($line) !== ''));

        if (count($lines) < 2) {
            return [];
        }

        $firstLine = $lines[0];
        $delimiter = substr_count($firstLine, "\t") > substr_count($firstLine, ',') ? "\t" : ',';
        $headers = array_map(
            fn (?string $header): string => strtolower(str_replace([' ', '-'], '_', trim((string) $header))),
            str_getcsv($firstLine, $delimiter, '"', '\\'),
        );

        $parsed = [];

        foreach (array_slice($lines, 1) as $line) {
            $values = str_getcsv($line, $delimiter, '"', '\\');
            if ($values === [null]) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $idx => $key) {
                if ($key !== '') {
                    $assoc[$key] = trim((string) ($values[$idx] ?? ''));
                }
            }

            if ($assoc !== []) {
                $parsed[] = $assoc;
            }
        }

        return $parsed;
    }

    private function parseDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y', 'Y/m/d'] as $format) {
            try {
                $dt = CarbonImmutable::createFromFormat($format, $value);
                if ($dt !== false) {
                    return $dt->toDateString();
                }
            } catch (Throwable) {
            }
        }

        try {
            return CarbonImmutable::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}
