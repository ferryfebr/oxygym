<?php

namespace Database\Seeders;

use App\Models\Member;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    public function run(): void
    {
        $members = [
            // Gambar 1 — 14/12/2026
            ['2026-12-14', 1, 'Aldo Mental (kurang jelas)', '0853-4876-0315'],
            ['2026-12-14', 2, 'Maysak (kurang jelas)', '0822-1892-5415'],
            ['2026-12-14', 3, 'cahyo (kurang jelas)', null],
            ['2026-12-14', 4, 'Jetli (kurang jelas)', null],
            ['2026-12-14', 5, 'Visto Renadi (kurang jelas)', null],
            ['2026-12-14', 6, 'INA Malik (kurang jelas)', '0822-9670-4414'],
            ['2026-12-14', 7, 'Apriadi', '0821-8906-3039'],
            ['2026-12-14', 8, 'MEGA', null],
            ['2026-12-14', 9, 'Ashari', null],
            ['2026-12-14', 10, 'Fariad (kurang jelas)', null],
            ['2026-12-14', 11, 'Vito Rinaldy', null],
            ['2026-12-14', 12, 'Cahyo', null],
            ['2026-12-14', 13, 'Tei Delian (kurang jelas)', '0823-9587-7341'],
            ['2026-12-14', 14, 'Stella', null],
            ['2026-12-14', 15, 'Karmila', null],
            ['2026-12-14', 16, 'Farida', null],
            ['2026-12-14', 17, 'Novri (kurang jelas)', null],
            ['2026-12-14', 18, 'Fahri (kurang jelas)', null],
            ['2026-12-14', 19, 'Wend (kurang jelas)', null],
            ['2026-12-14', 20, 'Ibu Ang', null],
            ['2026-12-14', 21, 'Arsato (kurang jelas)', null],
            ['2026-12-14', 22, 'Syela', null],
            ['2026-12-14', 25, 'Iren Agus', null],
            ['2026-12-14', 26, '“u” (kurang jelas)', null],
            ['2026-12-14', 27, 'Ulfa', null],
            ['2026-12-14', 28, 'Rani Rohidah (kurang jelas)', null],
            ['2026-12-14', 29, 'Linda', null],
            ['2026-12-14', 30, 'Niken', null],
            ['2026-12-14', 31, 'Koyau (kurang jelas)', null],
            ['2026-12-14', 32, 'Iren', null],
            ['2026-12-14', 33, 'JUSTIN', null],
            ['2026-12-14', 34, 'Lanny', null],
            ['2026-12-14', 35, 'Ht. Amir (kurang jelas)', null],
            ['2026-12-14', 36, 'Rani Rahma', null],
            ['2026-12-14', 37, 'Andi Il (kurang jelas)', null],
            ['2026-12-14', 38, 'Muh. Syahril (kurang jelas)', null],
            ['2026-12-14', 39, 'Anggi', null],
            ['2026-12-14', 40, 'DAVID', null],

            // Gambar 2 — 15/12/2026
            ['2026-12-15', 41, 'Daniel', '0852-9216-8686'],
            ['2026-12-15', 42, 'IDA Lumowa (kurang jelas)', null],
            ['2026-12-15', 43, 'Ka Kai (kurang jelas)', '0858-1637-2121'],
            ['2026-12-15', 44, 'Ko Hanni (kurang jelas)', null],
            ['2026-12-15', 45, 'Ida Lomowa (kurang jelas)', null],
            ['2026-12-15', 46, 'Enda', null],
            ['2026-12-15', 47, 'Asih', null],
            ['2026-12-15', 48, 'HERY', null],
            ['2026-12-15', 49, 'Yana', null],

            // Gambar 3 — lanjutan 15/12/2026 (baris 50–63, nomor 64 dicoret)
            ['2026-12-15', 50, 'Wary (kurang jelas)', null],
            ['2026-12-15', 51, 'Sumarti', null],
            ['2026-12-15', 52, 'Rani Rahma', null],
            ['2026-12-15', 53, 'OLIV', null],
            ['2026-12-15', 54, 'Ana Vermilon', null],
            ['2026-12-15', 55, 'Anisa Syahdu (kurang jelas)', null],
            ['2026-12-15', 56, 'Meri Alit (kurang jelas)', null],
            ['2026-12-15', 57, 'NANI', null],
            ['2026-12-15', 58, 'Jesika (kurang jelas)', null],
            ['2026-12-15', 59, 'EITA (kurang jelas)', null],
            ['2026-12-15', 60, 'Arzang (kurang jelas)', null],
            ['2026-12-15', 61, 'Siti Rizqi', null],
            ['2026-12-15', 62, 'Ariyanti Makale', null],
            ['2026-12-15', 63, 'Iren', null],

            // Gambar 3 — 17/12/2026
            ['2026-12-17', 65, 'Agnes', null],
            ['2026-12-17', 66, 'Omke (kurang jelas)', null],
            ['2026-12-17', 67, 'Hj. Mulia', null],
            ['2026-12-17', 68, 'Nama (kurang jelas)', null],
            ['2026-12-17', 69, 'SEKI', '0877-1364-3531'],
            ['2026-12-17', 70, 'LINE', '0821-3939-3119'],
            ['2026-12-17', 71, 'Uwa (kurang jelas)', '0822-9258-3999'],
            ['2026-12-17', 73, 'NAFA (kurang jelas)', '0858-2304-5906'],

            // Gambar 4 — 19/12/2026
            ['2026-12-19', null, 'Ahmad', '0853-9745-2940'],
            ['2026-12-19', null, 'Ratu Arafal (kurang jelas)', '0858-2304-5906'],
        ];

        foreach ($members as [$date, $rowNumber, $name, $phone]) {
            $displayName = $rowNumber !== null ? "({$rowNumber}) {$name}" : $name;
            $member = Member::firstOrNew(['name' => $displayName]);

            if (! $member->exists) {
                $member->member_code = Member::nextMemberCode();
            }

            $member->fill([
                'phone' => $phone ? preg_replace('/\D+/', '', $phone) : null,
                'joined_at' => $date,
            ])->save();
        }
    }
}
