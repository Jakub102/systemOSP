<?php

use App\Http\Controllers\Api\Admin\AccountController as AdminAccountController;
use App\Http\Controllers\Api\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Api\Admin\EquipmentController as AdminEquipmentController;
use App\Http\Controllers\Api\Admin\EquivalentReportController;
use App\Http\Controllers\Api\Admin\QualificationController as AdminQualificationController;
use App\Http\Controllers\Api\Admin\VehicleController as AdminVehicleController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Auth\UserController;
use App\Http\Controllers\Api\Device\DeviceTokenController;
use App\Http\Controllers\Api\Incident\AlarmController;
use App\Http\Controllers\Api\Incident\CloseIncidentController;
use App\Http\Controllers\Api\Incident\MarkVehicleDepartedController;
use App\Http\Controllers\Api\Invitation\CancellationController as CancelInvitationController;
use App\Http\Controllers\Api\Invitation\IndexController as IndexInvitationController;
use App\Http\Controllers\Api\Invitation\StoreController as StoreInvitationController;
use App\Http\Controllers\Api\Invitation\VerifyController as VerifyInvitationController;
use App\Http\Controllers\Api\Tracker\TrackerController;
use Illuminate\Support\Facades\Route;

// -----------------------------------------------------------------------------
// 1. Trasy publiczne (logowanie, rejestracja, weryfikacja zaproszenia)
// -----------------------------------------------------------------------------
// Logowanie (zwraca token sesji Sanctum + profil; limit 30/min per IP oraz 5/min per email|IP)
Route::post('/login', LoginController::class)->middleware('throttle:login');
// Rejestracja nowego strażaka z użyciem tokenu zaproszenia (transakcja z lockForUpdate, limit 5/min)
Route::post('/register', RegisterController::class)->middleware('throttle:5,1');
// Weryfikacja tokenu zaproszenia przed wyświetleniem formularza (sprawdza hash SHA-256 i ważność 48 h, limit 10/min)
Route::get('/invitations/verify/{token}', VerifyInvitationController::class)
    ->middleware('throttle:invitations-verify');

// -----------------------------------------------------------------------------
// 2. Zalogowany aktywny strażak (profil, gotowość, token FCM, odpowiedzi na alarm)
// -----------------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
    // Wylogowanie (usuwa bieżący token Sanctum oraz powiązany token FCM tego urządzenia)
    Route::post('/logout', LogoutController::class);
    // Odświeżenie/rotacja tokenu sesji Sanctum (przedłuża logowanie bez ponownego podawania hasła)
    Route::post('/auth/refresh', [UserController::class, 'refresh']);
    // Pobranie danych zalogowanego strażaka (profil, role, adres, remiza, uprawnienia i terminy kursów)
    Route::get('/me', [UserController::class, 'me']);
    // Lista własnych uprawnień, badań i kursów zalogowanego strażaka z liczbą dni do wygaśnięcia
    Route::get('/me/qualifications', [UserController::class, 'myQualifications']);
    // Własne zestawienie wyrobionych godzin i akcji do ekwiwalentu (filtry: from, to, hourly_rate)
    Route::get('/me/equivalent', [EquivalentReportController::class, 'myEquivalent']);
    // Podgląd pojazdów jednostki (tylko do odczytu — status bojowy, terminy przeglądów i ubezpieczeń)
    Route::get('/vehicles', [AdminVehicleController::class, 'index']);
    // Podgląd sprzętu jednostki (tylko do odczytu — stan magazynowy, przypisanie do wozów i terminy przeglądów)
    Route::get('/equipment', [AdminEquipmentController::class, 'index']);
    // Tablica ogłoszeń OSP (tylko do odczytu — przypięte na górze, następnie od najnowszego po najstarsze)
    Route::get('/announcements', [AdminAnnouncementController::class, 'index']);
    Route::get('/announcements/{announcement}', [AdminAnnouncementController::class, 'show']);
    // Zmiana gotowości bojowej (active / in_active — gdy in_active, strażak nie dostaje alarmów FCM)
    Route::patch('/me/readiness', [UserController::class, 'updateReadiness']);
    // Rejestracja/aktualizacja tokenu FCM urządzenia do odbioru powiadomień push (wywoływane po login i w onTokenRefresh)
    Route::post('/devices/register', [DeviceTokenController::class, 'register']);
    // Usunięcie tokenu FCM urządzenia (np. przy wyłączeniu powiadomień / wylogowaniu)
    Route::delete('/devices/unregister', [DeviceTokenController::class, 'unregister']);

    // Lista aktywnych alarmów wraz ze statusem udziału zalogowanego strażaka
    Route::get('/incidents/my', [TrackerController::class, 'myIncidents']);
    // Paginowana historia alarmów zalogowanego strażaka (filtry: status, attendance_status, per_page)
    Route::get('/incidents/history', [TrackerController::class, 'history']);
    // Deklaracja udziału w alarmie (accepted / rejected / on_scene)
    Route::post('/incidents/{incident}/respond', [TrackerController::class, 'respond']);
    Route::patch('/incidents/{incident}/respond', [TrackerController::class, 'respond']);
});

