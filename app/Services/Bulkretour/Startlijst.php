<?php

namespace App\Services\Bulkretour;


/** De papieren bulklijsten van expeditie (aug 2026) — dezelfde startlijst als de oude app. */
class Startlijst
{
    public const PROJECTEN = [
        ['S-haak', '81942'], ['Slangenvangers', '79354'], ['Slangenvangers', '79355'],
        ['Bok voor kabelprotectie', '12836'], ['Kabelprotectie 5-goots', '12917'],
        ['Kabelprotectie 2-goots', null], ['Houder brandblusser', '14568'],
        ['Klemband 300mm', '14680'], ['150mm afzuigslang', '11337'],
        ['200mm afzuigslang', null], ['300mm afzuigslang', '11343'],
        ['Gitterbox zonder nummer', '81725'], ['Europallet', '81719'],
        ['Palletrand', '60088'], ['Statief voor schijnwerpers', '12506'],
        ['T-stuk camlock', '82938'], ['Brandstofslang 3/8', '82106'],
        ['Brandstofslang 1/2', '82107'], ['Brandstofslang 3/4', '82108'],
        ['Camlock terugslagklep', '86597'], ['Kabelprotectie XL 4-goots', '75111'],
        ['T-stukken 3/4 met kraan', null], ['T-stuk 2" camlock m-m-f', null],
        ['Terugslagklep 2" camlock', null], ['Blindstop 2" camlock', null],
        ['T-stuk 2" camlock m-f-f', null], ['T-stukken 3/4 zonder kraan', null],
        ['Verloop 3/4 klauw => Shell klauwkoppeling', null],
        ['Kabelophangstok', null], ['Gasfles statiegeld', null],
        ['Bouwhek zonder zeil (incl. 1x klem, 1x voet)', null],
    ];

    public static function meszekeringen(): array
    {
        $uit = [];
        $nr = 79458;
        foreach (['NH3' => ['63A', '80A', '100A', '125A', '160A', '200A', '224A', '250A', '300A', '335A', '400A', '500A', '630A'],
            'NH00' => ['2A', '6A', '10A', '16A', '20A', '25A', '32A', '35A', '50A', '63A', '80A', '100A', '125A', '160A']] as $type => $waarden) {
            foreach ($waarden as $w) {
                $uit[] = ["Meszekeringen {$type} {$w}", (string) $nr++];
            }
        }

        return $uit;
    }
}
