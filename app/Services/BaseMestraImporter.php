<?php

namespace App\Services;

use App\Models\TaxonomyDimension;
use App\Support\Text;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

/**
 * Imports the client's master base spreadsheet (STIGMACULT_Base_Mestra).
 *
 * - Taxonomy comes only from "1_Base_Mestra_Completa" (tabs 2-5 are views).
 * - Every record is imported with its own status, reserves included, so the
 *   spreadsheet UUIDs stay locked and the admin can later fill a reserved
 *   slot from the panel. Only Estado=Ativo + the right flags show anywhere.
 * - Geography comes from "9_Geografia_Capitais", aliases from "11_Aliases",
 *   per-language slugs from "12_Slugs_SEO".
 * - Re-running is safe: records are matched by UUID and updated.
 */
class BaseMestraImporter
{
    public const SHEET_TAXONOMY = '1_Base_Mestra_Completa';

    public const SHEET_GEOGRAPHY = '9_Geografia_Capitais';

    public const SHEET_ALIASES = '11_Aliases';

    public const SHEET_SLUGS = '12_Slugs_SEO';

    private const LOCALES = ['pt_BR', 'pt_PT', 'en', 'es', 'fr', 'it'];

    private const DIMENSION_NAMES_EN = [
        'styles' => 'Artistic styles', 'visual_traits' => 'Visual characteristics', 'techniques' => 'Techniques',
        'specialties' => 'Specialties', 'environment' => 'Service and space', 'procedures' => 'Piercings',
        'aesthetic_styles' => 'Aesthetic style', 'materials' => 'Jewellery materials',
        'complementary_services' => 'Complementary services', 'services' => 'Services offered',
        'inheritance' => 'Inherited specialisation', 'roles' => 'Management roles',
        'association_states' => 'Association states', 'galleries' => 'Galleries', 'languages' => 'Languages spoken',
    ];

    /** @var array<string, int> */
    public array $stats = [];

    /** @var list<string> */
    public array $warnings = [];

    public function __construct(private readonly string $path)
    {
        if (! is_file($path)) {
            throw new RuntimeException("Spreadsheet not found: {$path}");
        }
    }

    /**
     * @param  list<string>  $openCountries  ISO codes whose market is opened (e.g. BR, PT)
     */
    public function run(array $openCountries = [], bool $withGeography = true): void
    {
        $sheets = $this->readSheets([self::SHEET_TAXONOMY, self::SHEET_SLUGS, self::SHEET_ALIASES, $withGeography ? self::SHEET_GEOGRAPHY : null]);

        foreach ([self::SHEET_TAXONOMY, self::SHEET_SLUGS, self::SHEET_ALIASES] as $required) {
            if (! isset($sheets[$required])) {
                throw new RuntimeException("Tab \"{$required}\" not found in the spreadsheet.");
            }
        }

        DB::transaction(function () use ($sheets, $openCountries, $withGeography) {
            $this->importTaxonomy($sheets[self::SHEET_TAXONOMY], $sheets[self::SHEET_SLUGS]);
            $this->importAliases($sheets[self::SHEET_ALIASES]);
            if ($withGeography && isset($sheets[self::SHEET_GEOGRAPHY])) {
                $this->importGeography($sheets[self::SHEET_GEOGRAPHY], $openCountries);
            }
        });

        Cache::forget('settings.all');
    }

    /* ------------------------------------------------------------------ */