// -----------------------------------------------------------------------------
// 3. Tracking GPS w trakcie dojazdu do remizy (wyższy limit zapytań: 120/min)
// -----------------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'active', 'throttle:tracking'])->group(function () {
    // Aktualizacja pozycji GPS strażaka (wymaga wcześniejszego accepted; ≤ 100 m od remizy przełącza na on_scene i zatrzymuje tracking)
    // Trzy aliasy zachowane dla kompatybilności z aplikacją mobilną
    Route::post('/incidents/{incident}/track', [TrackerController::class, 'update']);
    Route::post('/incidents/{incident}/location', [TrackerController::class, 'update']);
    Route::patch('/incidents/{incident}/location', [TrackerController::class, 'update']);
});

// -----------------------------------------------------------------------------
// 4. Zarząd OSP — zaproszenia oraz zarządzanie kontami strażaków
// -----------------------------------------------------------------------------
Route::middleware([
    'auth:sanctum',
    'active',
    'throttle:api',
    'role:admin,president,vicepresident,chief,chiefassistent,quartermaster,treasurer',
])->group(function () {
    // Lista aktywnych, niewykorzystanych zaproszeń w jednostce (?include_expired=1 uwzględnia wygasłe)
    Route::get('/invitations', IndexInvitationController::class);
});

Route::middleware([
    'auth:sanctum',
    'active',
    'throttle:5,1',
    'role:admin,president,vicepresident,chief,chiefassistent,quartermaster,treasurer',
])->group(function () {
    // Tworzy lub odnawia zaproszenie (ważne 48 h, hash SHA-256 w bazie, wysyłka maila w kolejce; rola admin tylko dla admina)
    Route::post('/invitations', StoreInvitationController::class);
    // Anuluje niewykorzystane zaproszenie z tej samej jednostki OSP
    Route::delete('/invitations/{invitation}', CancelInvitationController::class);
});

