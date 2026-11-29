<?php

namespace Database\Seeders;

use App\Models\Firehouse;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $firehouse = Firehouse::first();
        $now = Carbon::now();

        DB::table('announcements')->insert([
            [
                'firehouse_id' => $firehouse->id,
                'author_user_id' => 4, // Piotr Wiśniewski (Naczelnik)
                'title' => 'Walne Zebranie Sprawozdawcze OSP Gdynia',
                'content' => 'Zarząd OSP zaprasza wszystkich druhów na Walne Zebranie Sprawozdawcze w najbliższą sobotę o godz. 17:00 w świetlicy remizy. Obecność obowiązkowa w umundurowaniu wyjściowym.',
                'is_pinned' => true,
                'created_at' => $now->copy()->subDays(10),
                'updated_at' => $now->copy()->subDays(10),
            ],
            [
                'firehouse_id' => $firehouse->id,
                'author_user_id' => 2, // Jan Kowalski (Administrator)
                'title' => 'Nowy system powiadamiania mobilnego — sprawdź gotowość',
                'content' => 'Uruchomiliśmy nową aplikację mobilną OSP. Prosimy wszystkich członków JOT o zalogowanie się i bieżące aktualizowanie swojego statusu gotowości bojowej.',
                'is_pinned' => false,
                'created_at' => $now->copy()->subDays(7),
                'updated_at' => $now->copy()->subDays(7),
            ],
            [
                'firehouse_id' => $firehouse->id,
                'author_user_id' => 4, // Piotr Wiśniewski (Naczelnik)
                'title' => 'Zbiórka gospodarcza i konserwacja sprzętu',
                'content' => 'W czwartek o 18:00 planujemy przegląd armatury na GBA 339[G]41, uzupełnienie sorbentu oraz porządki w boksie garażowym. Prosimy kierowców o sprawdzenie płynów i rozruchu motopompy.',
                'is_pinned' => false,
                'created_at' => $now->copy()->subDays(3),
                'updated_at' => $now->copy()->subDays(3),
            ],
            [
                'firehouse_id' => $firehouse->id,
                'author_user_id' => 4, // Piotr Wiśniewski (Naczelnik)
                'title' => 'Terminy recertyfikacji KPP i badań okresowych',
                'content' => 'Osoby, którym w ciągu najbliższych 30 dni kończą się badania lekarskie lub kurs KPP, proszone są o kontakt z Naczelnikiem w celu pobrania skierowania.',
                'is_pinned' => false,
                'created_at' => $now->copy()->subHours(5),
                'updated_at' => $now->copy()->subHours(5),
            ],
        ]);
    }
}
