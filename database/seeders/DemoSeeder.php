<?php

namespace Database\Seeders;

use App\Models\Association;
use App\Models\Location;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\TaxonomyTerm;
use App\Models\User;
use App\Services\ProfileMedia;
use App\Services\WorkMedia;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Demo content for staging, so the client can click around: profiles in Brazil
 * and Portugal with portfolio, available projects and studio links.
 * The artwork in database/seeders/demo is generated, not real work.
 * Needs the master base imported first. Never run in production.
 *
 * php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    /**
     * name, type, city, main terms, other terms, headline, portfolio [file, title], projects [file, title, price]
     */
    private const PROFILES = [
        ['Ana Ferraz', 'tattoo_artist', 'lisboa', ['TAT_EST_0501', 'TAT_EST_0502', 'TAT_EST_0707'], ['TAT_TEC_01', 'TAT_AMB_02'], 'Fine line e botânica em Lisboa.',
            [['ana-1', 'Ramo de flores silvestres'], ['ana-2', 'Peónias em fine line'], ['ana-3', 'Fases da lua']],
            [['ana-flash-1', 'Flash botânico, antebraço', 120], ['ana-flash-2', 'Lua e estrelas, costas', 90]]],
        ['Rui Tavares', 'tattoo_artist', 'porto', ['TAT_FAM_03', 'TAT_EST_0102'], ['TAT_TEC_03', 'TAT_TEC_06', 'TAT_ESP_01'], 'Realismo colorido e black & grey.',
            [['rui-1', 'Rosa tradicional'], ['rui-2', 'Punhal com rosa'], ['rui-3', 'Rosa black & grey']],
            [['rui-flash-1', 'Coração com faixa', 150]]],
        ['Kenji Oliveira', 'tattoo_artist', 'sao paulo', ['TAT_EST_0201'], ['TAT_MET_EXE_02', 'TAT_ESP_06'], 'Irezumi tradicional, tebori e máquina.',
            [['kenji-1', 'Ondas e sol nascente'], ['kenji-2', 'Serpente'], ['kenji-3', 'Ondas em preto']],
            [['kenji-flash-1', 'Serpente para braço', 900]]],
        ['Inês Calado', 'tattoo_artist', 'coimbra', ['TAT_EST_0601', 'TAT_EST_0604'], ['TAT_TEC_05', 'TAT_TEC_07', 'TAT_ESP_01'], 'Blackwork ornamental e cover-ups.',
            [['ines-1', 'Braçadeira blackwork'], ['ines-2', 'Mandala com pontilhismo']],
            [['ines-flash-1', 'Faixa ornamental', 250]]],
        ['Bruno Teixeira', 'tattoo_artist', 'braga', ['TAT_EST_0403', 'TAT_EST_0402'], ['TAT_TEC_02', 'TAT_TEC_01'], 'Geometria sagrada e dotwork.',
            [['bruno-1', 'Hexagrama'], ['bruno-2', 'Mandala']],
            [['bruno-flash-1', 'Geometria para antebraço', 180]]],
        ['Clara Monteiro', 'tattoo_artist', 'faro', ['TAT_EST_0501', 'TAT_EST_0707'], ['TAT_TEC_01', 'TAT_AMB_01'], 'Traço fino no Algarve.',
            [['clara-1', 'Jardim fino'], ['clara-2', 'Flores do campo']], []],
        ['Diego Ramos', 'tattoo_artist', 'belo horizonte', ['TAT_EST_0101'], ['TAT_TEC_05', 'TAT_AMB_02'], 'Old school de verdade, cor sólida e traço firme.',
            [['diego-1', 'Coração old school'], ['diego-2', 'Punhal tradicional']],
            [['diego-flash-1', 'Rosa old school', 350], ['diego-flash-2', 'Punhal com rosa', 400]]],
        ['Júlia Andrade', 'tattoo_artist', 'curitiba', ['TAT_EST_0503', 'TAT_EST_0502'], ['TAT_TEC_01', 'TAT_AMB_03'], 'Minimalismo e linha única em Curitiba.',
            [['julia-1', 'Lua em linha fina'], ['julia-2', 'Botânica delicada']], []],
        ['Thiago Lima', 'tattoo_artist', 'porto alegre', ['TAT_EST_0201', 'TAT_EST_0102'], ['TAT_TEC_06'], 'Oriental e neo tradicional no sul.',
            [['thiago-1', 'Grande onda'], ['thiago-2', 'Serpente em preto']],
            [['thiago-flash-1', 'Ondas para panturrilha', 700]]],
        ['Marta Sol', 'body_piercer', 'lisboa', ['BP_ZON_01', 'BP_PRF_0203'], ['BP_ESP_01'], 'Curadoria de orelha com titânio e ouro.', [], []],
        ['Lucas Prado', 'body_piercer', 'rio de janeiro', ['BP_ZON_02', 'BP_PRF_0401'], ['BP_ESP_06'], 'Perfurações com técnica e joias de implante.', [], []],
        ['Atelier Norte', 'studio', 'porto', ['EST_SRV_01', 'EST_SRV_02'], ['EST_ATR_03', 'EST_ATR_05'], 'Estúdio de tatuagem e piercing no centro do Porto.',
            [['atelier-1', 'Blackwork no estúdio'], ['atelier-2', 'Mandala'], ['atelier-3', 'Geometria']], []],
        ['Estúdio Maré', 'studio', 'rio de janeiro', ['EST_SRV_01', 'EST_SRV_02'], ['EST_ATR_04', 'EST_ATR_05'], 'Tatuagem e piercing a duas quadras da praia.',
            [['mare-1', 'Rosa colorida'], ['mare-2', 'Coração tradicional']], []],
    ];

    /** studio => professionals with an active link */
    private const LINKS = [
        'Atelier Norte' => ['Rui Tavares', 'Bruno Teixeira'],
        'Estúdio Maré' => ['Lucas Prado'],
    ];

    private const LOGOS = ['Atelier Norte' => 'atelier-logo', 'Estúdio Maré' => 'mare-logo'];

    public function run(): void
    {
        if (! TaxonomyTerm::query()->exists()) {
            $this->command?->error('Import the master base first: php artisan stigmacult:import-base --open=BR,PT');

            return;
        }

        // Example prices for staging only. The real prices are set by the client in Admin > Planos.
        foreach ([
            ['PT', 'EUR', 1, 1900, ['pt_BR' => 'Mensal', 'pt_PT' => 'Mensal', 'en' => 'Monthly']],
            ['PT', 'EUR', 12, 19000, ['pt_BR' => 'Anual', 'pt_PT' => 'Anual', 'en' => 'Yearly']],
            ['BR', 'BRL', 1, 4900, ['pt_BR' => 'Mensal', 'pt_PT' => 'Mensal', 'en' => 'Monthly']],
            ['BR', 'BRL', 12, 49000, ['pt_BR' => 'Anual', 'pt_PT' => 'Anual', 'en' => 'Yearly']],
        ] as [$country, $currency, $months, $price, $name]) {
            Plan::query()->firstOrCreate(
                ['country_code' => $country, 'months' => $months],
                ['currency' => $currency, 'price_cents' => $price, 'name' => $name, 'sort_order' => $months],
            );
        }

        $profiles = [];
        foreach (self::PROFILES as $i => [$name, $type, $city, $main, $extra, $headline, $portfolio, $projects]) {
            $location = Location::query()->cities()->where('name_normalized', $city)->orderByDesc('population')->first();
            if (! $location) {
                continue;
            }

            $user = User::query()->firstOrCreate(
                ['email' => Str::slug($name).'@demo.stigmacult.test'],
                ['name' => $name, 'password' => Str::random(32), 'email_verified_at' => now()],
            );

            $profile = Profile::query()->firstOrCreate(
                ['user_id' => $user->id, 'type' => $type],
                [
                    'name' => $name, 'headline' => $headline,
                    'bio' => ($location->country_code === 'BR'
                        ? 'Agendamentos pelo Instagram ou WhatsApp. Pergunte por datas e projetos disponíveis.'
                        : 'Marcações por Instagram ou WhatsApp. Pergunte por datas e projetos disponíveis.'),
                    'base_location_id' => $location->id,
                    'instagram' => Str::slug($name, '.'),
                    'whatsapp' => $location->country_code === 'BR' ? '+55 11 9'.random_int(1000, 9999).'-'.random_int(1000, 9999) : '+351 91'.random_int(1000000, 9999999),
                    'address' => $type === 'studio' ? ($location->country_code === 'BR' ? 'Rua Visconde de Pirajá, 300' : 'Rua de Santa Catarina, 100') : null,
                    'status' => 'published', 'published_at' => now()->subDays(count(self::PROFILES) - $i), 'onboarding_step' => 5,
                ],
            );

            $mainIds = TaxonomyTerm::query()->whereIn('code', $main)->pluck('id');
            $ids = TaxonomyTerm::query()->whereIn('code', [...$main, ...$extra])->pluck('id');
            $languages = TaxonomyTerm::query()->whereIn('code', $location->country_code === 'PT' ? ['GLB_LNG_01', 'GLB_LNG_02'] : ['GLB_LNG_01'])->pluck('id');
            $profile->terms()->sync($ids->merge($languages)->all());

            $profile->subscriptions()->firstOrCreate(['reason' => 'Demo'], [
                'source' => 'manual', 'kind' => 'founder', 'status' => 'active',
                'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(),
            ]);

            if (! $profile->works()->exists()) {
                $this->addWorks($profile, $portfolio, 'portfolio', $mainIds->all());
                $this->addWorks($profile, $projects, 'project', $mainIds->all());
            }

            if (isset(self::LOGOS[$name]) && ! $profile->avatar_path) {
                ProfileMedia::storeAvatar($profile, $this->file(self::LOGOS[$name]));
            }

            $profile->refreshCompleteness();
            $profiles[$name] = $profile;
        }

        foreach (self::LINKS as $studio => $professionals) {
            foreach ($professionals as $professional) {
                if (! isset($profiles[$studio], $profiles[$professional])) {
                    continue;
                }
                Association::query()->firstOrCreate(
                    ['professional_id' => $profiles[$professional]->id, 'studio_id' => $profiles[$studio]->id],
                    ['requested_by_id' => $profiles[$professional]->id, 'status' => 'active', 'responded_at' => now()],
                );
            }
        }

        $this->command?->info(count($profiles).' demo profiles ready.');
    }

    /**
     * @param  list<array{0: string, 1: string, 2?: int}>  $items
     * @param  list<string>  $termIds
     */
    private function addWorks(Profile $profile, array $items, string $kind, array $termIds): void
    {
        foreach ($items as $item) {
            $work = $profile->works()->create([
                'kind' => $kind,
                'status' => $kind === 'project' ? 'available' : 'published',
                'title' => $item[1],
                'price' => $item[2] ?? null,
                'currency' => $kind === 'project' ? $profile->currency() : null,
                'published_at' => now(),
            ]);
            WorkMedia::add($work, $this->path($item[0]));
            $work->terms()->sync(array_slice($termIds, 0, 2));
        }
    }

    private function path(string $name): string
    {
        return database_path('seeders/demo/'.$name.'.jpg');
    }

    private function file(string $name): UploadedFile
    {
        return new UploadedFile($this->path($name), $name.'.jpg', 'image/jpeg', null, true);
    }
}
