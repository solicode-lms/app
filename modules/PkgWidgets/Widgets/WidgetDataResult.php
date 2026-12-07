<?php

namespace Modules\PkgWidgets\Widgets;

use Carbon\CarbonInterface;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;

/**
 * Contrat immuable de retour des widgets (`WidgetDataResult`), garantissant les 7 états d'affichage.
 */
class WidgetDataResult
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly WidgetEtatEnum $etat,
        public readonly string $messageEtat,
        public readonly CarbonInterface $derniereMaj,
        public readonly bool $isCacheAncien = false,
        public readonly array $payload = [],
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function disponible(array $payload, ?CarbonInterface $derniereMaj = null, string $messageEtat = ''): self
    {
        return new self(
            etat: WidgetEtatEnum::DISPONIBLE,
            messageEtat: $messageEtat,
            derniereMaj: $derniereMaj ?? now(),
            isCacheAncien: false,
            payload: $payload,
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function aucunEnregistrement(string $messageEtat = '', array $payload = [], ?CarbonInterface $derniereMaj = null): self
    {
        return new self(
            etat: WidgetEtatEnum::AUCUN_ENREGISTREMENT,
            messageEtat: $messageEtat !== '' ? $messageEtat : __('Aucune donnée sur ce périmètre.'),
            derniereMaj: $derniereMaj ?? now(),
            isCacheAncien: false,
            payload: $payload,
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function donneeIncomplete(string $messageEtat, array $payload = [], ?CarbonInterface $derniereMaj = null): self
    {
        return new self(
            etat: WidgetEtatEnum::DONNEE_INCOMPLETE,
            messageEtat: $messageEtat,
            derniereMaj: $derniereMaj ?? now(),
            isCacheAncien: false,
            payload: $payload,
        );
    }

    public static function nonCalculable(string $messageEtat, ?CarbonInterface $derniereMaj = null): self
    {
        return new self(
            etat: WidgetEtatEnum::NON_CALCULABLE,
            messageEtat: $messageEtat,
            derniereMaj: $derniereMaj ?? now(),
            isCacheAncien: false,
            payload: [],
        );
    }

    public static function sourceEnErreur(string $messageEtat, ?CarbonInterface $derniereMaj = null): self
    {
        return new self(
            etat: WidgetEtatEnum::SOURCE_EN_ERREUR,
            messageEtat: $messageEtat,
            derniereMaj: $derniereMaj ?? now(),
            isCacheAncien: false,
            payload: [],
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function donneeAncienne(array $payload, string $messageEtat, ?CarbonInterface $derniereMaj = null): self
    {
        return new self(
            etat: WidgetEtatEnum::DONNEE_ANCIENNE,
            messageEtat: $messageEtat,
            derniereMaj: $derniereMaj ?? now(),
            isCacheAncien: true,
            payload: $payload,
        );
    }

    public static function accesInterdit(string $messageEtat = ''): self
    {
        return new self(
            etat: WidgetEtatEnum::ACCES_INTERDIT,
            messageEtat: $messageEtat !== '' ? $messageEtat : __('Votre rôle ne permet pas d\'accéder à ce widget.'),
            derniereMaj: now(),
            isCacheAncien: false,
            payload: [],
        );
    }

    public function canRenderData(): bool
    {
        if ($this->etat === WidgetEtatEnum::DISPONIBLE || $this->etat === WidgetEtatEnum::DONNEE_ANCIENNE) {
            return true;
        }

        if ($this->etat === WidgetEtatEnum::DONNEE_INCOMPLETE) {
            return !empty($this->payload['rows'])
                || !empty($this->payload['items'])
                || array_key_exists('value', $this->payload);
        }

        return false;
    }
}
