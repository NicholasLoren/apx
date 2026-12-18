<?php

namespace Database\Seeders;

use App\Models\Mineral;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent: the starting services catalogue (FR-10). The offering names come
 * from the mock-up (FRD MOD-02); the summaries, activities, standards and
 * packages are a first draft for the geologist and the governance lead to
 * check in Dashboard → Services. An offering that exists keeps every edit:
 * only missing offerings are created. Packages carry no prices ("Quote").
 */
class ServicesSeeder extends Seeder
{
    /** FR-14: the category each starting offering belongs to. */
    public const CATEGORIES = [
        'exploration-geology' => 'mineral-exploration',
        'geological-modelling-and-reserve-estimation' => 'resource-evaluation',
        'mineral-processing-and-beneficiation' => 'mineral-processing',
        'field-assessment-and-report' => 'geological-services',
        'supply-chain-traceability' => 'esg-and-community',
        'regulatory-compliance-and-due-diligence' => 'regulatory-and-legal',
        'esg' => 'esg-and-community',
        'asm-formalisation-and-support' => 'asm-technical-support',
        'financing-taxation-and-royalties' => 'project-development',
        'policy-advisory-and-capacity-building' => 'regulatory-and-legal',
    ];

    /** family => list of [slug, title, icon, summary, activities, standards, mineral slugs, packages [title, scope, duration]] */
    public const ROWS = [
        'core' => [
            ['exploration-geology', 'Exploration geology', 'mountain',
                'From desktop study to drill targets: mapping, sampling and trenching run by registered geologists, anywhere in Uganda.',
                ['Desktop study of existing reports, maps and survey data', 'Geological mapping', 'Soil, stream-sediment and rock-chip sampling', 'Trenching and pitting', 'Geophysical survey planning and interpretation', 'Drill programme design and supervision', 'Core logging and sample chain of custody'],
                ['JORC Code (2012)', 'NI 43-101', 'Mining and Minerals Act, 2022'],
                ['copper', 'cobalt', 'gold', 'tin', 'tungsten', 'lithium'],
                [['Desktop study', ['Review of reports, maps and licence history', 'Target ranking with reasons', 'Written report with a work plan'], '2–3 weeks'],
                    ['Field reconnaissance', ['Up to 10 days in the field', 'Mapping and sampling to an agreed plan', 'Laboratory results and interpretation'], '4–8 weeks']]],
            ['geological-modelling-and-reserve-estimation', 'Geological modelling and reserve estimation', 'layers',
                '3D models and resource estimates reported to an international code, ready for investors and the mining cadastre.',
                ['Database validation and QA/QC review', '3D geological and grade modelling', 'Mineral resource estimation', 'Ore reserve estimation and mine planning inputs', 'Competent Person reporting', 'Independent review of third-party estimates'],
                ['JORC Code (2012)', 'NI 43-101', 'SAMREC Code', 'PERC Reporting Standard'],
                ['copper', 'cobalt', 'iron-ore', 'phosphates', 'rare-earths', 'graphite'],
                [['Independent estimate review', ['Data and QA/QC audit', 'Check of the model and estimate', 'Letter of opinion for investors'], '3–4 weeks']]],
            ['mineral-processing-and-beneficiation', 'Mineral processing and beneficiation', 'flask-conical',
                'Test work and flowsheets that turn ore into a saleable concentrate, sized for artisanal plants up to commercial mills.',
                ['Sample selection for metallurgical test work', 'Laboratory and pilot test work management', 'Flowsheet design and equipment selection', 'Concentrate quality and offtake specifications', 'Plant audits and recovery improvement', 'Tailings characterisation and reprocessing studies'],
                ['ISO 14001 (environmental management)', 'Mining and Minerals Act, 2022'],
                ['tin', 'tungsten', 'columbite-tantalite', 'gold', 'vermiculite', 'graphite'],
                []],
            ['field-assessment-and-report', 'Field assessment and report', 'map-pin',
                'A geologist visits the site, checks what is there and writes it up: for buyers, lenders and licence applications.',
                ['Site visit and verification of workings', 'Check samples with chain of custody', 'Photographic and GPS record', 'Licence boundary and access check', 'Written assessment report'],
                ['Mining and Minerals Act, 2022'],
                ['gold', 'tin', 'tungsten', 'columbite-tantalite', 'marble'],
                [['Site visit and report', ['One geologist, up to 3 days on site', 'Check samples to an accredited laboratory', 'Report with photographs and GPS points'], '2–3 weeks']]],
        ],
        'governance' => [
            ['supply-chain-traceability', 'Supply-chain traceability', 'route',
                'Advice, record keeping and audit preparation for miners and traders who need to show buyers where minerals come from.',
                ['Supply-chain mapping from mine to export', 'Tagging and traceability system set-up', 'Chain-of-custody documentation', 'Third-party audit preparation', 'Smelter and buyer due diligence questionnaires'],
                ['OECD Due Diligence Guidance for Responsible Supply Chains', 'ICGLR Regional Certification Mechanism', 'LBMA Responsible Gold Guidance'],
                ['gold', 'tin', 'tungsten', 'columbite-tantalite'],
                []],
            ['regulatory-compliance-and-due-diligence', 'Regulatory compliance and due diligence', 'file-check',
                'Licences, permits and reporting handled with local counsel, and due diligence on claims before you buy or invest.',
                ['Licence applications and renewals with the mining cadastre', 'Export and dealer permits', 'Royalty and statutory reporting', 'OECD risk assessments', 'Legal and technical due diligence on licences and claims', 'Compliance health checks'],
                ['Mining and Minerals Act, 2022', 'OECD Due Diligence Guidance for Responsible Supply Chains'],
                [],
                [['Licence due diligence', ['Cadastre and title search', 'Obligations and arrears check', 'Site and boundary check', 'Written findings with risks ranked'], '2–4 weeks']]],
            ['esg', 'Environmental, social and governance (ESG)', 'leaf',
                'Impact assessments, community agreements and ESG reporting that satisfy regulators and international lenders.',
                ['Environmental and social impact assessments (ESIA)', 'Environmental and social management plans', 'Community engagement and agreements', 'Resettlement action plans', 'Mine closure and rehabilitation plans', 'ESG reporting and gap analysis'],
                ['IFC Performance Standards', 'Equator Principles', 'National Environment Act, 2019', 'ISO 14001 (environmental management)'],
                ['copper', 'cobalt', 'phosphates', 'rare-earths', 'vermiculite'],
                [['ESG gap analysis', ['Review against IFC Performance Standards', 'Site visit and interviews', 'Action plan with priorities'], '3–5 weeks']]],
            ['asm-formalisation-and-support', 'ASM formalisation and support', 'hard-hat',
                'Help for artisanal and small-scale miners to get licensed, work safely, sell legally and reach reliable markets.',
                ['Licensing and group registration', 'Health and safety training', 'Mercury-free processing support', 'Record keeping and sales documentation', 'Access to legal buyers and reliable markets', 'Cooperative and association set-up'],
                ['Mining and Minerals Act, 2022', 'OECD Due Diligence Guidance for Responsible Supply Chains', 'Minamata Convention on Mercury'],
                ['gold', 'tin', 'tungsten', 'columbite-tantalite'],
                []],
            ['financing-taxation-and-royalties', 'Financing, taxation and royalties', 'coins',
                'Financial models, tax and royalty planning, and investor-ready documents for raising capital.',
                ['Financial models and valuations', 'Tax and royalty planning', 'Investor presentations and data rooms', 'Joint-venture and offtake term sheets', 'Fiscal regime reviews'],
                ['Mining and Minerals Act, 2022', 'EITI Standard'],
                [],
                []],
            ['policy-advisory-and-capacity-building', 'Policy advisory and capacity building', 'graduation-cap',
                'Research, policy advice and training for development partners and industry bodies.',
                ['Policy research and drafting', 'Sector studies and baseline surveys', 'Training for regulators and inspectors', 'Workshops for district local governments', 'Stakeholder consultations'],
                ['EITI Standard', 'Africa Mining Vision'],
                [],
                []],
        ],
    ];

