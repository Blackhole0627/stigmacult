<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use App\Services\BaseMestraImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Imports the client's real spreadsheet and checks it against the
 * acceptance cases written in the spreadsheet itself (tab 20_Testes_Aceitacao).
 */
class BaseMestraImportTest extends TestCase
{
    use RefreshDatabase;

    private const FILE = 'docs/STIGMACULT_Base_Mestra_V5_5_versofinal.xlsx';

    protected function setUp(): void
    {
        parent::setUp();

        if (! is_file(base_path(self::FILE))) {
            $this->markTestSkipped('Client spreadsheet not present.');
        }
    }

    public function test_imports_the_master_base_and_geography_as_the_spreadsheet_specifies(): void
    {
        $importer = new BaseMestraImporter(base_path(self::FILE));
        $importer->run(['BR', 'PT']);

        // QA-001 / QA-056: 552 unique records, no orphans
        $this->assertSame(552, TaxonomyTerm::count());
        $this->assertSame(185, TaxonomyTerm::where('import_mvp', true)->count());
        $this->assertSame(0, TaxonomyTerm::whereNotNull('parent_id')->whereDoesntHave('parent')->count());

        // QA-027 / QA-056: 308 Portuguese municipalities in 20 upper divisions, 5571 Brazilian localities
        $this->assertSame(308, Location::where('type', 'municipality')->count());
        $this->assertSame(20, Location::where('country_code', 'PT')->whereIn('type', ['district', 'autonomous_region'])->count());
        $this->assertSame(5571, Location::where('country_code', 'BR')->where('type', 'city')->count());
        $this->assertSame(27, Location::where('type', 'state')->count());

        // QA-031: homonyms keep separate records and parents
        $calheta = Location::where('name_normalized', 'calheta')->with('parent')->get();
        $this->assertCount(2, $calheta);
        $this->assertCount(2, $calheta->pluck('parent.code')->unique());

        // QA-030: Vila Praia de Âncora is not a municipality
        $this->assertSame(0, Location::where('name_normalized', 'vila praia de ancora')->count());

        // Market gate: BR and PT opened, cascading to every city
        $this->assertSame(Location::count(), Location::where('effective_open', true)->count());

        // V4-015: tattoo artist specialties limited to 3
        $this->assertSame(3, TaxonomyDimension::for('tattoo_artist', 'specialties')->max_selections);

        // Re-running is safe: same counts, nothing duplicated
        (new BaseMestraImporter(base_path(self::FILE)))->run();
        $this->assertSame(552, TaxonomyTerm::count());
        $this->assertSame(5928, Location::count());
    }

    public function test_styles_and_techniques_render_as_the_spreadsheet_rules_ask(): void
    {
        (new BaseMestraImporter(base_path(self::FILE)))->run(['PT'], withGeography: false);

        // QA-036 / QA-037: one styles component, 8 families, Arte Autoral at the end
        $styles = TaxonomyTerm::selectableTree(TaxonomyDimension::for('tattoo_artist', 'styles'));
        $roots = $styles->map(fn ($n) => $n['term']->code)->all();
        $this->assertSame(['TAT_FAM_01', 'TAT_FAM_02', 'TAT_FAM_03', 'TAT_FAM_04', 'TAT_FAM_05', 'TAT_FAM_06', 'TAT_FAM_07', 'TAT_FAM_08', 'TAT_IDN_01'], $roots);

        // QA-003: Samoan and Marquesan under Polynesian
        $traditions = $styles->firstWhere(fn ($n) => $n['term']->code === 'TAT_FAM_02');
        $polynesian = collect($traditions['children'])->first(fn ($n) => $n['term']->code === 'TAT_EST_0204');
        $this->assertEqualsCanonicalizing(['TAT_EST_0205', 'TAT_EST_0206'], collect($polynesian['children'])->map(fn ($n) => $n['term']->code)->all());

        // QA-038 / QA-039: one techniques section, "Tatuagem Manual" hidden, its children shown
        $techniques = TaxonomyTerm::selectableTree(TaxonomyDimension::for('tattoo_artist', 'techniques'))
            ->map(fn ($n) => $n['term']->code)->all();
        $this->assertCount(10, $techniques);
        $this->assertNotContains('TAT_MET_EXE_GRP', $techniques);
        $this->assertContains('TAT_MET_EXE_02', $techniques);

        // QA-007 / QA-012 / IMP-006: disabled dimensions, Tooth Gems and reserves never selectable
        $this->assertSame(0, TaxonomyTerm::selectable()->whereHas('dimension', fn ($q) => $q->where('key', 'visual_traits'))->count());
        $this->assertFalse(TaxonomyTerm::where('code', 'BP_ESP_10')->selectable()->exists());
        $this->assertSame(0, TaxonomyTerm::selectable()->where('status', 'reserved')->count());

        // QA-009 / QA-033: intimate piercings active and selectable
        $this->assertSame(3, TaxonomyTerm::whereIn('code', ['BP_ZON_07', 'BP_PRF_0701', 'BP_PRF_0702'])->selectable()->count());
    }
}
