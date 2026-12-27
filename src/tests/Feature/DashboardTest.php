<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCabinetData;
use Tests\TestCase;

/** Tableau de bord administrateur : « Activités récentes » avec le vrai nom de l'utilisateur. */
class DashboardTest extends TestCase
{
    use RefreshDatabase, CreatesCabinetData;

    public function test_les_activites_recentes_affichent_le_vrai_nom(): void
    {
        $admin = $this->makeUser('admin');
        ActivityLog::record("Connexion de l'utilisateur : :name", ['name' => 'Samir Tazi'], $admin->id);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee("Connexion de l'utilisateur : Samir Tazi")
            ->assertDontSee(':name');
    }

    public function test_une_ancienne_entree_sans_parametres_affiche_le_nom_de_l_utilisateur(): void
    {
        $admin = $this->makeUser('admin');
        $autre = $this->makeUser('avocat', ['prenom' => 'Nadia', 'nom' => 'Idrissi']);
        ActivityLog::create(['user_id' => $autre->id, 'action' => "Connexion de l'utilisateur : :name", 'params' => null]);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee("Connexion de l'utilisateur : Nadia Idrissi")
            ->assertDontSee(':name');
    }
}