    private function importTaxonomy(array $rows, array $slugRows): void
    {
        $slugs = [];
        foreach ($slugRows as $r) {
            $slugs[$r['Term UUID']] = [
                'pt_BR' => $r['Slug PT-BR'] ?? null, 'pt_PT' => $r['Slug PT-PT'] ?? null, 'en' => $r['Slug EN'] ?? null,
                'es' => $r['Slug ES'] ?? null, 'fr' => $r['Slug FR'] ?? null, 'it' => $r['Slug IT'] ?? null,
            ];
        }

        $entities = config('stigmacult.entities');
        $map = config('stigmacult.dimension_map');
        $limits = config('stigmacult.dimension_limits');
        $dimensionIds = [];
        $records = [];
        $parents = [];
        $seenCodes = [];

        foreach ($rows as $r) {
            $uuid = trim((string) $r['UUID Permanente (DB)']);
            $code = trim((string) $r['Código Admin (Legível)']);
            if ($uuid === '' || $code === '') {
                continue;
            }
            if (isset($seenCodes[$code])) {
                throw new RuntimeException("Duplicate code {$code} in the master base.");
            }
            $seenCodes[$code] = true;

            $entity = $entities[$r['Entidade']] ?? throw new RuntimeException("Unknown entity \"{$r['Entidade']}\" on {$code}.");
            [$order, $layer] = $this->splitLayer((string) $r['Camada / Dimensão']);
            $key = $map[$entity][$layer] ?? Str::snake(Str::ascii($layer));

            $dimKey = "{$entity}.{$key}";
            if (! isset($dimensionIds[$dimKey])) {
                $label = preg_replace('/\s*\(.*\)$/', '', $layer);
                $dimension = TaxonomyDimension::query()->firstOrNew(['entity' => $entity, 'key' => $key]);
                if (! $dimension->exists) {
                    $dimension->setTranslations('name', [
                        'pt_BR' => $label, 'pt_PT' => $label, 'en' => self::DIMENSION_NAMES_EN[$key] ?? $label,
                    ]);
                    $dimension->sort_order = $order;
                    $dimension->max_selections = $limits[$dimKey] ?? null;
                    $dimension->save();
                }
                $dimensionIds[$dimKey] = $dimension->id;
            }

            $pt = trim((string) $r['Português (PT) [Canónico]']);
            $names = [
                'pt_BR' => $pt, 'pt_PT' => $pt,
                'en' => trim((string) $r['Inglês (EN)']), 'es' => trim((string) $r['Espanhol (ES)']),
                'fr' => trim((string) $r['Francês (FR)']), 'it' => trim((string) $r['Italiano (IT)']),
            ];
            $slug = array_filter($slugs[$uuid] ?? []);
            foreach (self::LOCALES as $loc) {
                $slug[$loc] ??= Str::slug($names[$loc] ?: $pt);
            }

            $records[] = [
                'id' => $uuid,
                'code' => $code,
                'parent_id' => null,
                'dimension_id' => $dimensionIds[$dimKey],
                'entity' => $entity,
                'layer_label' => $r['Camada / Dimensão'],
                'group_label' => $r['Categoria Pai / Grupo'],
                'level' => (int) $r['Nível'] ?: 1,
                'status' => $this->status((string) $r['Estado']),
                'status_label' => $r['Estado'],
                'term_type' => $r['Tipo de Termo'],
                'name' => json_encode(array_filter($names), JSON_UNESCAPED_UNICODE),
                'slug' => json_encode($slug, JSON_UNESCAPED_UNICODE),
                'notes' => $r['Notas Técnicas & Regras de Negócio'],
                'is_selectable' => $this->yes($r['Selecionável no Cadastro']),
                'is_filterable' => $this->yes($r['Usável como Filtro']),
                'is_informative' => $this->yes($r['Informativo']),
                'includes_descendants' => $this->yes($r['Inclui Descendentes']),
                'operator_within' => $this->operator($r['Operador na Dimensão']),
                'operator_between' => $this->operator($r['Operador entre Dimensões']),
                'is_public' => $this->yes($r['Visível Publicamente']),
                'is_indexable' => $this->yes($r['Indexável SEO']),
                'needs_legal_review' => $this->yes($r['Revisão Legal Necessária']),
                'sort_order' => (int) $r['Ordem de Exibição'],
                'import_mvp' => $this->yes($r['Importar no MVP']),
                'hierarchy_status' => $r['Hierarquia'],
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $parentUuid = trim((string) ($r['UUID Pai'] ?? ''));
            if ($parentUuid !== '' && $parentUuid !== 'ROOT') {
                $parents[$uuid] = $parentUuid;
            }
        }

        // Pass 1: every term without parent. Pass 2: link parents (order-independent).
        foreach (array_chunk($records, 200) as $chunk) {
            DB::table('taxonomy_terms')->upsert($chunk, ['id'], array_diff(array_keys($chunk[0]), ['id', 'created_at']));
        }

        $known = array_flip(array_column($records, 'id'));
        foreach ($parents as $child => $parent) {
            if (! isset($known[$parent])) {
                $this->warnings[] = "Term {$child} points to a missing parent {$parent}; left as top level.";

                continue;
            }
            DB::table('taxonomy_terms')->where('id', $child)->update(['parent_id' => $parent]);
        }

        $this->assertNoCycles($parents);
        $this->stats['taxonomy_terms'] = count($records);
        $this->stats['taxonomy_active'] = count(array_filter($records, fn ($r) => $r['status'] === 'active'));
        $this->stats['taxonomy_dimensions'] = count($dimensionIds);
    }

    private function importAliases(array $rows): void
    {
        $terms = DB::table('taxonomy_terms')->pluck('id')->flip();
        $records = [];
        foreach ($rows as $r) {
            $id = trim((string) $r['Alias UUID']);
            $term = trim((string) $r['Term UUID']);
            if ($id === '' || ! isset($terms[$term])) {
                continue;
            }
            $records[] = [
                'id' => $id,
                'term_id' => $term,
                'locale' => $this->locale((string) $r['Idioma']),
                'text' => (string) $r['Texto Alternativo'],
                'normalized' => Text::normalize((string) $r['Texto Alternativo']),
                'alias_type' => $r['Tipo de Alias'],
                'status' => $r['Estado'],
                'match_type' => $r['Tipo de Correspondência'],
                'behavior' => $r['Comportamento na Pesquisa'],
                'validation' => $r['Estado de Validação'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        foreach (array_chunk($records, 300) as $chunk) {
            DB::table('taxonomy_aliases')->upsert($chunk, ['id'], array_diff(array_keys($chunk[0]), ['id', 'created_at']));
        }
        $this->stats['aliases'] = count($records);
    }

    private function importGeography(array $rows, array $openCountries): void
    {
        $types = config('stigmacult.location_types');
        $depthOf = ['country' => 0, 'state' => 1, 'district' => 1, 'autonomous_region' => 1, 'city' => 2, 'municipality' => 2];
        $openCountries = array_map('strtoupper', $openCountries);

        // Existing market decisions made in the panel are never overwritten.
        $existing = DB::table('locations')->get(['id', 'is_open', 'is_active'])->keyBy('id');

        $byCode = [];
        foreach ($rows as $r) {
            $code = trim((string) $r['Código']);
            $uuid = trim((string) $r['UUID']);
            if ($code === '' || $uuid === '') {
                continue;
            }
            $typeLabel = (string) $r['Tipo'];
            $type = $types[$typeLabel] ?? (str_contains($typeLabel, 'localidade') ? 'city' : null);
            if (! $type) {
                $this->warnings[] = "Unknown place type \"{$typeLabel}\" on {$code}; skipped.";

                continue;
            }
            $byCode[$code] = ['row' => $r, 'uuid' => $uuid, 'type' => $type, 'type_label' => $typeLabel];
        }

        uasort($byCode, fn ($a, $b) => $depthOf[$a['type']] <=> $depthOf[$b['type']]);

        $open = [];   // uuid => effective_open
        $records = [];
        $seen = [];
        foreach ($byCode as $code => $item) {
            $r = $item['row'];
            $parentCode = trim((string) $r['Código Pai']);
            $parentUuid = $parentCode !== '' ? ($byCode[$parentCode]['uuid'] ?? null) : null;
            if ($parentCode !== '' && ! $parentUuid) {
                $this->warnings[] = "Place {$code} points to missing parent {$parentCode}; skipped.";

                continue;
            }

            $names = [
                'pt_BR' => trim((string) $r['Nome PT-BR']), 'pt_PT' => trim((string) $r['Nome PT-PT']),
                'en' => trim((string) $r['Nome EN']), 'es' => trim((string) $r['Nome ES']),
                'fr' => trim((string) $r['Nome FR']), 'it' => trim((string) $r['Nome IT']),
            ];
            $normalized = Text::normalize($names['pt_BR'] ?: $names['pt_PT']);
            $slug = trim((string) $r['Slug Base']) ?: Str::slug($names['pt_PT'] ?: $names['pt_BR']);

            $dupKey = ($parentUuid ?? 'root').'|'.$normalized;
            if (isset($seen[$dupKey])) {
                $this->warnings[] = "Duplicate place \"{$names['pt_BR']}\" in the same region ({$code}); skipped.";

                continue;
            }
            $seen[$dupKey] = true;

            $previous = $existing[$item['uuid']] ?? null;
            if ($previous) {
                $isOpen = $previous->is_open === null ? null : (bool) $previous->is_open;
            } else {
                $isOpen = $item['type'] === 'country' ? in_array(strtoupper((string) $r['ISO País']), $openCountries, true) : null;
            }
            $effective = $isOpen ?? ($parentUuid ? ($open[$parentUuid] ?? false) : false);
            $open[$item['uuid']] = $effective;

            $records[] = [
                'id' => $item['uuid'],
                'code' => $code,
                'parent_id' => $parentUuid,
                'type' => $item['type'],
                'type_label' => $item['type_label'],
                'depth' => $depthOf[$item['type']],
                'country_code' => strtoupper(trim((string) $r['ISO País'])),
                'admin_code' => $this->str($r['Código Administrativo']),
                'name' => json_encode(array_filter($names), JSON_UNESCAPED_UNICODE),
                'name_normalized' => $normalized,
                'slug' => $slug,
                'is_active' => $previous ? (bool) $previous->is_active : ($r['Estado'] ?? 'Ativo') === 'Ativo',
                'is_open' => $isOpen,
                'effective_open' => $effective,
                'sort_order' => (int) ($r['Ordem'] ?? 0),
                'population' => is_numeric($r['População Referência'] ?? null) ? (int) $r['População Referência'] : null,
                'population_year' => is_numeric($r['Ano População'] ?? null) ? (int) $r['Ano População'] : null,
                'population_source' => $this->str($r['Fonte População'] ?? null),
                'official_code' => $this->str($r['Código DICO Oficial'] ?? null),
                'notes' => $this->str($r['Notas'] ?? null),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($records, 500) as $chunk) {
            DB::table('locations')->upsert($chunk, ['id'], array_diff(array_keys($chunk[0]), ['id', 'created_at']));
        }

        $this->stats['locations'] = count($records);
        foreach (['country', 'state', 'district', 'autonomous_region', 'city', 'municipality'] as $t) {
            $this->stats["locations_{$t}"] = count(array_filter($records, fn ($r) => $r['type'] === $t));
        }
    }

    /* ------------------------------------------------------------------ */

    /**
     * @param  list<string|null>  $wanted
     * @return array<string, list<array<string, mixed>>>
     */
    private function readSheets(array $wanted): array
    {
        $wanted = array_filter($wanted);
        $reader = new Reader;
        $reader->open($this->path);
        $out = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $name = $sheet->getName();
            if (! in_array($name, $wanted, true)) {
                continue;
            }
            $header = null;
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $cells = $row->toArray();
                if ($header === null) {
                    $header = array_map(fn ($h) => trim((string) $h), $cells);

                    continue;
                }
                if (! array_filter($cells, fn ($c) => $c !== null && $c !== '')) {
                    continue;
                }
                $assoc = [];
                foreach ($header as $i => $h) {
                    $value = $cells[$i] ?? null;
                    $assoc[$h] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
                }
                $rows[] = $assoc;
            }
            $out[$name] = $rows;
        }
        $reader->close();

        return $out;
    }

    /** "1. Estilos Artísticos" -> [1, "Estilos Artísticos"] */
    private function splitLayer(string $label): array
    {
        if (preg_match('/^(\d+)\.\s*(.+)$/u', trim($label), $m)) {
            return [(int) $m[1], trim($m[2])];
        }

        return [99, trim($label)];
    }

    private function status(string $label): string
    {
        return match (true) {
            str_starts_with($label, 'Ativo') => 'active',
            str_starts_with($label, 'Reservado') => 'reserved',
            str_starts_with($label, 'Rascunho') => 'draft',
            default => 'disabled',
        };
    }

    private function yes(mixed $value): bool
    {
        return in_array(Str::lower(trim((string) $value)), ['sim', 'yes', 'true', '1'], true);
    }

    private function operator(mixed $value): ?string
    {
        $v = Str::upper(trim((string) $value));

        return in_array($v, ['AND', 'OR'], true) ? $v : null;
    }

    private function locale(string $value): string
    {
        return match (Str::lower(trim($value))) {
            'pt-br', 'pt_br' => 'pt_BR',
            'pt-pt', 'pt_pt', 'pt' => 'pt_PT',
            default => Str::lower(trim($value)),
        };
    }

    private function str(mixed $value): ?string
    {
        $v = trim((string) $value);

        return $v === '' ? null : $v;
    }

    private function assertNoCycles(array $parents): void
    {
        foreach (array_keys($parents) as $start) {
            $seen = [];
            $node = $start;
            while (isset($parents[$node])) {
                if (isset($seen[$node])) {
                    throw new RuntimeException("Hierarchy cycle found at term {$start}.");
                }
                $seen[$node] = true;
                $node = $parents[$node];
            }
        }
    }
}