Route::middleware([
    'auth:sanctum',
    'active',
    'throttle:api',
    'role:admin,president,vicepresident,chief,chiefassistent,quartermaster,treasurer',
])->prefix('admin')->group(function () {
    // Paginowana lista kont strażaków z uprawnieniami i filtrami (search, is_active, readiness_status, role, expiring_within_days, has_expired, qualification_type); ukrywa konto system
    Route::get('/users', [AdminAccountController::class, 'index']);
    // Szczegóły pojedynczego konta (profil, adres zamieszkania, role, uprawnienia, ostatnie logowanie)
    Route::get('/users/{user}', [AdminAccountController::class, 'show']);
    // Edycja danych profilu, adresu, e-maila, ról i statusu (chroni konto system oraz role admin przed nie-adminem)
    Route::patch('/users/{user}', [AdminAccountController::class, 'update']);
    // Blokada konta (is_active=false, readiness=in_active + natychmiastowe usunięcie sesji Sanctum i tokenów FCM)
    Route::patch('/users/{user}/block', [AdminAccountController::class, 'block']);
    // Odblokowanie wcześniej zablokowanego konta (is_active=true)
    Route::patch('/users/{user}/unblock', [AdminAccountController::class, 'unblock']);

    // Ewidencja uprawnień członków (badania lekarskie, komora dymowa, KPP, inne kursy)
    // Lista wszystkich uprawnień z filtrami (type, status, expiring_within_days, include_expired, user_id, search)
    Route::get('/qualifications', [AdminQualificationController::class, 'index']);
    // Raport uprawnień wygasających w ciągu N dni (domyślnie 30 dni + opcjonalnie przeterminowane) z podsumowaniem
    Route::get('/qualifications/expiring', [AdminQualificationController::class, 'expiring']);
    // Uprawnienia konkretnego strażaka
    Route::get('/users/{user}/qualifications', [AdminQualificationController::class, 'userQualifications']);
    // Dodanie nowego badania / komory / KPP / kursu dla strażaka
    Route::post('/users/{user}/qualifications', [AdminQualificationController::class, 'store']);
    // Edycja istniejącego uprawnienia (np. przedłużenie terminu ważności)
    Route::patch('/qualifications/{qualification}', [AdminQualificationController::class, 'update']);
    // Usunięcie uprawnienia z ewidencji
    Route::delete('/qualifications/{qualification}', [AdminQualificationController::class, 'destroy']);

    // Ewidencja pojazdów OSP (GBA, GCBA, GBARt — przeglądy techniczne i ubezpieczenia)
    // Lista pojazdów z filtrami (type, status, expiring_within_days, include_expired, has_expired, search)
    Route::get('/vehicles', [AdminVehicleController::class, 'index']);
    // Raport pojazdów z kończącym się przeglądem lub ubezpieczeniem (domyślnie 30 dni + przeterminowane)
    Route::get('/vehicles/expiring', [AdminVehicleController::class, 'expiring']);
    // Szczegóły pojazdu
    Route::get('/vehicles/{vehicle}', [AdminVehicleController::class, 'show']);
    // Dodanie nowego pojazdu do ewidencji
    Route::post('/vehicles', [AdminVehicleController::class, 'store']);
    // Edycja pojazdu (np. przedłużenie przeglądu technicznego, polisy OC/AC, zmiana statusu)
    Route::patch('/vehicles/{vehicle}', [AdminVehicleController::class, 'update']);
    // Usunięcie pojazdu z ewidencji
    Route::delete('/vehicles/{vehicle}', [AdminVehicleController::class, 'destroy']);

    // Ewidencja sprzętu OSP (przeglądy, legalizacje, stan magazynowy i przypisanie do pojazdów)
    // Lista sprzętu z filtrami (category, status, vehicle_id, location_scope=warehouse, expiring_within_days, has_expired, low_stock, search)
    Route::get('/equipment', [AdminEquipmentController::class, 'index']);
    // Raport alertów sprzętowych (kończące się/przeterminowane przeglądy, niski stan magazynowy, uszkodzony sprzęt)
    Route::get('/equipment/alerts', [AdminEquipmentController::class, 'alerts']);
    // Szczegóły pozycji sprzętowej
    Route::get('/equipment/{equipment}', [AdminEquipmentController::class, 'show']);
    // Dodanie nowej pozycji sprzętu do ewidencji
    Route::post('/equipment', [AdminEquipmentController::class, 'store']);
    // Edycja sprzętu (stan magazynowy, data przeglądu, przypisanie do wozu/magazynu, status)
    Route::patch('/equipment/{equipment}', [AdminEquipmentController::class, 'update']);
    // Usunięcie sprzętu z ewidencji
    Route::delete('/equipment/{equipment}', [AdminEquipmentController::class, 'destroy']);

    // Tablica ogłoszeń zarządu (publikowanie, edycja, przypinanie i usuwanie komunikatów)
    Route::get('/announcements', [AdminAnnouncementController::class, 'index']);
    Route::post('/announcements', [AdminAnnouncementController::class, 'store']);
    Route::patch('/announcements/{announcement}', [AdminAnnouncementController::class, 'update']);
    Route::delete('/announcements/{announcement}', [AdminAnnouncementController::class, 'destroy']);
});

