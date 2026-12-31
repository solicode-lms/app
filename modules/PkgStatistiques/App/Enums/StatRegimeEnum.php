<?php

namespace Modules\PkgStatistiques\App\Enums;

/**
 * Les 4 régimes officiels de calcul des statistiques SoliLMS.
 */
enum StatRegimeEnum: string
{
    case JIT = 'jit';
    case CACHE_COURT = 'cache_court';
    case CALCULE_UNE_SEULE_FOIS = 'calcule_une_seule_fois';
    case CACHE_LONG_ASYNC = 'cache_long_async';

    public function label(): string
    {
        return match ($this) {
            self::JIT => 'Temps réel (JIT)',
            self::CACHE_COURT => 'Cache court périmètre',
            self::CALCULE_UNE_SEULE_FOIS => 'Calculé une seule fois',
            self::CACHE_LONG_ASYNC => 'Agrégation centre (cache long)',
        };
    }

    public function defaultTtlSeconds(): int
    {
        return match ($this) {
            self::JIT => 0,
            self::CACHE_COURT => 90,
            self::CALCULE_UNE_SEULE_FOIS => 86400,
            self::CACHE_LONG_ASYNC => 600,
        };
    }
}
