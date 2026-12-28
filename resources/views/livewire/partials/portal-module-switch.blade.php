@if ($activePage === 'master_revenue_types')
    <livewire:village-revenue-types />
@elseif ($activePage === 'master_gis')
    <livewire:master-gis />
@elseif ($activePage === 'gis_desa')
    <livewire:village-unified-gis />
@elseif ($activePage === 'mapping' || str_starts_with($activePage, 'map_'))
    @include('livewire.partials.mapping-shell')
@elseif (in_array($activePage, ['village_profile', 'administration_profile']))
    <livewire:village-profile />
@elseif ($activePage === 'administration_prodeskel')
    <livewire:prodeskel-input />
@elseif ($activePage === 'village_books')
    <livewire:village-books-workspace :key="'village-books-workspace'" />
@elseif (\App\Support\VillageRegisterCatalog::findGroup($activePage) !== null)
    <livewire:village-register-books :group-key="$activePage" :key="'village-register-'.$activePage" />
@elseif ($activePage === 'pertanahan_desa')
    <livewire:pertanahan-workspace :key="'pertanahan-workspace'" />
@elseif ($activePage === 'jdih')
    <livewire:jdih-workspace :key="'jdih-workspace'" />
@elseif ($activePage === 'population_residents')
    <livewire:population-residents />
@elseif ($activePage === 'population_inbox')
    <livewire:population-workflow-inbox />
@elseif ($activePage === 'population_family_cards')
    <livewire:family-cards />
@elseif ($activePage === 'population_documents')
    <livewire:resident-documents />
@elseif ($activePage === 'population_administration_books')
    <livewire:population-administration-books />
@elseif ($activePage === 'population_gis')
    <livewire:population-gis />
@elseif ($activePage === 'population_births')
    <livewire:birth-registrations />
@elseif ($activePage === 'population_deaths')
    <livewire:death-registrations />
@elseif ($activePage === 'population_movements')
    <livewire:movement-registrations />
@elseif ($activePage === 'population_special')
    <livewire:special-population-data />
@elseif ($activePage === 'population_voters')
    <livewire:voter-data />
@elseif ($activePage === 'population_statistics')
    <livewire:population-statistics />
@elseif ($activePage === 'population_reconciliations')
    <livewire:population-reconciliations />
@elseif ($activePage === 'population_reports')
    <livewire:population-reports />
@elseif ($activePage === 'finance_assets')
    <livewire:village-assets />
@elseif ($activePage === 'finance_inventory')
    <livewire:village-inventories />
@elseif ($activePage === 'finance_village_land')
    <livewire:village-cash-lands />
@elseif (str_starts_with($activePage, 'bumdes_'))
    <livewire:bumdes-workspace :section="$activePage" :key="$activePage" />
@elseif (str_starts_with($activePage, 'agriculture_'))
    <livewire:agriculture-workspace :section="$activePage" :key="$activePage" />
@elseif (str_starts_with($activePage, 'fishery_'))
    <livewire:fishery-workspace :section="$activePage" :key="$activePage" />
@elseif (str_starts_with($activePage, 'umkm_'))
    <livewire:umkm-workspace :section="$activePage" :key="$activePage" />
@elseif (str_starts_with($activePage, 'tourism_'))
    <livewire:tourism-workspace :section="$activePage" :key="$activePage" />
@elseif ($activePage === 'bansos' || str_starts_with($activePage, 'bansos_'))
    <livewire:social-assistance-workspace :section="$activePage === 'bansos' ? 'bansos_programs' : $activePage" :key="$activePage" />
@elseif ($activePage === 'ats' || str_starts_with($activePage, 'ats_'))
    <livewire:out-of-school-children :section="$activePage === 'ats' ? 'ats_dashboard' : $activePage" :key="$activePage" />
@elseif ($activePage === 'health' || str_starts_with($activePage, 'health_'))
    <livewire:health-workspace :section="$activePage === 'health' ? 'health_overview' : $activePage" :key="$activePage" />
@elseif (str_starts_with($activePage, 'stunting_'))
    <livewire:stunting-workspace :section="$activePage" :key="$activePage" />
@elseif ($activePage === 'complaint_settings')
    <livewire:complaint-routing-settings />
@elseif (in_array($activePage, ['complaints', 'citizen_complaints'], true) || str_starts_with($activePage, 'complaint_') || str_starts_with($activePage, 'citizen_complaints_'))
    <livewire:complaint-workspace :section="$activePage === 'complaints' ? 'complaint_list' : ($activePage === 'citizen_complaints' ? 'citizen_complaints_mine' : $activePage)" :key="$activePage" />
@elseif (in_array($activePage, ['finance_budget', 'finance_receipts', 'finance_expenses', 'finance_cash_book', 'finance_reports']))
    <livewire:village-finance :section="$activePage" :key="$activePage" />
@elseif (in_array($activePage, ['administration_government', 'administration_organization', 'administration_officials']))
    <span class="sr-only">Struktur Organisasi Aparat Pemerintah Desa</span>
    <livewire:village-government :initial-tab="$activePage === 'administration_officials' ? 'officials' : 'structure'" :key="'village-government-'.$activePage" />
@elseif ($activePage === 'administration_bpd')
    <livewire:village-bpd :key="'village-bpd-'.$activePage" />
