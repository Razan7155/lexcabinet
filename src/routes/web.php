<?php

use App\Http\Controllers\{ActivityController, AffaireController, ClientContactController, FactureController, AudienceController, AuthController, ClientController, DashboardController, DocumentController, PortalController, ProfileController, SearchController, SettingController, UserController};
use App\Http\Middleware\{MustChangePassword, Perm, Role, SetLocale};
use Illuminate\Support\Facades\Route;

$perm = fn(string $p) => Perm::class . ':' . $p;
$role = fn(string $r) => Role::class . ':' . $r;

Route::middleware(SetLocale::class)->group(function () use ($perm, $role) {

    Route::get('/lang/{locale}', function (string $locale) {
        abort_unless(in_array($locale, ['fr', 'ar', 'en']), 404);
        session(['locale' => $locale]);
        if (auth()->check()) auth()->user()->update(['locale' => $locale]);
        return back();
    })->name('lang');

    // --- Invités ---
    Route::middleware('guest')->group(function () {
        Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/connexion', [AuthController::class, 'login'])->middleware('throttle:6,1');
        Route::get('/mot-de-passe-oublie', [AuthController::class, 'showForgot'])->name('password.request');
        Route::post('/mot-de-passe-oublie', [AuthController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
        Route::get('/reinitialiser/{token}', [AuthController::class, 'showReset'])->name('password.reset');
        Route::post('/reinitialiser', [AuthController::class, 'reset'])->name('password.update');
    });

    // --- Utilisateurs connectés ---
    Route::middleware(['auth', MustChangePassword::class])->group(function () use ($perm, $role) {
        Route::get('/', fn() => redirect()->route('dashboard'));
        Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');

        Route::middleware($role('admin,associe,avocat,assistant,stagiaire,secretariat,comptable,client'))->group(function () {
            Route::get('/tableau-de-bord', [DashboardController::class, 'index'])->name('dashboard');
            Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
            Route::get('/profil/modifier', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
            Route::get('/recherche', SearchController::class)->name('search');
            Route::get('/documents/{document}/fichier', [DocumentController::class, 'view'])->name('documents.view');
            Route::get('/documents/{document}/telecharger', [DocumentController::class, 'download'])->name('documents.download');
        });

        // --- Administrateur et avocat associé (gouvernance du cabinet) ---
        Route::middleware($role('admin,associe'))->group(function () {
            Route::resource('utilisateurs', UserController::class)->parameters(['utilisateurs' => 'user'])->names('users')->except('destroy');
            Route::patch('/utilisateurs/{user}/statut', [UserController::class, 'toggle'])->name('users.toggle');
            Route::get('/activites', [ActivityController::class, 'index'])->name('activity.index');
            Route::delete('/activites/vider', [ActivityController::class, 'clear'])->name('activity.clear');
            Route::delete('/activites/{log}', [ActivityController::class, 'destroy'])->name('activity.destroy');
            Route::get('/parametres', [SettingController::class, 'show'])->name('settings.show');
            Route::put('/parametres', [SettingController::class, 'update'])->name('settings.update');
        });

        // --- Facturation : comptable (gestion), avocat/associé/admin et client (consultation) ---
        Route::middleware($role('admin,associe,avocat,comptable,client'))->group(function () use ($perm, $role) {
            Route::middleware($perm('factures.manage'))->group(function () {
                Route::get('/factures/nouvelle', [FactureController::class, 'create'])->name('factures.create');
                Route::post('/factures', [FactureController::class, 'store'])->name('factures.store');
                Route::get('/factures/{facture}/modifier', [FactureController::class, 'edit'])->name('factures.edit');
                Route::put('/factures/{facture}', [FactureController::class, 'update'])->name('factures.update');
                Route::patch('/factures/{facture}/statut', [FactureController::class, 'statut'])->name('factures.statut');
                Route::post('/factures/{facture}/encaissements', [FactureController::class, 'storeEncaissement'])->name('factures.encaissements.store');
                Route::post('/factures/{facture}/relancer', [FactureController::class, 'relancer'])->name('factures.relancer');
                Route::get('/factures/export', [FactureController::class, 'export'])->name('factures.export');
            });
            Route::get('/factures', [FactureController::class, 'index'])->name('factures.index');
            Route::get('/factures/{facture}', [FactureController::class, 'show'])->name('factures.show');
            Route::get('/factures/{facture}/pdf', [FactureController::class, 'pdf'])->name('factures.pdf');
        });

        // --- Personnel du cabinet (admin en lecture, avocat/associé, assistant selon permissions, stagiaire en lecture seule) ---
        Route::middleware($role('admin,associe,avocat,assistant,stagiaire,secretariat'))->group(function () use ($perm, $role) {

            Route::middleware($perm('clients.edit'))->group(function () {
                Route::get('/clients/nouveau', [ClientController::class, 'create'])->name('clients.create');
                Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
                Route::get('/clients/{client}/modifier', [ClientController::class, 'edit'])->name('clients.edit');
                Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
                Route::patch('/clients/{client}/statut', [ClientController::class, 'toggle'])->name('clients.toggle');
                Route::post('/clients/{client}/portail', [ClientController::class, 'portal'])->name('clients.portal');
                Route::post('/clients/{client}/mandataires', [ClientContactController::class, 'store'])->name('clients.contacts.store');
                Route::patch('/clients/{client}/mandataires/{user}/statut', [ClientContactController::class, 'toggle'])->name('clients.contacts.toggle');
            });
            Route::middleware($perm('clients.view'))->group(function () {
                Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
                Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
            });

            // Création / modification des affaires, suivi : avocat ou associé
            Route::middleware($role('avocat,associe'))->group(function () {
                Route::get('/affaires/nouvelle', [AffaireController::class, 'create'])->name('affaires.create');
                Route::post('/affaires', [AffaireController::class, 'store'])->name('affaires.store');
                Route::get('/affaires/{affaire}/modifier', [AffaireController::class, 'edit'])->name('affaires.edit');
                Route::put('/affaires/{affaire}', [AffaireController::class, 'update'])->name('affaires.update');
                Route::patch('/affaires/{affaire}/statut', [AffaireController::class, 'statut'])->name('affaires.statut');
                Route::post('/affaires/{affaire}/assistants', [AffaireController::class, 'addAssistant'])->name('affaires.assistants.add');
                Route::delete('/affaires/{affaire}/assistants/{user}', [AffaireController::class, 'removeAssistant'])->name('affaires.assistants.remove');
                Route::post('/affaires/{affaire}/suivis', [AffaireController::class, 'storeSuivi'])->name('suivis.store');
                Route::patch('/suivis/{suivi}/visibilite', [AffaireController::class, 'toggleSuivi'])->name('suivis.toggle');
                Route::delete('/suivis/{suivi}', [AffaireController::class, 'destroySuivi'])->name('suivis.destroy');
                Route::patch('/documents/{document}/partage', [DocumentController::class, 'toggle'])->name('documents.toggle');
            });
            Route::middleware($perm('affaires.view'))->group(function () {
                Route::get('/affaires', [AffaireController::class, 'index'])->name('affaires.index');
                Route::get('/affaires/{affaire}', [AffaireController::class, 'show'])->name('affaires.show');
            });

            Route::middleware($perm('audiences.manage'))->group(function () {
                Route::get('/audiences/nouvelle', [AudienceController::class, 'create'])->name('audiences.create');
                Route::post('/audiences', [AudienceController::class, 'store'])->name('audiences.store');
                Route::get('/audiences/{audience}/modifier', [AudienceController::class, 'edit'])->name('audiences.edit');
                Route::put('/audiences/{audience}', [AudienceController::class, 'update'])->name('audiences.update');
                Route::patch('/audiences/{audience}/visibilite', [AudienceController::class, 'toggle'])->name('audiences.toggle');
                Route::delete('/audiences/{audience}', [AudienceController::class, 'destroy'])->name('audiences.destroy');
            });
            Route::get('/audiences', [AudienceController::class, 'index'])->middleware($perm('audiences.view'))->name('audiences.index');

            Route::middleware($perm('documents.manage'))->group(function () {
                Route::get('/documents/nouveau', [DocumentController::class, 'create'])->name('documents.create');
                Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
                Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
            });
            Route::get('/documents', [DocumentController::class, 'index'])->middleware($perm('documents.view'))->name('documents.index');
            Route::get('/documents/{document}', [DocumentController::class, 'show'])->whereNumber('document')->middleware($perm('documents.view'))->name('documents.show');
        });

        // --- Espace client ---
        Route::middleware($role('client'))->prefix('espace')->name('portal.')->group(function () {
            Route::get('/affaires', [PortalController::class, 'affaires'])->name('affaires');
            Route::get('/affaires/{affaire}', [PortalController::class, 'affaire'])->name('affaire');
            Route::get('/audiences', [PortalController::class, 'audiences'])->name('audiences');
            Route::get('/documents', [PortalController::class, 'documents'])->name('documents');
            Route::get('/documents/{document}', [PortalController::class, 'document'])->name('document');
        });
    });
});
