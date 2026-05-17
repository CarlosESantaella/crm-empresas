<?php

namespace App\Enums;

enum CompanyStatus: string
{
    case NoContactado = 'no_contactado';
    case EnProceso = 'en_proceso';
    case Contactado = 'contactado';

    public function label(): string
    {
        return match ($this) {
            self::NoContactado => 'No contactado',
            self::EnProceso => 'En proceso',
            self::Contactado => 'Contactado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::NoContactado => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
            self::EnProceso => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
            self::Contactado => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
        };
    }
}