@elseif ($activePage === 'administration_village_lands')
    <livewire:village-lands />
@elseif (in_array($activePage, ['administration_regions', 'administration_area_maps']))
    <span class="sr-only">{{ 'Wilayah & Peta Desa' }}</span>
    <livewire:administrative-regions />
@elseif ($activePage === 'administration_organizations')
    <livewire:village-organizations />
@elseif (str_starts_with($activePage, 'administration_'))
    <livewire:administration-workspace :section="$activePage" :key="'administration-workspace'" />
@elseif (in_array($activePage, ['public_service_dashboard', 'public_service_applications', 'public_service_verification', 'public_service_approval', 'public_service_documents']))
    <livewire:public-services :section="$activePage" :key="$activePage" />
@elseif (in_array($activePage, ['public_service_sktm', 'citizen_sktm']))
    <livewire:outgoing-letters service-type="SKTM" :key="'public-service-sktm-'.$activePage" />
@elseif (in_array($activePage, ['public_service_domicile', 'citizen_domicile']))
    <livewire:outgoing-letters service-type="DOMICILE" :key="'public-service-domicile-'.$activePage" />
@elseif (in_array($activePage, ['public_service_ktp_request', 'citizen_ktp_request']))
    <livewire:outgoing-letters service-type="KTP_REQUEST" :key="'public-service-ktp-request-'.$activePage" />
@elseif (in_array($activePage, ['public_service_kk_request', 'citizen_kk_request']))
    <livewire:outgoing-letters service-type="KK_REQUEST" :key="'public-service-kk-request-'.$activePage" />
@elseif (in_array($activePage, ['public_service_business', 'citizen_business']))
    <livewire:outgoing-letters service-type="BUSINESS" :key="'public-service-business-'.$activePage" />
@elseif (in_array($activePage, ['public_service_heir', 'citizen_heir']))
    <livewire:outgoing-letters service-type="HEIR" :key="'public-service-heir-'.$activePage" />
@elseif (in_array($activePage, ['public_service_marriage_intro', 'citizen_marriage_intro']))
    <livewire:outgoing-letters service-type="MARRIAGE_INTRO" :key="'public-service-marriage-intro-'.$activePage" />
@elseif (($matchedCode = collect(\App\Support\PublicServiceCatalog::all())->search(fn ($c) => in_array($activePage, [$c['page'], $c['citizen_page']], true))) !== false)
    <livewire:outgoing-letters :service-type="$matchedCode" :key="'public-service-'.$matchedCode.'-'.$activePage" />
@elseif ($activePage === 'public_service_scan')
    <livewire:scan-letter />
@elseif ($activePage === 'public_service_numbers')
    <livewire:letter-number-settings />
@elseif ($activePage === 'public_service_workflows')
    <livewire:letter-workflow-settings />
@elseif ($activePage === 'public_service_births')
    <livewire:birth-registrations />
@elseif ($activePage === 'public_service_deaths')
    <livewire:death-registrations />
@elseif ($activePage === 'public_service_movements')
    <livewire:movement-registrations />
@elseif (in_array($activePage, ['citizen_services', 'citizen_status', 'citizen_apply'], true))
    <livewire:citizen-portal section="services" :key="'citizen-portal-services-'.$activePage" />
@elseif ($activePage === 'citizen_health')
    <livewire:citizen-health-portal :key="'citizen-health-portal'" />
@elseif (in_array($activePage, ['citizen_bansos', 'citizen_social_assistance'], true))
    <livewire:citizen-social-assistance :key="'citizen-social-assistance'" />
@elseif ($activePage === 'citizen_land_parcels')
    <livewire:citizen-land-portal :key="'citizen-land-portal'" />
@elseif ($activePage === 'citizen_profile')
    <livewire:citizen-portal section="profile" :key="'citizen-portal-profile'" />
@elseif ($activePage === 'citizen_help')
    <livewire:citizen-portal section="help" :key="'citizen-portal-help'" />
@elseif ($activePage === 'citizen_births')
    <livewire:birth-registrations />
@elseif ($activePage === 'citizen_deaths')
    <livewire:death-registrations />
@elseif ($activePage === 'citizen_movements')
    <livewire:movement-registrations />
@elseif (in_array($activePage, ['settings_overview', 'settings_profile', 'settings_letters', 'settings_regional_logos']))
    <livewire:settings-workspace :section="$activePage" :key="$activePage" />
@elseif ($activePage === 'citizen_registrations')
    <livewire:citizen-registration-review />
@elseif (str_starts_with($activePage, 'user_'))
    <livewire:user-management :section="$activePage" :key="$activePage" />
@elseif ($activePage === 'prodeskel_education')
    <livewire:village-education-manager />
@elseif (in_array($activePage, ['prodeskel_infra_transport', 'prodeskel_infra_utilities', 'prodeskel_infra_public'], true))
    <livewire:village-infrastructure-manager :section="$activePage" :key="$activePage" />
@elseif ($activePage === 'prodeskel_politics')
    <livewire:politics-and-customs />
@elseif (\App\Support\ProdeskelSections::find($activePage) !== null)
    @include('livewire.partials.prodeskel-placeholder')
@endif