    public function run(): void
    {
        $minerals = Mineral::pluck('id', 'slug');
        $sort = (int) Service::max('sort');

        foreach (self::ROWS as $family => $rows) {
            foreach ($rows as [$slug, $title, $icon, $summary, $activities, $standards, $mineralSlugs, $packages]) {
                if (Service::where('slug', $slug)->exists()) {
                    continue;
                }

                DB::transaction(function () use ($family, $slug, $title, $icon, $summary, $activities, $standards, $mineralSlugs, $packages, $minerals, &$sort) {
                    $service = Service::create([
                        'family' => $family, 'slug' => $slug, 'title' => $title, 'icon' => $icon, 'summary' => $summary,
                        'standards' => $standards, 'sort' => ++$sort, 'published' => true,
                        'consultation_service' => $family === 'core' ? 'geology' : 'compliance',
                    ]);
                    if (Schema::hasColumn('services', 'category')) { // added after the migration that first runs this seeder
                        $service->update(['category' => self::CATEGORIES[$slug] ?? null]);
                    }
                    foreach ($activities as $i => $activity) {
                        $service->activities()->create(['title' => $activity, 'sort' => $i]);
                    }
                    foreach ($packages as $i => [$name, $scope, $duration]) {
                        $service->packages()->create(['title' => $name, 'scope' => $scope, 'duration' => $duration, 'sort' => $i]);
                    }
                    $service->minerals()->sync($minerals->only($mineralSlugs)->values());
                });
            }
        }
    }
}
