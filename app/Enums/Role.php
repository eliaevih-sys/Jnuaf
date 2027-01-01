<?php



namespace App\Enums;



enum Role: string

{

    case Admin = 'admin';

    case Coordinator = 'coordinator';

    case Member = 'member';



    public function label(): string

    {

        return match ($this) {

            self::Admin => 'Bureau de Pilotage',

            self::Coordinator => 'Coordination territoriale',

            self::Member => "Membre du comit\u{e9}",

        };

    }



    public static function options(): array

    {

        return collect(self::cases())

            ->mapWithKeys(fn ($c) => [$c->value => $c->label()])

            ->all();

    }

}

