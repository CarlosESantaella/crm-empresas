<?php

namespace App\Enums;

enum PhoneStatus: string
{
    case NoContactado = 'no_contactado';
    case Contactado = 'contactado';

    public function label(): string
    {
        return match ($this) {
            self::NoContactado => 'No contactado',
            self::Contactado => 'Contactado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::NoContactado => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
            self::Contactado => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
        };
    }

    public function opposite(): self
    {
        return match ($this) {
            self::NoContactado => self::Contactado,
            self::Contactado => self::NoContactado,
        };
    }
}
