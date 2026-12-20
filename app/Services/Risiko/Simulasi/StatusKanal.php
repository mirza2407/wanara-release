<?php

declare(strict_types=1);

namespace App\Services\Risiko\Simulasi;

/** Delivery semantics only. No remote transport or public receipt handler is installed. */
enum StatusKanal: string
{
    case Simulation = 'simulation';
    case Withheld = 'withheld';
    case Queued = 'queued';
    case ProviderAccepted = 'provider_accepted';
    case Failed = 'failed';
    case Delivered = 'delivered';

    /** Only for separately authenticated evidence. A provider ID alone never proves receipt. */
    public static function bukti(?string $acceptedId, ?string $verifiedReceiptFor): self
    {
        if (trim((string) $acceptedId) === '') {
            return self::Withheld;
        }

        return $verifiedReceiptFor === $acceptedId ? self::Delivered : self::ProviderAccepted;
    }
}
