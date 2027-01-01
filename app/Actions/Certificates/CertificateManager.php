<?php

namespace App\Actions\Certificates;

use App\Enums\CertificateStatus;
use App\Exceptions\CertificateCodeException;
use App\Models\Certificates\Certificate;
use App\Models\Certificates\CertificateAlias;
use App\Models\Certificates\CertificateField;
use App\Models\User;
use App\Support\Certificates\CertificateCode;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All certificate writes (admin screens and CSV import) go through here, so
 * code rules, permissions and the audit log are applied in one place.
 */
class CertificateManager
{
    /**
     * @param  array{details?: array, reference?: ?string, report_media_id?: ?int, image_media_id?: ?int, report_public?: bool, terms?: ?string, internal_notes?: ?string}  $data
     * @param  string|null  $existingCode  the code from the file name / entered by staff; never generated
     */
    public function create(User $actor, array $data, ?CarbonInterface $issueDate = null, ?string $existingCode = null, ?int $importRunId = null): Certificate
    {
        if ($actor->cannot('create', Certificate::class)) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $data, $issueDate, $existingCode, $importRunId) {
            if (filled($existingCode)) {
                // The name is the ID, in any format, kept exactly as given.
                $code = CertificateCode::validateName($existingCode);
                $parsed = CertificateCode::isValid($code) ? CertificateCode::parse($code) : null;
                $date = $parsed['date'] ?? $issueDate ?? now();
                $sequence = $parsed['sequence'] ?? 0;

                if ($parsed && $issueDate && ! $issueDate->isSameDay($date)) {
                    throw new CertificateCodeException("The code {$code} is dated ".$date->format('d M Y').', which does not match the issue date '.$issueDate->format('d M Y').'.');
                }
                if (CertificateCode::isTaken($code)) {
                    throw new CertificateCodeException("The code {$code} is already used.");
                }

                CertificateCode::registerExisting($code);
            } else {
                throw new CertificateCodeException('The file name is the certificate ID. Upload the file with its ID as the file name. Codes are never generated or renamed by the website.');
            }

            $certificate = new Certificate;
            $certificate->forceFill([
                ...$this->clean($data),
                'code' => $code,
                'issue_date' => $date->format('Y-m-d'),
                'sequence' => $sequence,
                'status' => CertificateStatus::Draft,
                'import_run_id' => $importRunId,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ])->save();

            return $certificate;
        });
    }

    public function update(User $actor, Certificate $certificate, array $data): Certificate
    {
        if ($actor->cannot('update', $certificate)) {
            throw new AuthorizationException;
        }

        $certificate->forceFill([...$this->clean($data, $certificate), 'updated_by' => $actor->id])->save();

        return $certificate;
    }

    public function publish(User $actor, Certificate $certificate): Certificate
    {
        $this->authorizePublish($actor, $certificate);

        if (empty($certificate->publicDetails()) && ! $certificate->report_media_id) {
            throw ValidationException::withMessages(['details' => 'Add at least one public detail or a report file before publishing.']);
        }

        return $this->setStatus($actor, $certificate, CertificateStatus::Published, 'published', 'Certificate published');
    }

    public function unpublish(User $actor, Certificate $certificate): Certificate
    {
        $this->authorizePublish($actor, $certificate);

        return $this->setStatus($actor, $certificate, CertificateStatus::Draft, 'unpublished', 'Certificate unpublished');
    }

    public function archive(User $actor, Certificate $certificate): Certificate
    {
        $this->authorizePublish($actor, $certificate);

        return $this->setStatus($actor, $certificate, CertificateStatus::Archived, 'archived', 'Certificate archived');
    }

    /**
     * A manager without delete rights asks for deletion: the certificate is
     * unpublished at once and marked, so an Admin can delete it for real or
     * publish it again. It is never deleted here.
     */
    public function requestDeletion(User $actor, Certificate $certificate): Certificate
    {
        if ($actor->cannot('requestDelete', $certificate)) {
            throw new AuthorizationException('You do not have permission to request certificate deletion.');
        }

        $certificate->forceFill([
            'status' => CertificateStatus::Draft,
            'deletion_requested_at' => now(),
            'deletion_requested_by' => $actor->id,
            'updated_by' => $actor->id,
        ])->save();

        activity('certificates')->performedOn($certificate)->causedBy($actor)->event('deletion_requested')
            ->withProperties(['code' => $certificate->code])
            ->log("Deletion requested (unpublished for Admin review): {$certificate->code}");

        return $certificate;
    }

    /**
     * Give a certificate a new code. The old code becomes an alias so links and
     * QR codes printed with it keep working.
     */
    public function changeCode(User $actor, Certificate $certificate, string $newCode, string $reason): Certificate
    {
        if ($actor->cannot('changeCode', $certificate)) {
            throw new AuthorizationException;
        }

        $newCode = CertificateCode::validateName($newCode);
        $parsed = CertificateCode::isValid($newCode) ? CertificateCode::parse($newCode) : null;
        $date = $parsed['date'] ?? $certificate->issue_date;
        $sequence = $parsed['sequence'] ?? 0;

        if (CertificateCode::isTaken($newCode)) {
            throw new CertificateCodeException("The code {$newCode} is already used.");
        }

        return DB::transaction(function () use ($actor, $certificate, $newCode, $date, $sequence, $reason) {
            $old = $certificate->code;

            CertificateAlias::create(['alias' => $old, 'certificate_id' => $certificate->id, 'reason' => $reason]);
            CertificateCode::registerExisting($newCode);

            $certificate->forceFill([
                'code' => $newCode,
                'issue_date' => $date->format('Y-m-d'),
                'sequence' => $sequence,
                'updated_by' => $actor->id,
            ])->save();

            activity('certificates')->performedOn($certificate)->causedBy($actor)->event('code_changed')
                ->withProperties(['old' => $old, 'new' => $newCode, 'reason' => $reason])
                ->log("Code changed from {$old} to {$newCode}");

            return $certificate;
        });
    }

    /** Keep only known fields; trim; validate numbers. */
    public function clean(array $data, ?Certificate $existing = null): array
    {
        $clean = [];

        if (array_key_exists('details', $data)) {
            $fields = CertificateField::all()->keyBy('key');
            $details = $existing?->details ?? [];
            $errors = [];

            foreach ((array) $data['details'] as $key => $value) {
                $field = $fields->get($key);
                if (! $field) {
                    continue;
                }

                $value = is_string($value) ? trim($value) : $value;
                if ($value === '' || $value === null) {
                    unset($details[$key]);

                    continue;
                }

                $value = (string) $value;
                if ($field->type === 'number' && ! is_numeric(str_replace(',', '', $value))) {
                    $errors["details.{$key}"] = "{$field->label} must be a number.";
                }
                if (mb_strlen($value) > ($field->type === 'textarea' ? 2000 : 255)) {
                    $errors["details.{$key}"] = "{$field->label} is too long.";
                }

                $details[$key] = $field->type === 'number' ? str_replace(',', '', $value) : $value;
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $clean['details'] = $details;
        }

        foreach (['reference', 'report_media_id', 'image_media_id', 'report_public', 'terms', 'internal_notes'] as $key) {
            if (array_key_exists($key, $data)) {
                $value = is_string($data[$key]) ? trim($data[$key]) : $data[$key];
                $clean[$key] = ($value === '' || $value === null) ? null : $value; // keep "0"
            }
        }

        if (array_key_exists('report_public', $clean)) {
            $clean['report_public'] = (bool) $clean['report_public'];
        }

        if (isset($clean['terms']) && mb_strlen($clean['terms']) > 2000) {
            throw ValidationException::withMessages(['terms' => 'Terms & Conditions must be 2000 characters or fewer.']);
        }

        return $clean;
    }

    private function authorizePublish(User $actor, Certificate $certificate): void
    {
        if ($actor->cannot('publish', $certificate)) {
            throw new AuthorizationException('You do not have permission to publish certificates.');
        }
    }

    private function setStatus(User $actor, Certificate $certificate, CertificateStatus $status, string $event, string $message): Certificate
    {
        $certificate->forceFill([
            'status' => $status,
            'published_at' => $status === CertificateStatus::Published ? ($certificate->published_at ?? now()) : $certificate->published_at,
            // Publishing again answers a deletion request: the mark clears.
            'deletion_requested_at' => $status === CertificateStatus::Published ? null : $certificate->deletion_requested_at,
            'deletion_requested_by' => $status === CertificateStatus::Published ? null : $certificate->deletion_requested_by,
            'updated_by' => $actor->id,
        ])->save();

        activity('certificates')->performedOn($certificate)->causedBy($actor)->event($event)->log("{$message}: {$certificate->code}");

        return $certificate;
    }
}
