<?php

namespace App\Services\Import\Enums;

enum RowOutcome: string
{
    case Imported = 'imported';       // clean, written, enabled
    case Normalized = 'normalized';   // auto-fixed then written (enabled)
    case Quarantined = 'quarantined'; // written but disabled / for-check
    case Rejected = 'rejected';       // not written (invalid or dropped duplicate)
}
