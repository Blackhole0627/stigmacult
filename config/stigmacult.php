<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Languages
    |--------------------------------------------------------------------------
    | Every language the platform knows about. `url` is the URL prefix.
    | Which ones are switched on is an admin setting (enabled_locales),
    | so new languages go live without code changes.
    */
    'locales' => [
        'pt_BR' => ['url' => 'pt-br', 'name' => 'Português (Brasil)', 'hreflang' => 'pt-BR'],
        'pt_PT' => ['url' => 'pt-pt', 'name' => 'Português (Portugal)', 'hreflang' => 'pt-PT'],
        'en' => ['url' => 'en', 'name' => 'English', 'hreflang' => 'en'],
        'es' => ['url' => 'es', 'name' => 'Español', 'hreflang' => 'es'],
        'it' => ['url' => 'it', 'name' => 'Italiano', 'hreflang' => 'it'],
        'fr' => ['url' => 'fr', 'name' => 'Français', 'hreflang' => 'fr'],
    ],

    // Switched on at launch. The admin can change this in Settings.
    'default_enabled_locales' => ['pt_BR', 'pt_PT'],

    // Default language for each launch country (used on the home page redirect).
    'country_locale' => ['BR' => 'pt_BR', 'PT' => 'pt_PT'],

    /*
    |--------------------------------------------------------------------------
    | Profile types
    |--------------------------------------------------------------------------
    | `entity` is the value used in the master base column "Entidade".
    | `segment` is the translated URL namespace of a profile (SEO rule V4-010),
    | `plural` the namespace of the directory pages (/pt-br/tatuadores/...).
    */
    'profile_types' => [
        'tattoo_artist' => [
            'entity' => 'Tatuador',
            'segment' => ['pt_BR' => 'tatuador', 'pt_PT' => 'tatuador', 'en' => 'tattoo-artist', 'es' => 'tatuador', 'it' => 'tatuatore', 'fr' => 'tatoueur'],
            'plural' => ['pt_BR' => 'tatuadores', 'pt_PT' => 'tatuadores', 'en' => 'tattoo-artists', 'es' => 'tatuadores', 'it' => 'tatuatori', 'fr' => 'tatoueurs'],
        ],
        'body_piercer' => [
            'entity' => 'Body Piercer',
            'segment' => ['pt_BR' => 'body-piercer', 'pt_PT' => 'body-piercer', 'en' => 'body-piercer', 'es' => 'body-piercer', 'it' => 'body-piercer', 'fr' => 'body-piercer'],
            'plural' => ['pt_BR' => 'body-piercers', 'pt_PT' => 'body-piercers', 'en' => 'body-piercers', 'es' => 'body-piercers', 'it' => 'body-piercers', 'fr' => 'body-piercers'],
        ],
        'studio' => [
            'entity' => 'Estúdio',
            'segment' => ['pt_BR' => 'estudio', 'pt_PT' => 'estudio', 'en' => 'studio', 'es' => 'estudio', 'it' => 'studio', 'fr' => 'studio'],
            'plural' => ['pt_BR' => 'estudios', 'pt_PT' => 'estudios', 'en' => 'studios', 'es' => 'estudios', 'it' => 'studi', 'fr' => 'studios'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Master base import
    |--------------------------------------------------------------------------
    | Maps the spreadsheet "Entidade" and "Camada / Dimensão" labels to
    | stable internal keys. Layers that belong together in the interface
    | (piercing zones + procedures, techniques + internal technique group)
    | share one dimension key, as the spreadsheet rules ask.
    */
    'entities' => [
        'Tatuador' => 'tattoo_artist',
        'Body Piercer' => 'body_piercer',
        'Estúdio' => 'studio',
        'Global (Todos)' => 'global',
    ],

    'dimension_map' => [
        'tattoo_artist' => [
            'Estilos Artísticos' => 'styles',
            'Características Visuais' => 'visual_traits',
            'Técnicas e Execução' => 'techniques',
            'Técnicas e Execução (Agrupamento Técnico Interno)' => 'techniques',
            'Especialidades' => 'specialties',
            'Atendimento, Ambiente e Infraestrutura' => 'environment',
        ],
        'body_piercer' => [
            'Localização Anatómica (Zona)' => 'procedures',
            'Localização Anatómica (Perfuração / Procedimento)' => 'procedures',
            'Estilo Estético' => 'aesthetic_styles',
            'Especialidades' => 'specialties',
            'Materiais de Joalharia (Informativo)' => 'materials',
            'Serviços Complementares' => 'complementary_services',
            'Atendimento, Ambiente e Infraestrutura' => 'environment',
        ],
        'studio' => [
            'Serviços Oferecidos' => 'services',
            'Pesquisa por Especialização (Herança Dinâmica)' => 'inheritance',
            'Papéis de Gestão (Permissões)' => 'roles',
            'Estados de Associação Bilateral' => 'association_states',
            'Atributos e Infraestrutura do Espaço' => 'environment',
            'Estruturas de Galeria e Media' => 'galleries',
        ],
        'global' => [
            'Idiomas de Atendimento' => 'languages',
        ],
    ],

    // Dimension shown in step 3 of the signup ("main styles"), per profile type.
    'signup_dimension' => [
        'tattoo_artist' => 'styles',
        'body_piercer' => 'procedures',
        'studio' => 'services',
    ],

    // Studio search filters inherited from the studio's confirmed artists (EST_HER_01..03),
    // shown after the studio's own services, in this order.
    'studio_inherited_dimensions' => [
        'tattoo_artist' => ['styles', 'techniques', 'specialties'],
        'body_piercer' => ['procedures', 'specialties'],
    ],

    // Items left out of the inherited studio filters (EST_HER_03 excludes Tooth Gems).
    'studio_inherited_excluded_terms' => ['BP_ESP_RES_01'],

    // Internal dimensions (rules V4-013) and content modules: never shown as form options.
    'form_hidden_dimensions' => ['galleries', 'roles', 'association_states', 'inheritance'],

    // Selection limits from the spreadsheet (V4-015). Editable later in the panel.
    'dimension_limits' => [
        'tattoo_artist.specialties' => 3,
    ],

    // Currency used for project prices, by country of the base city.
    'currencies' => ['BR' => 'BRL', 'PT' => 'EUR'],

    /*
    |--------------------------------------------------------------------------
    | Portfolio and available projects
    |--------------------------------------------------------------------------
    */
    'works' => [
        'max_images' => 6,                      // photos per piece
        'max_portfolio_images' => 50,           // portfolio photos per artist or piercer, all pieces together
        'studio_max_portfolio_images' => 120,   // studios have more artists
        'max_projects' => 30,                   // available projects per profile
        'max_space_photos' => 15,               // studio "the space" gallery
        'max_upload_kb' => 12288,
    ],

    // Results per page in the directory search.
    'search_per_page' => 24,

    // First admin account, created by `php artisan db:seed`. Set only in the server .env.
    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Backups (php artisan stigmacult:backup, daily from the scheduler)
    |--------------------------------------------------------------------------
    | Zips land in storage/app/backups. `disk` optionally copies each zip to
    | another filesystem disk (e.g. an S3 compatible bucket) for off-site copies.
    */
    'backup' => [
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),
        'disk' => env('BACKUP_DISK'),
    ],

    // Days an expired profile stays public before it leaves the directory (membership agreement, clause 4).
    'subscription_grace_days' => 7,

    // Official Instagram, linked from the footer.
    'instagram_url' => 'https://www.instagram.com/stigmacult.official/',

    /*
    |--------------------------------------------------------------------------
    | Contact form (/{locale}/contato)
    |--------------------------------------------------------------------------
    | Messages go to the address set in the admin (Configurações), or to
    | `default_to`. The chosen subject is put in the email title. Labels live
    | in lang/*.json as contact_user_type.{key} and contact_subject.{key}.
    */
    'contact' => [
        'default_to' => env('CONTACT_EMAIL', 'contato@stigmacult.com'),
        'user_types' => ['visitor', 'tattoo_artist', 'body_piercer', 'tattoo_artist_body_piercer', 'studio', 'partner', 'other'],
        'subjects' => [
            'general', 'account', 'profile', 'subscriptions', 'payments', 'cancellations', 'technical', 'report',
            'copyright', 'privacy', 'complaints', 'partnerships', 'press', 'suggestions', 'other',
        ],
        'attachment_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'txt'],
        'attachment_max_kb' => 10240,
        'max_per_hour' => 5,
    ],

    'location_types' => [
        'País' => 'country',
        'Estado/DF' => 'state',
        'Distrito' => 'district',
        'Região Autónoma' => 'autonomous_region',
        'Município' => 'city',
        'Cidade' => 'city',
        'Concelho' => 'municipality',
        'Localidade' => 'city',
    ],
];
