<?php

declare(strict_types=1);

namespace App\Enums;

enum AgreementStatus: string
{
    case NotContacted = 'not_contacted';
    case InitialContact = 'initial_contact';
    case Negotiating = 'negotiating';
    case AgreementReached = 'agreement_reached';
    case NoAgreement = 'no_agreement';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::NotContacted => 'Não acionado',
            self::InitialContact => 'Contato inicial',
            self::Negotiating => 'Em negociação',
            self::AgreementReached => 'Acordo realizado',
            self::NoAgreement => 'Sem acordo',
            self::Finished => 'Processo finalizado',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