// -----------------------------------------------------------------------------
// 5. Wywoływanie alarmów (system, administrator, naczelnik, prezes) i podgląd mapy dojazdu
// -----------------------------------------------------------------------------
Route::middleware([
    'auth:sanctum',
    'active',
    'role:system,admin,chief,president',
])->group(function () {
    // Utworzenie nowego alarmu (status ACTIVE), przypisanie gotowych strażaków i kolejkowana wysyłka FCM sendMulticast (limit 5/min)
    Route::post('/incident/new', AlarmController::class)->middleware('throttle:5,1');
});

Route::middleware([
    'auth:sanctum',
    'active',
    'role:system,admin,president,vicepresident,chief,chiefassistent,quartermaster,treasurer,captain',
])->group(function () {
    // Podgląd zdarzenia i pozycji GPS strażaków jadących/obecnych na ekranie w remizie oraz w panelu zarządu/kadry (polling do 180/min)
    Route::get('/incidents/{incident}/location', [TrackerController::class, 'show'])
        ->middleware('throttle:system-polling');
});

// -----------------------------------------------------------------------------
// 6. Obsługa aktywnego zdarzenia (wyjazd wozu, zamknięcie) i raporty ekwiwalentu (JSON / PDF)
// -----------------------------------------------------------------------------
Route::middleware([
    'auth:sanctum',
    'active',
    'throttle:api',
    'role:system,admin,chief,chiefassistent,captain,president',
])->group(function () {
    // Oznaczenie wyjazdu wozu z remizy (departed_at) + push FCM „wóz wyjechał” do strażaków w drodze / pending (limit 5/min)
    Route::post('/incidents/{incident}/departed', MarkVehicleDepartedController::class)->middleware('throttle:5,1');
    // Zmiana statusu zdarzenia na END, zapis ended_at i wyczyszczenie współrzędnych GPS (RODO)
    Route::patch('/incidents/{incident}/close', CloseIncidentController::class);
});

Route::middleware([
    'auth:sanctum',
    'active',
    'throttle:api',
    'role:system,admin,president,vicepresident,chief,chiefassistent,quartermaster,treasurer,captain',
])->prefix('admin')->group(function () {
    // Lista zdarzeń (współrzędne, opis, czas trwania, liczba uczestników) — również dla ekranu systemowego w remizie
    Route::get('/incidents', [EquivalentReportController::class, 'incidents']);
});

Route::middleware([
    'auth:sanctum',
    'active',
    'throttle:api',
    'role:admin,president,vicepresident,chief,chiefassistent,quartermaster,treasurer,captain',
])->prefix('admin')->group(function () {
    // Zbiorcze zestawienie do wypłaty ekwiwalentu za okres (filtry: from, to, hourly_rate, user_id)
    Route::get('/reports/equivalent', [EquivalentReportController::class, 'period']);
    // Eksport zbiorczego zestawienia ekwiwalentu za okres do pliku PDF (?inline=1 otwiera w przeglądarce)
    Route::get('/reports/equivalent/pdf', [EquivalentReportController::class, 'periodPdf']);
    // Raport ekwiwalentu (kto brał udział i ile czasu) dla pojedynczego zdarzenia (JSON)
    Route::get('/incidents/{incident}/report', [EquivalentReportController::class, 'incident']);
    // Eksport raportu ekwiwalentu dla pojedynczego zdarzenia do pliku PDF (?inline=1 otwiera w przeglądarce)
    Route::get('/incidents/{incident}/report/pdf', [EquivalentReportController::class, 'incidentPdf']);
});
