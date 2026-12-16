<?php

namespace Modules\Weather\Enums;

enum TrafficLevel: string
{
    case Lancar = 'lancar';
    case Sedang = 'sedang';
    case Padat = 'padat';

    /**
     * Map traffic level to the client indicator color.
     */
    public function color(): string
    {
        return match ($this) {
            self::Lancar => 'green',
            self::Sedang => 'yellow',
            self::Padat => 'red',
        };
    }
}
